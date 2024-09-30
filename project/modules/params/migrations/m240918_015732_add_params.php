<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m240918_015732_add_params
 */
class m240918_015732_add_params extends Migration
{
    public function up()
    {
        $rows = [
            [
                'name' => 'Максимальное количество дней со времени покупки',
                'description' => 'Чек будет отклонён, если прошло больше этого количества дней со времени покупки',
                'param' => 'maxDaysForReceipt',
                'value' => '7',
                'group' => 'Основные',
            ],
        ];
        foreach ($rows as $row) {
            $param = (new Query)->select('id')->from('param')->where(['param' => $row['param']])->exists();
            if (!$param) {
                $this->insert('param', $row + [
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }
        }
    }

    public function down()
    {

    }
}
