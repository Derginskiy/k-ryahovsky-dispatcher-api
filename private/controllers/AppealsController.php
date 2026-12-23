<?php
namespace app\controllers;

use app\components\AppealQuery;
use app\components\Workflow;
use app\models\Appeal;
use Yii;
use yii\db\Query;
use yii\web\UploadedFile;

class AppealsController extends BaseApiController
{
    private const EDITABLE = ['house_id', 'apartment', 'type_id', 'priority', 'source',
        'applicant_name', 'applicant_phone', 'description'];

    protected function listing(bool $admin)
    {
        $admin ? $this->requireAdmin() : $this->currentUser();
        [$page,$size,$error] = $this->paginationParams();
        if ($error) return $error;
        [$query,$errors] = AppealQuery::build(Yii::$app->request->get(), $admin);
        if ($errors) return $this->validationError($errors);
        [$items,$pagination] = $this->paginate($query, $page, $size);
        return ['data'=>array_map(fn($a)=>$a->toApiArray(), $items), 'pagination'=>$pagination];
    }

    public function actionIndex() { return $this->listing(false); }

    public function actionView($id)
    {
        $this->currentUser();
        $a = Appeal::findOne($id);
        return $a ? $this->data($a->toApiArray()) : $this->notFound();
    }

    public function actionCreate()
    {
        $user = $this->currentUser();
        $a = new Appeal();
        $data = $this->bodyParams();
        if (array_diff(array_keys($data), self::EDITABLE)) return $this->badField();
        $this->applyScalarFields($a, $data, self::EDITABLE);
        $a->status = 'new';
        $a->created_by = $user->id;
        if (!$a->validate()) return $this->validationError($a->getErrors());
        $now = time();
        $a->created_at = date('Y-m-d H:i:s', $now);
        $a->deadline_at = Appeal::calculateDeadline($a->priority, $now);
        Workflow::record($a, $user->id, 'create');
        return $this->data($a->toApiArray(), 201);
    }

    private function badField()
    {
        return $this->validationError(['body'=>['Проверьте состав полей']]);
    }

    private function closed()
    {
        return $this->validationError(['status'=>['Обращение уже завершено']]);
    }

    public function actionUpdate($id)
    {
        $user = $this->currentUser();
        $a = Workflow::lock($id);
        if ($a->isClosed()) return $this->closed();
        $data = $this->bodyParams();
        if (!$data || array_diff(array_keys($data), self::EDITABLE)) return $this->badField();
        $this->applyScalarFields($a, $data, self::EDITABLE);
        if (!$a->validate()) return $this->validationError($a->getErrors());
        $a->deadline_at = Appeal::calculateDeadline($a->priority, strtotime($a->created_at));
        if ($a->getDirtyAttributes()) Workflow::record($a, $user->id, 'edit');
        return $this->data($a->toApiArray());
    }

    protected function change($id, array $data, string $action, bool $admin=false)
    {
        $user = $admin ? $this->requireAdmin() : $this->currentUser();
        $a = Workflow::lock($id);
        if ($a->isClosed() && !($admin && ($data['status']??'')==='in_progress')) {
            if (count($data)===1 && ($data['status']??'')===$a->status) return $this->data($a->toApiArray());
            return $this->closed();
        }
        $allowed = $admin ? ['status','result','priority','executor_id'] :
            ($action==='assign' ? ['executor_id'] : ['status','result']);
        if (!$data || array_diff(array_keys($data), $allowed)) return $this->badField();
        if (array_key_exists('executor_id', $data)) {
            $eid = $data['executor_id'];
            if (!is_int($eid) || $eid <= 0 || !Workflow::active($eid)) {
                return $this->validationError(['executor_id'=>['Нет активной бригады с таким номером']]);
            }
            if ((int)$a->executor_id !== $eid) $a->executor_id = $eid;
        }
        if (array_key_exists('priority', $data)) {
            if (!in_array($data['priority'], Appeal::PRIORITIES, true)) {
                return $this->validationError(['priority'=>['Недопустимый приоритет']]);
            }
            $a->priority = $data['priority'];
            $a->deadline_at = Appeal::calculateDeadline($a->priority, strtotime($a->created_at));
        }
        if (array_key_exists('result',$data) &&
            !in_array($data['status']??'', ['done','canceled','rejected'],true)) return $this->badField();
        if (array_key_exists('status',$data)) {
            $errors = Workflow::transition($a, $data, $admin);
            if ($errors) return $this->validationError($errors);
        }
        if ($a->getDirtyAttributes()) Workflow::record($a, $user->id, $action);
        return $this->data($a->toApiArray());
    }

    public function actionAssign($id) { return $this->change($id, $this->bodyParams(), 'assign'); }
    public function actionStatus($id) { return $this->change($id, $this->bodyParams(), 'status'); }
    public function actionDelete($id)
    {
        $this->currentUser();
        $a = Workflow::lock($id);
        if ($a->status==='canceled') return $this->noContent();
        if ($a->isClosed()) return $this->closed();
        $r = $this->change($id,['status'=>'canceled','result'=>'Отмена по запросу сотрудника'],'cancel');
        return isset($r['data']) ? $this->noContent() : $r;
    }

    public function actionHistory($id)
    {
        $this->currentUser();
        if (!Appeal::findOne($id)) return $this->notFound();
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
        $this->currentUser();
        [$query,$errors] = AppealQuery::build(Yii::$app->request->get(), false);
        if ($errors) return $this->validationError($errors);
        $counts = array_fill_keys(Appeal::STATUSES,0);
        $rows=$query->select(['status','n'=>'COUNT(*)',
            'late'=>"SUM(deadline_at < :now AND status IN ('new','in_progress'))"])
            ->addParams([':now'=>date('Y-m-d H:i:s')])->orderBy([])->groupBy('status')->asArray()->all();
        $late=0;
        foreach ($rows as $row) {
            $counts[$row['status']]=(int)$row['n'];
            $late+=(int)$row['late'];
        }
        return $this->data(['total'=>array_sum($counts),'by_status'=>$counts,'overdue'=>$late]);
    }

    public function actionUpload()
    {
        $user = $this->currentUser();
        $id = Yii::$app->request->post('appeal_id');
        if ((!is_string($id) && !is_int($id)) || !ctype_digit((string)$id)) return $this->validationError(['appeal_id'=>['Укажите номер']]);
        $a = Workflow::lock($id);
        if ($a->isClosed()) return $this->closed();
        $file = UploadedFile::getInstanceByName('image');
        $mime = $file && !$file->error ? (@getimagesize($file->tempName)['mime']??'') : '';
        $types=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
        if (!$file || !$mime || $file->size>5242880 || ($types[$file->extension]??null)!==$mime) {
            return $this->validationError(['image'=>['Ожидается JPEG или PNG до 5 МиБ']]);
        }
        Yii::$app->db->createCommand()->upsert('appeal_photos', [
            'appeal_id'=>$a->id, 'content'=>file_get_contents($file->tempName),
            'mime'=>$mime, 'created_at'=>date('Y-m-d H:i:s'),
        ])->execute();
        $a->photo_path = '/appeals/'.$a->id.'/photo';
        Workflow::record($a, $user->id, 'photo');
        return $this->noContent();
    }

    public function actionPhoto($id)
    {
        $this->currentUser();
        $image = (new Query())->from('appeal_photos')->where(['appeal_id'=>$id])->one();
        if (!$image) return $this->notFound();
        $response=Yii::$app->response;
        $response->format='raw';
        $response->headers->set('Content-Type',$image['mime']);
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->content=$image['content'];
        return $response;
    }
}
