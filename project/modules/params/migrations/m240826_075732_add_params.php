<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m240826_075732_add_params
 */
class m240826_075732_add_params extends Migration
{
    public function up()
    {
        $rows = [
            [
                'name' => 'Максимальное количество чеков в день',
                'description' => 'Ограничение по количеству чеков в день',
                'param' => 'maxReceiptsPerDay',
                'value' => '0',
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
