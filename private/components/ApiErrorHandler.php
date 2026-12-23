<?php

namespace app\components;

use Yii;
use yii\web\ErrorHandler;
use yii\web\Response;

class ApiErrorHandler extends ErrorHandler
{
    protected function renderException($exception)
    {
        if (Yii::$app->has('response')) {
            $response = Yii::$app->getResponse();
            $response->isSent = false;
            $response->stream = null;
            $response->data = null;
            $response->content = null;
        } else {
            $response = new Response();
        }

        $response->format = Response::FORMAT_JSON;
        $response->setStatusCodeByException($exception);
        $code = $response->getStatusCode();

        $messages = [
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            415 => 'Unsupported Media Type',
            422 => 'Validation error',
            500 => 'Internal Server Error',
        ];

        if ($code === 401) {
            $response->getHeaders()->set('WWW-Authenticate', 'Bearer');
        }

        $response->data = [
            'error' => [
                'code' => $code,
                'message' => $messages[$code] ?? 'Error',
                'errors' => (object) [],
            ],
        ];

        $response->send();
    }
}
