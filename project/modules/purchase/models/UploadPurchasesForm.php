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
             * [1] => "Дата загрузки"
             * [2] => "Участник"
             * [3] => "Телефон"
             * [4] => "Номер заказа"
             * [5] => "Дата заказа"
             * [6] => "Город"
             * [7] => "Статус"
             * [8] => "Причина отказа"
             * [9] => "Номер чека"
             * [10] => "Сумма заказа"
             * [11] => "Комментарий"
             * [12] => "Бонусы"
             */
            while ($data = fgetcsv($file, 0, ';')) {
                if ($i > 0) {
                    $model = Purchase::findOne(['number' => $data[4]]);
                    $profile = $model?->profile;
                    if ($model
                        && $profile
                        && $model->is_valid != 'yes'
                        && ($data[11] == 'Да' || $data[11] == 'К начислению')
                        && $profile->phone == $data[3]
                    ) {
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