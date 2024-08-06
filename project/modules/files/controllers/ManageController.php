<?php

namespace app\modules\files\controllers;

use app\components\CRUDController;
use app\components\interfaces\ReceiptRegionInterface;
use app\models\SystemFileetr;
use app\modules\files\models\FileIndex;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\files\models\File;
use Yii;
use yii\web\Response;

/**
 * CRUD actions for File model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Файлы', //Список
        1 => 'файл', //добавить запись
        2 => 'файла', //добавление записи
    ];

    public array $topButtons = [
        'История' => '/files/history',
    ];

    public string $model = File::class;
    public string $indexModel = FileIndex::class;
    public string $createModel = File::class;
    public string $updateModel = File::class;
    public string $editableModel = File::class;
    public string $deleteModel = File::class;

    public function deletable($model): bool
    {
        return false;
    }

    public function actionDownload($name)
    {
        /* @var $model File */
        $model = File::firstOrFail(['name' => $name]);
        return Yii::$app->getResponse()->sendFile(Yii::getAlias('@app') . '/html/uploads/files/' . $model->file, $model->name);
    }
}
