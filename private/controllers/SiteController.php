<?php

namespace app\controllers;

class SiteController extends BaseApiController
{
    public function actionIndex()
    {
        return $this->data([
            'name' => 'Автоматизированное рабочее место диспетчера жилищной управляющей компании',
            'api' => 'REST API',
            'version' => '3.0',
            'registration' => 'POST /register',
            'roles' => ['resident','dispatcher','executor','admin'],
            'public' => ['/houses','/appeal-types'],
            'auth' => 'POST /login',
            'queue' => 'GET /appeals',
            'summary' => 'GET /appeals/summary',
        ]);
    }
}
