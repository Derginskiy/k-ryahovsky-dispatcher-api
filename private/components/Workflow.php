<?php
namespace app\components;

use app\models\Appeal;
use app\models\Executor;
use Yii;
use yii\web\NotFoundHttpException;

final class Workflow
{
    /** Called inside the controller transaction. */
    public static function lock($id): Appeal
    {
        $appeal = Appeal::findBySql('SELECT * FROM appeals WHERE id = :id FOR UPDATE', [':id'=>$id])->one();
        if (!$appeal) {
            throw new NotFoundHttpException();
        }
        return $appeal;
    }

    public static function active($id): bool
    {
        return (bool) Yii::$app->db->createCommand(
            "SELECT id FROM executors WHERE id = :id AND status = 'active' FOR UPDATE",
            [':id'=>$id]
        )->queryScalar();
    }

    public static function record(Appeal $appeal, int $actor, string $action): void
    {
        $appeal->updated_at = date('Y-m-d H:i:s');
        if (!$appeal->save(false)) {
            throw new \RuntimeException('Save failed');
        }
        Yii::$app->db->createCommand()->insert('appeal_events', [
            'appeal_id'=>$appeal->id, 'actor_id'=>$actor, 'action'=>$action, 'result'=>$appeal->result,
            'status'=>$appeal->status, 'priority'=>$appeal->priority,
            'executor_id'=>$appeal->executor_id, 'deadline_at'=>$appeal->deadline_at,
            'created_at'=>$appeal->updated_at,
        ])->execute();
    }

    public static function transition(Appeal $a, array $data, bool $admin): array
    {
        $next = $data['status'] ?? '';
        if (!in_array($next, Appeal::STATUSES, true)) {
            return ['status'=>['Неизвестный статус']];
        }
        if ($next === $a->status) {
            return [];
        }
        $reopen = $admin && $next === 'in_progress' && $a->isClosed();
        if (!$reopen && !in_array($next, Appeal::TRANSITIONS[$a->status], true)) {
            return ['status'=>['Переход запрещён']];
        }
        if ($next === 'in_progress' && (!$a->executor_id || !self::active($a->executor_id))) {
            return ['executor_id'=>['Сначала назначьте доступную бригаду']];
        }
        $result = is_string($data['result'] ?? null) ? trim($data['result']) : '';
        if (in_array($next, ['done', 'rejected', 'canceled'], true)
            && (mb_strlen($result)<3 || mb_strlen($result)>1000)) {
            return ['result'=>['Опишите результат или причину, от 3 до 1000 знаков']];
        }
        $a->status = $next;
        $a->result = $a->isClosed() ? $result : null;
        $a->completed_at = $a->isClosed() ? date('Y-m-d H:i:s') : null;
        return [];
    }
}
