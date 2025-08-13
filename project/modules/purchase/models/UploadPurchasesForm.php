<?php

namespace app\modules\purchase\models;

use app\modules\prizes\models\Prize;
use yii\base\Model;

class UploadPurchasesForm extends Model
{
    public $csvFile;

    public function rules()
    {
        return [
            [['csvFile'], 'file', 'skipOnEmpty' => false, 'extensions' => 'csv'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'csvFile' => 'Файл с подтверждёнными покупками',
        ];
    }

    public function upload()
    {
        if ($this->validate()) {
            $uploadedFile = \yii\web\UploadedFile::getInstance($this, 'csvFile');
            $filepath = 'uploads/temp/' . $uploadedFile->baseName . '.' . $uploadedFile->extension;
            $uploadedFile->saveAs($filepath);
            $file = fopen($filepath, 'r');
            $i = 0;
            /**
             * [0] => "ID"
             * [1] => "Участник"
             * [2] => "Телефон участника"
             * [3] => "Номер заказа"
             * [4] => "Подтвержденная покупка"
             * [5] => "Дата добавления"
             */
            while ($data = fgetcsv($file, 0, ';')) {
                if ($i > 0) {
                    $model = Purchase::findOne($data[0]);
                    $profile = $model->profile;
                    if ($model && $profile && $model->is_valid == 'no' && $data[4] != 'Нет' && $profile->phone == $data[2] && $model->number == $data[3]) {
                        $model->is_valid = 'yes';
                        if ($model->save(false) && count($profile->prizes) < 6) {
                            $prize = new Prize();
                            $prize->profile_id = $profile->id;
                            $prize->purchase_id = $model->id;
                            $prize->type = Prize::TYPE_BONUS_300;
                            $prize->category = Prize::CATEGORY_GUARANTEED;
                            $prize->status = Prize::STATUS_APPROVED;
                            $prize->data = Prize::TYPE_MAP[$prize->type];
                            $prize->save(false);
                        }
                    }
                }
                $i++;
            }
            return true;
        }

        return false;
    }
}