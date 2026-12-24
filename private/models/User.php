<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class User extends ActiveRecord
{
    public const ROLES = ['admin','dispatcher','executor','resident'];
    public $password;

    public static function tableName()
    {
        return 'users';
    }

    public function rules()
    {
        return [
            [['first_name', 'last_name'], 'required', 'message' => 'Необходимо заполнить поле'],
            [['first_name', 'last_name'], 'string', 'max' => 150, 'message' => 'Не более 150 символов'],
            [
                ['first_name', 'last_name'],
                'match',
                'pattern' => '/^[A-Za-zА-Яа-яЁё\s-]+$/u',
                'message' => 'Только латинские или кириллические буквы',
            ],
            [['phone'], 'required', 'message' => 'Необходимо заполнить поле «Телефон»'],
            [['phone'], 'string', 'max' => 50, 'message' => 'Не более 50 символов'],
            [
                ['phone'],
                'match',
                'pattern' => '/^\+[0-9]{10,}$/',
                'message' => 'Не менее 10 цифр и знака «+»',
            ],
            [['phone'], 'unique', 'message' => 'Номер телефона уже занят'],
            [['position'], 'required', 'message' => 'Необходимо заполнить поле «Должность»'],
            [['position'], 'string', 'max' => 150, 'message' => 'Не более 150 символов'],
            [['password'], 'required', 'message' => 'Необходимо заполнить поле «Пароль»'],
            [
                ['password'],
                'match',
                'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).{6,}$/',
                'message' => 'Не менее 6 символов, цифры и латинские буквы',
            ],
            [['role'], 'in', 'range' => self::ROLES, 'message' => 'Недопустимая роль'],
            [['is_blocked'], 'integer'],
        ];
    }

    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, (string) $this->password_hash);
    }

    public function toApiArray()
    {
        return [
            'id' => (int) $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone' => $this->phone,
            'position' => $this->position,
            'role' => $this->role,
            'executor_id' => $this->executor_id === null ? null : (int)$this->executor_id,
            'is_blocked' => (int) $this->is_blocked,
        ];
    }
}
