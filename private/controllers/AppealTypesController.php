<?php

namespace app\controllers;

use app\models\AppealType;

class AppealTypesController extends BaseApiController
{
    public function actionIndex()
    {
        $types = AppealType::find()->orderBy(['id' => SORT_ASC])->all();
        return $this->data(array_map(static function ($type) {
            return $type->toApiArray();
        }, $types));
    }
}
