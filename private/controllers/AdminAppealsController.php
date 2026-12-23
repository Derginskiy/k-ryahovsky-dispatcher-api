<?php
namespace app\controllers;

final class AdminAppealsController extends AppealsController
{
    public function actionIndex() { return $this->listing(true); }
    public function actionUpdate($id)
    {
        $this->requireAdmin();
        return $this->change($id, $this->bodyParams(), 'admin', true);
    }
}
