<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class Appeal extends ActiveRecord
{
    public const PRIORITIES = ['emergency', 'urgent', 'planned'];
    public const SOURCES = ['phone', 'portal', 'in_person', 'emergency_service'];
    public const STATUSES = ['new', 'in_progress', 'done', 'rejected', 'canceled'];

    public const TRANSITIONS = [
        'new' => ['in_progress', 'rejected', 'canceled'],
        'in_progress' => ['done', 'rejected', 'canceled'],
        'done' => [],
        'rejected' => [],
        'canceled' => [],
    ];

    public static function tableName()
    {
        return 'appeals';
    }

    public function rules()
    {
        return [
            [['house_id'], 'required', 'message' => 'Необходимо выбрать дом'],
            [['house_id'], 'integer', 'message' => 'Некорректный идентификатор дома'],
            [
                ['house_id'],
                'exist',
                'targetClass' => House::class,
                'targetAttribute' => 'id',
                'message' => 'Дом не найден',
            ],
            [['apartment'], 'string', 'max' => 20, 'message' => 'Не более 20 символов'],
            [['type_id'], 'required', 'message' => 'Необходимо выбрать тип обращения'],
            [['type_id'], 'integer', 'message' => 'Некорректный идентификатор типа'],
            [
                ['type_id'],
                'exist',
                'targetClass' => AppealType::class,
                'targetAttribute' => 'id',
                'message' => 'Тип обращения не найден',
            ],
            [['priority'], 'required', 'message' => 'Необходимо указать приоритет'],
            [['priority'], 'in', 'range' => self::PRIORITIES, 'message' => 'Недопустимый приоритет'],
            [['source'], 'required', 'message' => 'Необходимо указать источник поступления'],
            [['source'], 'in', 'range' => self::SOURCES, 'message' => 'Недопустимый источник поступления'],
            [['applicant_name'], 'required', 'message' => 'Необходимо заполнить имя заявителя'],
            [['applicant_name'], 'string', 'max' => 150, 'message' => 'Не более 150 символов'],
            [['applicant_phone'], 'required', 'message' => 'Необходимо заполнить телефон заявителя'],
            [['applicant_phone'], 'string', 'max' => 50, 'message' => 'Не более 50 символов'],
            [
                ['applicant_phone'],
                'match',
                'pattern' => '/^\+[0-9]{10,}$/',
                'message' => 'Не менее 10 цифр и знака «+»',
            ],
            [['description'], 'required', 'message' => 'Необходимо заполнить описание'],
            [
                ['description'],
                'string',
                'min' => 10,
                'max' => 2000,
                'message' => 'От 10 до 2000 символов',
            ],
            [['status'], 'in', 'range' => self::STATUSES, 'message' => 'Недопустимый статус'],
            [['executor_id'], 'integer', 'message' => 'Некорректный идентификатор исполнителя'],
            [['created_by'], 'integer'],
        ];
    }

    public static function calculateDeadline($priority, $timestamp = null)
    {
        $hours = Yii::$app->params['slaHours'][$priority] ?? 24;
        $timestamp = $timestamp ?? time();
        return date('Y-m-d H:i:s', $timestamp + $hours * 3600);
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['done', 'rejected', 'canceled'], true);
    }

    public function isOverdue()
    {
        if (in_array($this->status, ['done', 'rejected', 'canceled'], true)) {
            return false;
        }
        return !empty($this->deadline_at) && date('Y-m-d H:i:s') > $this->deadline_at;
    }

    public static function formatDate($value)
    {
        if (empty($value)) {
            return null;
        }
        return date('c', strtotime($value));
    }

    public function toApiArray()
    {
        return [
            'id' => (int) $this->id,
            'house_id' => (int) $this->house_id,
            'apartment' => $this->apartment,
            'type_id' => (int) $this->type_id,
            'priority' => $this->priority,
            'source' => $this->source,
            'applicant_name' => $this->applicant_name,
            'applicant_phone' => $this->applicant_phone,
            'description' => $this->description,
            'status' => $this->status,
            'executor_id' => $this->executor_id === null ? null : (int) $this->executor_id,
            'deadline_at' => self::formatDate($this->deadline_at),
            'completed_at' => self::formatDate($this->completed_at),
            'photo_path' => $this->photo_path,
            'result' => $this->result,
            'created_by' => $this->created_by === null ? null : (int) $this->created_by,
            'created_at' => self::formatDate($this->created_at),
            'updated_at' => self::formatDate($this->updated_at),
            'overdue' => $this->isOverdue(),
        ];
    }
}
