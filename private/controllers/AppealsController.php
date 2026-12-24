<?php
namespace app\controllers;

use app\components\AppealQuery;
use app\components\Workflow;
use app\models\Appeal;
use Yii;
use yii\db\Query;

class AppealsController extends BaseApiController
{
    private const EDITABLE=['house_id','apartment','type_id','priority','source',
        'applicant_name','applicant_phone','description'];

    protected function listing(bool $admin)
    {
        $user=$admin ? $this->requireAdmin() : $this->currentUser();
        [$page,$size,$error]=$this->paginationParams();
        if ($error) return $error;
        [$query,$errors]=AppealQuery::build(Yii::$app->request->get(),$user,$admin);
        if ($errors) return $this->validationError($errors);
        [$items,$pagination]=$this->paginate($query,$page,$size);
        return ['data'=>array_map(fn($a)=>$a->toApiArray(),$items),'pagination'=>$pagination];
    }

    public function actionIndex() { return $this->listing(false); }

    private function visible($id)
    {
        return AppealQuery::restrictTo(Appeal::find()->where(['id'=>$id]),$this->currentUser())->one();
    }

    public function actionView($id)
    {
        $a=$this->visible($id);
        return $a ? $this->data($a->toApiArray()) : $this->notFound();
    }

    public function actionCreate()
    {
        $user=$this->allow('resident','dispatcher','admin');
        $a=new Appeal();
        $data=$this->bodyParams();
        if ($user->role==='resident') {
            if (array_diff(array_keys($data),['house_id','apartment','type_id','description','priority'])) {
                return $this->badField();
            }
            $data['source']='portal';
            $data['applicant_name']=mb_substr($user->first_name.' '.$user->last_name,0,150);
            $data['applicant_phone']=$user->phone;
            $data['priority']=$data['priority'] ?? 'urgent';
            $a->resident_id=$user->id;
        } elseif (($data['source']??'')==='portal') {
            return $this->validationError(['source'=>['Канал portal предназначен для заявок жителей']]);
        }
        if (array_diff(array_keys($data),self::EDITABLE)) return $this->badField();
        $this->applyScalarFields($a,$data,self::EDITABLE);
        if (!$a->resident_id && $a->source==='portal') return $this->badField();
        $a->status='new';
        $a->created_by=$user->id;
        if (!$a->validate()) return $this->validationError($a->getErrors());
        $now=time();
        $a->created_at=date('Y-m-d H:i:s',$now);
        $a->deadline_at=Appeal::calculateDeadline($a->priority,$now);
        Workflow::record($a,$user,'create');
        return $this->data($a->toApiArray(),201);
    }

    private function badField()
    {
        return $this->validationError(['body'=>['Проверьте состав полей']]);
    }

    private function closed()
    {
        return $this->validationError(['status'=>['Для этой операции нужна открытая заявка на этапе приёма или работы']]);
    }

    public function actionUpdate($id)
    {
        $user=$this->allow('dispatcher','admin');
        $a=Workflow::lock($id,$user);
        if (!in_array($a->status,['new','in_progress'],true)) return $this->closed();
        $data=$this->bodyParams();
        $allowed=$a->resident_id ? ['priority'] : self::EDITABLE;
        if (!$data || array_diff(array_keys($data),$allowed)) return $this->badField();
        $this->applyScalarFields($a,$data,$allowed);
        if (isset($data['source']) && $a->source==='portal') return $this->badField();
        if (!$a->validate()) return $this->validationError($a->getErrors());
        $a->deadline_at=Appeal::calculateDeadline($a->priority,strtotime($a->created_at));
        if ($a->getDirtyAttributes()) Workflow::record($a,$user,'edit');
        return $this->data($a->toApiArray());
    }

    protected function change($id,array $data,string $action,bool $admin=false)
    {
        $user=$admin ? $this->requireAdmin() : $this->currentUser();
        $a=Workflow::lock($id,$user);
        $reopen=$admin && $a->isClosed() && ($data['status']??'')==='in_progress';
        if ($a->isClosed() && !$reopen) return $this->closed();
        $allowed=$admin ? ['status','result','reason','priority','executor_id'] :
            ($action==='assign' ? ['executor_id'] : ['status','result','reason']);
        if (!$data || array_diff(array_keys($data),$allowed)) return $this->badField();
        if ($action!=='assign' && !$admin && !isset($data['status'])) return $this->badField();
        if (!isset($data['status']) && (array_key_exists('reason',$data) || array_key_exists('result',$data))) {
            return $this->badField();
        }
        if (array_key_exists('executor_id',$data) || array_key_exists('priority',$data)) {
            if (!$reopen && !in_array($a->status,['new','in_progress'],true)) return $this->closed();
        }
        if (array_key_exists('executor_id',$data)) {
            $eid=$data['executor_id'];
            if (!is_int($eid) || $eid<=0 || !Workflow::active($eid)) {
                return $this->validationError(['executor_id'=>['Нет активной бригады с таким номером']]);
            }
            $a->executor_id=$eid;
        }
        if (array_key_exists('priority',$data)) {
            if (!in_array($data['priority'],Appeal::PRIORITIES,true)) {
                return $this->validationError(['priority'=>['Недопустимый приоритет']]);
            }
            $a->priority=$data['priority'];
            $a->deadline_at=Appeal::calculateDeadline($a->priority,strtotime($a->created_at));
        }
        if (array_key_exists('status',$data)) {
            $errors=Workflow::transition($a,$user,$data,$action);
            if ($errors) return $this->validationError($errors);
        }
        if ($a->getDirtyAttributes()) Workflow::record($a,$user,$action,Workflow::text($data['reason']??null));
        return $this->data($a->toApiArray());
    }

    public function actionAssign($id)
    {
        $this->allow('dispatcher','admin');
        return $this->change($id,$this->bodyParams(),'assign');
    }

    public function actionStatus($id)
    {
        $this->allow('dispatcher','admin','executor');
        return $this->change($id,$this->bodyParams(),'status');
    }

    public function actionConfirm($id)
    {
        $this->allow('resident');
        if (Yii::$app->request->rawBody!=='' && $this->bodyParams()) return $this->badField();
        return $this->change($id,['status'=>'done'],'confirm');
    }

    public function actionReturn($id)
    {
        $this->allow('resident');
        $data=$this->bodyParams();
        if (array_diff(array_keys($data),['reason'])) return $this->badField();
        return $this->change($id,['status'=>'in_progress','reason'=>$data['reason']??null],'return');
    }

    public function actionDelete($id)
    {
        $user=$this->allow('dispatcher','admin');
        $a=Workflow::lock($id,$user);
        if ($a->status==='canceled') return $this->noContent();
        if ($a->isClosed()) return $this->closed();
        $r=$this->change($id,['status'=>'canceled','result'=>'Отмена по запросу сотрудника'],'cancel');
        return isset($r['data']) ? $this->noContent() : $r;
    }

    public function actionHistory($id)
    {
        if (!$this->visible($id)) return $this->notFound();
        $rows=(new Query())->from('appeal_events')->where(['appeal_id'=>$id])->orderBy('id')->all();
        foreach ($rows as &$row) {
            foreach (['id','appeal_id','actor_id','executor_id'] as $k) {
                if ($row[$k]!==null) $row[$k]=(int)$row[$k];
            }
            foreach (['deadline_at','created_at'] as $k) $row[$k]=Appeal::formatDate($row[$k]);
        }
        return $this->data($rows);
    }

    public function actionSummary()
    {
        [$query,$errors]=AppealQuery::build(Yii::$app->request->get(),$this->currentUser());
        if ($errors) return $this->validationError($errors);
        $counts=array_fill_keys(Appeal::STATUSES,0);
        $rows=$query->select(['status','n'=>'COUNT(*)',
            'late'=>"SUM(deadline_at < :now AND status NOT IN ('done','rejected','canceled'))"])
            ->addParams([':now'=>date('Y-m-d H:i:s')])->orderBy([])->groupBy('status')->asArray()->all();
        $late=0;
        foreach ($rows as $row) {
            $counts[$row['status']]=(int)$row['n'];
            $late+=(int)$row['late'];
        }
        return $this->data(['total'=>array_sum($counts),'by_status'=>$counts,'overdue'=>$late]);
    }
}
