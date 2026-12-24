<?php
namespace app\components;

use app\models\Appeal;
use app\models\User;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;

final class Workflow
{
    // Все изменяющие операции выполняются внутри транзакции BaseApiController.
    public static function lock($id, User $user): Appeal
    {
        $a = Appeal::findBySql('SELECT * FROM appeals WHERE id = :id FOR UPDATE', [':id'=>$id])->one();
        if (!$a || ($user->role==='resident' && (int)$a->resident_id!==(int)$user->id)
            || ($user->role==='executor' && (int)$a->executor_id!==(int)$user->executor_id)) {
            throw new NotFoundHttpException();
        }
        return $a;
    }

    public static function active($id): bool
    {
        return (bool) Yii::$app->db->createCommand(
            "SELECT id FROM executors WHERE id = :id AND status = 'active' FOR UPDATE",
            [':id'=>$id]
        )->queryScalar();
    }

    public static function record(Appeal $a, User $user, string $action, ?string $reason=null): void
    {
        $a->updated_at = date('Y-m-d H:i:s');
        if (!$a->save(false)) throw new \RuntimeException('Save failed');
        Yii::$app->db->createCommand()->insert('appeal_events', [
            'appeal_id'=>$a->id, 'actor_id'=>$user->id, 'actor_role'=>$user->role,
            'action'=>$action, 'result'=>$a->result, 'reason'=>$reason,
            'status'=>$a->status, 'priority'=>$a->priority,
            'executor_id'=>$a->executor_id, 'deadline_at'=>$a->deadline_at,
            'created_at'=>$a->updated_at,
        ])->execute();
    }

    public static function text($v): ?string
    {
        $s=is_string($v) ? trim($v) : '';
        return mb_strlen($s)>=3 && mb_strlen($s)<=1000 ? $s : null;
    }

    public static function transition(Appeal $a, User $user, array $data, string $action): array
    {
        $next=$data['status'] ?? '';
        $old=$a->status;
        $online=$a->resident_id!==null;
        $worker=$user->role==='executor';
        $resident=$user->role==='resident';
        $staff=!$resident && !$worker;
        $reopen=$action==='admin' && $user->role==='admin' && $a->isClosed();
        if ($worker && !in_array($next,['in_progress','review'],true)) throw new ForbiddenHttpException();
        $valid=false;
        if ($reopen) {
            $valid=$next==='in_progress';
        } elseif ($resident) {
            $valid=$old==='awaiting_confirmation' && $online &&
                (($action==='confirm' && $next==='done') || ($action==='return' && $next==='in_progress'));
        } elseif ($old==='new' && $next==='in_progress') {
            $valid=true;
        } elseif ($old==='in_progress' && $next==='review') {
            $valid=$worker;
        } elseif ($staff) {
            $valid=($old==='review' && $next==='in_progress')
                || ($old==='review' && $online && $next==='awaiting_confirmation')
                || (!$online && in_array($old,['in_progress','review'],true) && $next==='done')
                || (in_array($old,['new','in_progress'],true) && in_array($next,['rejected','canceled'],true));
        }
        if (!$valid) return ['status'=>['Переход запрещён для текущего этапа']];
        if (in_array($next,['in_progress','review','awaiting_confirmation'],true)
            && (!$a->executor_id || !self::active($a->executor_id))) {
            return ['executor_id'=>['Сначала назначьте доступную бригаду']];
        }

        $needsResult=in_array($next,['review','rejected','canceled'],true)
            || ($old==='in_progress' && $next==='done');
        $needsReason=$next==='in_progress' && in_array($old,['review','awaiting_confirmation'],true);
        if ($needsResult) {
            $result=self::text($data['result']??null);
            if ($result===null) return ['result'=>['Опишите результат или причину, от 3 до 1000 знаков']];
            $a->result=$result;
        } elseif (array_key_exists('result',$data)) {
            return ['result'=>['На этом этапе нельзя менять результат']];
        }
        if ($needsReason && self::text($data['reason']??null)===null) {
            return ['reason'=>['Укажите причину возврата, от 3 до 1000 знаков']];
        }
        if (!$needsReason && array_key_exists('reason',$data)) return ['reason'=>['Лишнее поле']];
        if ($next==='in_progress') $a->result=null;
        $a->status=$next;
        $a->completed_at=$a->isClosed() ? date('Y-m-d H:i:s') : null;
        return [];
    }
}
