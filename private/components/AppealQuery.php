<?php

namespace app\components;

use app\models\Appeal;
use DateTime;

class AppealQuery
{
    public static function restrictTo($query, $user)
    {
        if ($user->role === 'resident') $query->andWhere(['resident_id'=>$user->id]);
        if ($user->role === 'executor') $query->andWhere(['executor_id'=>$user->executor_id]);
        return $query;
    }

    public static function build(array $params, $user, $admin = false)
    {
        $errors = [];
        $query = self::restrictTo(Appeal::find(), $user);

        $status = self::stringParam($params, 'status');
        if ($status !== null && $status !== '') {
            if (!in_array($status, Appeal::STATUSES, true)) {
                $errors['status'][] = 'Недопустимое значение статуса';
            } else {
                $query->andWhere(['status' => $status]);
            }
        }

        $priority = self::stringParam($params, 'priority');
        if ($priority !== null && $priority !== '') {
            if (!in_array($priority, Appeal::PRIORITIES, true)) {
                $errors['priority'][] = 'Недопустимое значение приоритета';
            } else {
                $query->andWhere(['priority' => $priority]);
            }
        }

        foreach (['house_id', 'type_id', 'executor_id'] as $field) {
            $value = self::stringParam($params, $field);
            if ($value === null || $value === '') {
                continue;
            }
            if (!preg_match('/^\d+$/', $value) || (int) $value < 1) {
                $errors[$field][] = 'Некорректный идентификатор';
            } else {
                $query->andWhere([$field => (int) $value]);
            }
        }

        $dateFrom = self::stringParam($params, 'date_from');
        $dateTo = self::stringParam($params, 'date_to');
        $validFrom = true;
        $validTo = true;

        if ($dateFrom !== null && $dateFrom !== '') {
            if (!self::isValidDate($dateFrom)) {
                $errors['date_from'][] = 'Формат даты YYYY-MM-DD';
                $validFrom = false;
            } else {
                $query->andWhere(['>=', 'created_at', $dateFrom . ' 00:00:00']);
            }
        }

        if ($dateTo !== null && $dateTo !== '') {
            if (!self::isValidDate($dateTo)) {
                $errors['date_to'][] = 'Формат даты YYYY-MM-DD';
                $validTo = false;
            } else {
                $query->andWhere(['<=', 'created_at', $dateTo . ' 23:59:59']);
            }
        }

        if ($validFrom && $validTo && $dateFrom && $dateTo && $dateFrom > $dateTo) {
            $errors['date_to'][] = 'Должно быть не меньше date_from';
        }

        $overdue = self::stringParam($params, 'overdue');
        if ($overdue !== null && $overdue !== '') {
            $normalized = strtolower($overdue);
            $now = date('Y-m-d H:i:s');
            if (in_array($normalized, ['1', 'true'], true)) {
                $query->andWhere(['<', 'deadline_at', $now])
                    ->andWhere(['not in', 'status', ['done', 'rejected', 'canceled']]);
            } elseif (in_array($normalized, ['0', 'false'], true)) {
                $query->andWhere([
                    'or',
                    ['in', 'status', ['done', 'rejected', 'canceled']],
                    ['>=', 'deadline_at', $now],
                ]);
            } else {
                $errors['overdue'][] = 'Допустимы значения 0 или 1';
            }
        }

        if ($admin) {
            $source = self::stringParam($params, 'source');
            if ($source !== null && $source !== '') {
                if (!in_array($source, Appeal::SOURCES, true)) {
                    $errors['source'][] = 'Недопустимое значение источника';
                } else {
                    $query->andWhere(['source' => $source]);
                }
            }

            $createdBy = self::stringParam($params, 'created_by');
            if ($createdBy !== null && $createdBy !== '') {
                if (!preg_match('/^\d+$/', $createdBy) || (int) $createdBy < 1) {
                    $errors['created_by'][] = 'Некорректный идентификатор';
                } else {
                    $query->andWhere(['created_by' => (int) $createdBy]);
                }
            }
        }

        $search = self::stringParam($params, 'search');
        if ($search !== null && $search !== '') {
            if (mb_strlen($search)>100) $errors['search'][] = 'Не более 100 знаков';
            else $query->andWhere(['or',['like','description',$search],['like','applicant_name',$search]]);
        }
        $query->orderBy(['id' => SORT_DESC]);

        return [$query, $errors];
    }

    private static function stringParam(array $params, $key)
    {
        if (!array_key_exists($key, $params)) {
            return null;
        }
        if (!is_scalar($params[$key])) {
            return '';
        }
        return trim((string) $params[$key]);
    }

    private static function isValidDate($value)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $date = DateTime::createFromFormat('Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
