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
             * [1] => "Дата регистрации"
             * [2] => "Участник"
             * [3] => "Карта лояльности"
             * [4] => "Дата покупки"
             * [5] => "Подтвержденная покупка"
             * [6] => "Дата создания"
             */
            while ($data = fgetcsv($file, 0, ';')) {
                if ($i > 0) {
                    $model = Purchase::findOne($data[0]);
                    if ($model && $data[5] != 'Нет') {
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