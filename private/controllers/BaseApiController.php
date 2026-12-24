<?php

namespace app\controllers;

use app\models\User;
use Yii;
use yii\filters\Cors;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\UnauthorizedHttpException;

abstract class BaseApiController extends Controller
{
    public $enableCsrfValidation = false;

    private $_authUser;
    private $_authChecked = false;

    public function runAction($id, $params = [])
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        foreach (Yii::$app->request->get() as $key=>$value) {
            if (!is_scalar($value)) return $this->validationError([$key=>['Ожидается одно значение']]);
        }
        if (in_array(Yii::$app->request->method, ['POST','PUT','PATCH','DELETE'], true)) {
            try {
                return Yii::$app->db->transaction(function () use ($id,$params) {
                    return parent::runAction($id,$params);
                });
            } catch (\yii\db\IntegrityException $e) {
                return $this->validationError(['reference'=>['Повтор значения или зависимая запись']]);
            }
        }
        return parent::runAction($id,$params);
    }

    public function behaviors()
    {
        return [
            'corsFilter' => [
                'class' => Cors::class,
                'cors' => [
                    'Origin' => ['*'],
                    'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
                    'Access-Control-Request-Headers' => ['*'],
                    'Access-Control-Allow-Credentials' => false,
                    'Access-Control-Max-Age' => 86400,
                ],
            ],
        ];
    }

    protected function respond($payload, $status = 200)
    {
        Yii::$app->response->statusCode = $status;
        return $payload;
    }

    protected function data($data, $status = 200)
    {
        return $this->respond(['data' => $data], $status);
    }

    protected function errorResponse($status, $message, $errors = [])
    {
        return $this->respond([
            'error' => [
                'code' => $status,
                'message' => $message,
                'errors' => (object) $errors,
            ],
        ], $status);
    }

    protected function validationError($errors)
    {
        return $this->errorResponse(422, 'Validation error', $errors);
    }

    protected function notFound($field = 'id', $message = 'Ресурс не найден')
    {
        return $this->errorResponse(404, 'Not Found', [$field => [$message]]);
    }

    protected function noContent()
    {
        $response = Yii::$app->response;
        $response->statusCode = 204;
        $response->content = '';
        return $response;
    }

    protected function currentUser()
    {
        if ($this->_authChecked) {
            return $this->_authUser;
        }
        $this->_authChecked = true;

        $request = Yii::$app->request;
        $header = $request->getHeaders()->get('Authorization');
        if (!$header) {
            $header = $request->getHeaders()->get('X-Authorization');
        }
        if (!$header && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (!$header || !preg_match('/^Bearer\s+(\S+)$/i', trim($header), $matches)) {
            throw new UnauthorizedHttpException('Unauthorized');
        }

        $user = User::find()->where(['auth_key'=>hash('sha256',$matches[1])])
            ->andWhere(['>', 'token_until',date('Y-m-d H:i:s')])->one();
        if (!$user || (int) $user->is_blocked === 1 ||
            !in_array($user->role, User::ROLES, true) ||
            ($user->role === 'executor' && !$user->executor_id)) {
            throw new UnauthorizedHttpException('Unauthorized');
        }

        $this->_authUser = $user;
        return $user;
    }

    protected function allow(string ...$roles)
    {
        $user = $this->currentUser();
        if (!in_array($user->role, $roles, true)) {
            throw new ForbiddenHttpException('Forbidden');
        }
        return $user;
    }

    protected function requireAdmin()
    {
        $user = $this->currentUser();
        if ($user->role !== 'admin') {
            throw new ForbiddenHttpException('Forbidden');
        }
        return $user;
    }

    protected function paginationParams()
    {
        $page = Yii::$app->request->get('page', 1);
        $perPage = Yii::$app->request->get('per_page', 20);
        $errors = [];

        if (!preg_match('/^[1-9][0-9]{0,8}$/D', (string)$page) || (int) $page < 1) {
            $errors['page'][] = 'Целое число не менее 1';
        }
        if (!ctype_digit((string)$perPage) || (int) $perPage < 1 || (int) $perPage > 100) {
            $errors['per_page'][] = 'Целое число от 1 до 100';
        }

        if ($errors) {
            return [null, null, $this->validationError($errors)];
        }

        return [(int) $page, (int) $perPage, null];
    }

    protected function paginate($query, $page, $perPage)
    {
        $total = (int) (clone $query)->count();
        $items = $query->offset(($page - 1) * $perPage)->limit($perPage)->all();
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;

        return [$items, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
        ]];
    }

    protected function bodyParams()
    {
        $request=Yii::$app->request;
        if (strtolower(explode(';',$request->contentType??'')[0])!=='application/json') {
            throw new \yii\web\UnsupportedMediaTypeHttpException();
        }
        $params = $request->getBodyParams();
        if (!is_array($params) || substr(ltrim($request->rawBody),0,1)!=='{') {
            throw new \yii\web\BadRequestHttpException();
        }
        foreach ($params as $v) {
            if (is_array($v) || is_object($v)) throw new \yii\web\BadRequestHttpException();
        }
        return is_array($params) ? $params : [];
    }

    protected function applyScalarFields($model, array $data, array $fields)
    {
        $changed = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if (is_array($value) || is_object($value)) {
                $value = null;
            } elseif (is_string($value)) {
                $value = trim($value);
            }
            $model->$field = $value;
            $changed[] = $field;
        }
        return $changed;
    }

    public function actionOptions()
    {
        return $this->noContent();
    }
}
