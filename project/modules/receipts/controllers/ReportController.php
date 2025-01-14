<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\receipts\models\fns\ReceiptMain;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptCreate;
use app\modules\receipts\models\ReceiptEditable;
use app\modules\receipts\models\ReceiptIndex;
use app\modules\receipts\models\ReceiptReport;
use app\modules\receipts\models\ReceiptUpdate;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * CRUD actions for Receipt model.
 */
class ReportController extends CRUDController
{
    public array $words = [
        0 => 'Отчёт по чекам', //Список
        1 => 'чек', //добавить запись
        2 => 'чека', //добавление записи
    ];

    public string $model = ReceiptReport::class;
    public string $indexModel = ReceiptReport::class;

    public function creatable(): bool
    {
        return false;
    }

    public function updatable($model): bool
    {
        return false;
    }

    public function viewable($model): bool
    {
        return false;
    }

    public function deletable($model): bool
    {
        return false;
    }
}
