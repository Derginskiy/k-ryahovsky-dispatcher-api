<?php

namespace app\models;

use yii\db\ActiveRecord;

class Executor extends ActiveRecord
{
    public const SPECIALIZATIONS = ['plumbing', 'electrical', 'roofing', 'general', 'emergency'];
    public const STATUSES = ['active', 'vacation', 'inactive'];

    public static function tableName()
    {
        return 'executors';
    }

    public function rules()
    {
        return [
            [['name'], 'required', 'message' => 'Необходимо заполнить имя исполнителя'],
            [['name'], 'string', 'max' => 150, 'message' => 'Не более 150 символов'],
            [['name'], 'unique', 'message' => 'Исполнитель с таким именем уже существует'],
            [['specialization'], 'required', 'message' => 'Необходимо указать специализацию'],
            [
                ['specialization'],
                'in',
                'range' => self::SPECIALIZATIONS,
                'message' => 'Недопустимая специализация',
            ],
            [['phone'], 'required', 'message' => 'Необходимо заполнить поле «Телефон»'],
            [['phone'], 'string', 'max' => 50, 'message' => 'Не более 50 символов'],
            [
                ['phone'],
                'match',
                'pattern' => '/^\+[0-9]{10,}$/',
                'message' => 'Не менее 10 цифр и знака «+»',
            ],
            [['zone'], 'string', 'max' => 150, 'message' => 'Не более 150 символов'],
            [['status'], 'required', 'message' => 'Необходимо указать статус'],
            [['status'], 'in', 'range' => self::STATUSES, 'message' => 'Недопустимый статус'],
        ];
    }

    public function toApiArray()
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'specialization' => $this->specialization,
            'phone' => $this->phone,
            'zone' => $this->zone,
            'status' => $this->status,
        ];
    }
}
