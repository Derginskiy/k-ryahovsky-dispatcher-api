<?php

namespace app\models;

use yii\db\ActiveRecord;

class House extends ActiveRecord
{
    public const BUILDING_TYPES = ['panel', 'brick', 'monolithic', 'wood'];

    public static function tableName()
    {
        return 'houses';
    }

    public function rules()
    {
        return [
            [['address'], 'required', 'message' => 'Необходимо заполнить поле «Адрес»'],
            [['address'], 'string', 'max' => 250, 'message' => 'Не более 250 символов'],
            [['address'], 'unique', 'message' => 'Дом с таким адресом уже существует'],
            [['district'], 'required', 'message' => 'Необходимо заполнить поле «Район»'],
            [['district'], 'string', 'max' => 100, 'message' => 'Не более 100 символов'],
            [['building_type'], 'required', 'message' => 'Необходимо указать тип застройки'],
            [['building_type'], 'in', 'range' => self::BUILDING_TYPES, 'message' => 'Недопустимый тип застройки'],
            [['floors'], 'required', 'message' => 'Необходимо указать этажность'],
            [
                ['floors'],
                'integer',
                'min' => 1,
                'max' => 50,
                'message' => 'Значение должно быть от 1 до 50',
            ],
            [['entrances'], 'required', 'message' => 'Необходимо указать количество подъездов'],
            [
                ['entrances'],
                'integer',
                'min' => 1,
                'max' => 20,
                'message' => 'Значение должно быть от 1 до 20',
            ],
            [['apartments_count'], 'required', 'message' => 'Необходимо указать количество квартир'],
            [
                ['apartments_count'],
                'integer',
                'min' => 1,
                'max' => 10000,
                'message' => 'Значение должно быть от 1 до 10000',
            ],
            [['description'], 'string', 'max' => 1000, 'message' => 'Не более 1000 символов'],
        ];
    }

    public function toApiArray()
    {
        return [
            'id' => (int) $this->id,
            'address' => $this->address,
            'district' => $this->district,
            'building_type' => $this->building_type,
            'floors' => (int) $this->floors,
            'entrances' => (int) $this->entrances,
            'apartments_count' => (int) $this->apartments_count,
            'description' => $this->description,
        ];
    }
}
