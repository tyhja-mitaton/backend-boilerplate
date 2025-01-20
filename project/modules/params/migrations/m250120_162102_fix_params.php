<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m241211_125240_add_params
 */
class m250120_162102_fix_params extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $param = (new Query)->select('id')->from('param')->where(['param' => 'stopCheckReceiptsOnCheckProducts'])->one();
        $this->delete('param', ['id' => $param['id']]);
        $rows = [
            [
                'name' => 'Добавлены все паттерны',
                'description' => '1 или 0. Если 1, то чеки отклоняются при отсутствии паттернов. Если 0, то чеки будут "На проверке" при отсутствии паттернов.',
                'param' => 'addedAllPatterns',
                'value' => 0,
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