<?php

namespace app\controllers;

use app\models\User;

class UsersController extends BaseApiController
{
    public function actionIndex()
    {
        $this->requireAdmin();

        [$page, $perPage, $paginationError] = $this->paginationParams();
        if ($paginationError !== null) {
            return $paginationError;
        }

        $query = User::find()->orderBy(['id' => SORT_ASC]);
        foreach (['phone','role','is_blocked'] as $key) {
            $value=\Yii::$app->request->get($key);
            if ($value===null) continue;
            if (($key==='role' && !in_array($value,User::ROLES,true)) ||
                ($key==='is_blocked' && !in_array($value,['0','1'],true)) ||
                ($key==='phone' && !preg_match('/^\+[0-9]{10,49}$/D',$value))) {
                return $this->validationError([$key=>['Неверный фильтр']]);
            }
            $query->andWhere([$key=>$value]);
        }
        [$items, $pagination] = $this->paginate($query, $page, $perPage);

        return $this->respond([
            'data' => array_map(static function ($user) {
                return $user->toApiArray();
            }, $items),
            'pagination' => $pagination,
        ]);
    }

    public function actionView($id)
    {
        $this->requireAdmin();
        $user = User::findOne($id);
        if (!$user) {
            return $this->notFound('id', 'Пользователь не найден');
        }
        return $this->data($user->toApiArray());
    }

    public function actionUpdate($id)
    {
        $this->requireAdmin();
        $user = User::findOne($id);
        if (!$user) {
            return $this->notFound('id', 'Пользователь не найден');
        }

        $data = $this->bodyParams();
        if (array_diff(array_keys($data), ['role','is_blocked','executor_id'])) {
            return $this->validationError(['body'=>['Допустимы role, is_blocked и executor_id']]);
        }
        $errors = [];
        $changed = false;

        if (array_key_exists('role', $data)) {
            $role = is_scalar($data['role']) ? trim((string) $data['role']) : '';
            if (!in_array($role, User::ROLES, true)) {
                $errors['role'][] = 'Недопустимая роль';
            } else {
                $user->role = $role;
                $changed = true;
            }
        }

        if (array_key_exists('is_blocked', $data)) {
            $value = $data['is_blocked'];
            if (is_bool($value)) {
                $value = (int) $value;
            } elseif (is_scalar($value) && in_array((string) $value, ['0', '1'], true)) {
                $value = (int) $value;
            } else {
                $value = null;
            }
            if ($value === null) {
                $errors['is_blocked'][] = 'Допустимы значения 0 или 1';
            } else {
                $user->is_blocked = $value;
                $changed = true;
            }
        }

        if (array_key_exists('executor_id', $data)) {
            $user->executor_id = $data['executor_id'];
            $changed = true;
        }
        if ($user->role==='executor') {
            $team=$user->executor_id;
            if (!is_int($team) || $team<1 || !\app\components\Workflow::active($team)) {
                if (!$user->is_blocked || array_key_exists('executor_id',$data) || !$team) {
                    $errors['executor_id'][]='Требуется активная бригада';
                }
            }
        } elseif (isset($data['executor_id'])) {
            $errors['executor_id'][]='Бригаду назначают только исполнителю';
        } else {
            $user->executor_id=null;
        }
        if ($errors) {
            return $this->validationError($errors);
        }
        if (!$changed) {
            return $this->validationError(['body' => ['Нет полей для обновления']]);
        }

        if ($user->id == $this->currentUser()->id) {
            return $this->validationError(['id'=>['Менять собственные права нельзя']]);
        }
        $user->auth_key=null;
        $user->token_until=null;
        $user->updated_at = date('Y-m-d H:i:s');
        if (!$user->save(false)) {
            return $this->errorResponse(500, 'Internal Server Error');
        }

        return $this->data($user->toApiArray());
    }

    public function actionDelete($id)
    {
        $this->requireAdmin();
        $user = User::findOne($id);
        if (!$user) {
            return $this->notFound('id', 'Пользователь не найден');
        }

        if ($user->id == $this->currentUser()->id ||
            \app\models\Appeal::find()->where(['created_by'=>$id])->exists()) {
            return $this->validationError(['id'=>['Нельзя удалить себя или автора обращения']]);
        }
        $user->delete();
        return $this->noContent();
    }
}
