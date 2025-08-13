<?php

namespace app\modules\purchase\models;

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
                    if ($model && $data[4] != 'Нет' && $model->profile->phone == $data[2] && $model->number == $data[3]) {
                        $model->is_valid = 'yes';
                        $model->save(false);
                    }
                }
                $i++;
            }
            return true;
        }

        return false;
    }
}