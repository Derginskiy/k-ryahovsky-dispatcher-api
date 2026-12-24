<?php

namespace app\controllers;

use app\models\Executor;

class ExecutorsController extends BaseApiController
{
    public function actionIndex()
    {
        $this->allow('dispatcher','admin');

        [$page, $perPage, $paginationError] = $this->paginationParams();
        if ($paginationError !== null) {
            return $paginationError;
        }

        $query = Executor::find()->orderBy(['id' => SORT_ASC]);
        foreach (['status'=>Executor::STATUSES,'specialization'=>Executor::SPECIALIZATIONS] as $k=>$allowed) {
            $v=\Yii::$app->request->get($k);
            if ($v===null) continue;
            if (!in_array($v,$allowed,true)) return $this->validationError([$k=>['Неверное значение']]);
            $query->andWhere([$k=>$v]);
        }
        [$items, $pagination] = $this->paginate($query, $page, $perPage);

        return $this->respond([
            'data' => array_map(static function ($executor) {
                return $executor->toApiArray();
            }, $items),
            'pagination' => $pagination,
        ]);
    }

    public function actionView($id)
    {
        $this->allow('dispatcher','admin');
        $executor = Executor::findOne($id);
        if (!$executor) {
            return $this->notFound('id', 'Исполнитель не найден');
        }
        return $this->data($executor->toApiArray());
    }

    public function actionCreate()
    {
        $this->requireAdmin();

        $model = new Executor();
        $this->applyScalarFields(
            $model,
            $this->bodyParams(),
            ['name', 'specialization', 'phone', 'zone', 'status']
        );

        if (!$model->validate()) {
            return $this->validationError($model->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        $model->created_at = $now;
        $model->updated_at = $now;
        if (!$model->save(false)) {
            return $this->errorResponse(500, 'Internal Server Error');
        }

        return $this->data($model->toApiArray(), 201);
    }

    public function actionUpdate($id)
    {
        $this->requireAdmin();
        $model = Executor::findBySql('SELECT * FROM executors WHERE id=:id FOR UPDATE',[':id'=>$id])->one();
        if (!$model) {
            return $this->notFound('id', 'Исполнитель не найден');
        }

        $changed = $this->applyScalarFields(
            $model,
            $this->bodyParams(),
            ['name', 'specialization', 'phone', 'zone', 'status']
        );
        if (!$changed) {
            return $this->validationError(['body' => ['Нет полей для обновления']]);
        }
        if (!$model->validate($changed)) {
            return $this->validationError($model->getErrors());
        }

        if ($model->status!=='active' && \app\models\Appeal::find()->where(
            ['executor_id'=>$id,'status'=>['new','in_progress','review','awaiting_confirmation']])->exists()) {
            return $this->validationError(['status'=>['Сначала передайте активные обращения']]);
        }
        $model->updated_at = date('Y-m-d H:i:s');
        if (!$model->save(false)) {
            return $this->errorResponse(500, 'Internal Server Error');
        }

        return $this->data($model->toApiArray());
    }

    public function actionDelete($id)
    {
        $this->requireAdmin();
        $model = Executor::findBySql('SELECT * FROM executors WHERE id=:id FOR UPDATE',[':id'=>$id])->one();
        if (!$model) {
            return $this->notFound('id', 'Исполнитель не найден');
        }

        if (\app\models\Appeal::find()->where(['executor_id'=>$id])->exists()) {
            return $this->validationError(['id'=>['Бригада упоминается в обращении']]);
        }
        if (\app\models\User::find()->where(['executor_id'=>$id])->exists()) {
            return $this->validationError(['id'=>['Бригада связана с учётной записью']]);
        }
        $model->delete();
        return $this->noContent();
    }
}
