<?php

namespace app\controllers;

use app\models\User;
use Yii;

class AuthController extends BaseApiController
{
    public function actionRegister()
    {
        return $this->createAccount(false);
    }

    public function actionStaff()
    {
        $this->requireAdmin();
        return $this->createAccount(true);
    }

    private function createAccount(bool $staff)
    {
        $data = $this->bodyParams();
        $allowed = ['first_name','last_name','password','phone','role'];
        if ($staff) $allowed = array_merge($allowed, ['position','executor_id','is_blocked']);
        if (array_diff(array_keys($data), $allowed)) {
            return $this->validationError(['body'=>['Недопустимые поля регистрации']]);
        }
        $role = array_key_exists('role',$data) ? $data['role'] : ($staff ? 'dispatcher' : 'resident');
        if (!in_array($role, $staff ? ['dispatcher','executor'] : ['resident'], true)) {
            return $this->validationError(['role'=>['Недопустимая роль при регистрации']]);
        }
        $blocked = $data['is_blocked'] ?? 0;
        if (!in_array($blocked,[0,1],true)) return $this->validationError(['is_blocked'=>['Укажите 0 или 1']]);
        $team = $data['executor_id'] ?? null;
        if ($role==='executor' ? (!is_int($team) || $team<1 || !\app\components\Workflow::active($team)) : $team!==null) {
            return $this->validationError(['executor_id'=>['Активная бригада нужна только исполнителю']]);
        }

        $model = new User();
        $model->first_name = $this->scalarString($data, 'first_name');
        $model->last_name = $this->scalarString($data, 'last_name');
        $model->phone = $this->scalarString($data, 'phone');
        $model->position = $staff ? $this->scalarString($data, 'position') : 'Житель';
        $model->password = $this->scalarString($data, 'password', false);
        $model->role = $role;
        $model->executor_id = $team;
        $model->is_blocked = $blocked;
        $model->auth_key = null;

        if (strlen($model->password)>72 || strpos($model->password,chr(0))!==false) {
            return $this->validationError(['password'=>['Проверьте длину и формат пароля']]);
        }
        if (!$model->validate()) {
            return $this->validationError($model->getErrors());
        }

        $model->setPassword($model->password);
        $model->created_at = date('Y-m-d H:i:s');
        $model->updated_at = $model->created_at;
        $model->password = null;

        if (!$model->save(false)) {
            return $this->errorResponse(500, 'Internal Server Error');
        }

        return $this->data($model->toApiArray(), 201);
    }

    public function actionLogin()
    {
        $data = $this->bodyParams();
        $phone = $this->scalarString($data, 'phone');
        $password = $this->scalarString($data, 'password', false);

        $errors = [];
        if ($phone === '') {
            $errors['phone'][] = 'Необходимо заполнить поле «Телефон»';
        } elseif (!preg_match('/^\+[0-9]{10,}$/', $phone) || mb_strlen($phone) > 50) {
            $errors['phone'][] = 'Не менее 10 цифр и знака «+», не более 50 символов';
        }
        if (strlen($password)>72 || strpos($password,chr(0))!==false || $password === '') {
            $errors['password'][] = 'Необходимо заполнить поле «Пароль»';
        } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{6,}$/', $password)) {
            $errors['password'][] = 'Не менее 6 символов, цифры и латинские буквы';
        }
        if ($errors) {
            return $this->validationError($errors);
        }

        $user = User::findOne(['phone' => $phone]);
        if (!$user || (int) $user->is_blocked === 1 || !$user->validatePassword($password)) {
            return $this->errorResponse(
                401,
                'Unauthorized',
                ['phone' => 'Неверный номер телефона или пароль']
            );
        }

        $token = Yii::$app->security->generateRandomString(64);
        $user->auth_key = hash('sha256',$token);
        $user->token_until = date('Y-m-d H:i:s',time()+28800);
        $user->updated_at = date('Y-m-d H:i:s');
        $user->save(false);

        return $this->data(['token'=>$token,'role'=>$user->role,
            'executor_id'=>$user->executor_id===null ? null : (int)$user->executor_id,'id'=>(int)$user->id,
            'expires_at'=>date('c',strtotime($user->token_until))]);
    }

    public function actionLogout()
    {
        $user=$this->currentUser();
        User::updateAll(['auth_key'=>null,'token_until'=>null],['id'=>$user->id,'auth_key'=>$user->auth_key]);
        return $this->noContent();
    }

    private function scalarString(array $data, $field, $trim = true)
    {
        if (!array_key_exists($field, $data) || !is_scalar($data[$field])) {
            return '';
        }
        $value = (string) $data[$field];
        return $trim ? trim($value) : $value;
    }
}
