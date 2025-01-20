<?php

namespace app\modules\params\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m241211_125240_add_params
 */
class m250120_075240_add_params extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $rows = [
            [
                'name' => 'Останавливать проверку чеков на этапе проверки товаров',
                'description' => 'Статус чека при этом будет "На проверке"',
                'param' => 'stopCheckReceiptsOnCheckProducts',
                'value' => false,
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

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

    }
}