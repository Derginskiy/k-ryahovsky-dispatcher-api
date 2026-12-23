<?php

namespace app\controllers;

use app\models\Appeal;
use app\models\House;
use Yii;

class HousesController extends BaseApiController
{
    public function actionIndex()
    {
        [$page, $perPage, $paginationError] = $this->paginationParams();
        if ($paginationError !== null) {
            return $paginationError;
        }

        [$query, $errors] = $this->buildQuery();
        if ($errors) {
            return $this->validationError($errors);
        }

        [$items, $pagination] = $this->paginate($query, $page, $perPage);
        return $this->respond([
            'data' => array_map(static function ($house) {
                return $house->toApiArray();
            }, $items),
            'pagination' => $pagination,
        ]);
    }

    public function actionView($id)
    {
        $house = House::findOne($id);
        if (!$house) {
            return $this->notFound('id', 'Дом не найден');
        }
        return $this->data($house->toApiArray());
    }

    public function actionCreate()
    {
        $this->requireAdmin();
        $data = $this->bodyParams();

        $model = new House();
        $this->applyScalarFields(
            $model,
            $data,
            ['address', 'district', 'building_type', 'floors', 'entrances', 'apartments_count', 'description']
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
        $model = House::findOne($id);
        if (!$model) {
            return $this->notFound('id', 'Дом не найден');
        }

        $data = $this->bodyParams();
        $changed = $this->applyScalarFields(
            $model,
            $data,
            ['address', 'district', 'building_type', 'floors', 'entrances', 'apartments_count', 'description']
        );
        if (!$changed) {
            return $this->validationError(['body' => ['Нет полей для обновления']]);
        }
        if (!$model->validate($changed)) {
            return $this->validationError($model->getErrors());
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
        $model = House::findOne($id);
        if (!$model) {
            return $this->notFound('id', 'Дом не найден');
        }

        if (Appeal::find()->where(['house_id' => $model->id])->exists()) {
            return $this->validationError([
                'house' => ['Дом содержит связанные обращения и не может быть удалён'],
            ]);
        }

        $model->delete();
        return $this->noContent();
    }

    private function buildQuery()
    {
        $params = Yii::$app->request->get();
        $errors = [];
        $query = House::find();

        $district = $this->param($params, 'district');
        if ($district !== null && $district !== '') {
            if (mb_strlen($district) > 100) {
                $errors['district'][] = 'Не более 100 символов';
            } else {
                $query->andWhere(['district' => $district]);
            }
        }

        $buildingType = $this->param($params, 'building_type');
        if ($buildingType !== null && $buildingType !== '') {
            if (!in_array($buildingType, House::BUILDING_TYPES, true)) {
                $errors['building_type'][] = 'Недопустимый тип застройки';
            } else {
                $query->andWhere(['building_type' => $buildingType]);
            }
        }

        $floorsFrom = $this->param($params, 'floors_from');
        $floorsTo = $this->param($params, 'floors_to');
        $floorsFromValid = true;
        $floorsToValid = true;

        if ($floorsFrom !== null && $floorsFrom !== '') {
            if (!preg_match('/^\d+$/', $floorsFrom) || (int) $floorsFrom < 1 || (int) $floorsFrom > 50) {
                $errors['floors_from'][] = 'Целое число от 1 до 50';
                $floorsFromValid = false;
            } else {
                $query->andWhere(['>=', 'floors', (int) $floorsFrom]);
            }
        }

        if ($floorsTo !== null && $floorsTo !== '') {
            if (!preg_match('/^\d+$/', $floorsTo) || (int) $floorsTo < 1 || (int) $floorsTo > 50) {
                $errors['floors_to'][] = 'Целое число от 1 до 50';
                $floorsToValid = false;
            } else {
                $query->andWhere(['<=', 'floors', (int) $floorsTo]);
            }
        }

        if ($floorsFromValid && $floorsToValid && $floorsFrom && $floorsTo && (int) $floorsTo < (int) $floorsFrom) {
            $errors['floors_to'][] = 'Должно быть не меньше floors_from';
        }

        $search = $this->param($params, 'search');
        if ($search !== null && $search !== '') {
            if (mb_strlen($search) > 100) {
                $errors['search'][] = 'Не более 100 символов';
            } else {
                $query->andWhere(['like', 'address', $search]);
            }
        }

        $query->orderBy(['id' => SORT_ASC]);
        return [$query, $errors];
    }

    private function param(array $params, $key)
    {
        if (!array_key_exists($key, $params)) {
            return null;
        }
        if (!is_scalar($params[$key])) {
            return '';
        }
        return trim((string) $params[$key]);
    }
}
