<?php

namespace app\models;

use yii\db\ActiveRecord;

class AppealType extends ActiveRecord
{
    public static function tableName()
    {
        return 'appeal_types';
    }

    public function rules()
    {
        return [
            [['name'], 'required', 'message' => 'Необходимо заполнить название'],
            [['name'], 'string', 'max' => 100, 'message' => 'Не более 100 символов'],
            [['name'], 'unique', 'message' => 'Такой тип обращения уже существует'],
        ];
    }

    public function toApiArray()
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
        ];
    }
}
