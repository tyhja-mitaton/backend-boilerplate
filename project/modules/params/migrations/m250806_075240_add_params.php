<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m250806_075240_add_params
 */
class m250806_075240_add_params extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $rows = [
            [
                'name' => 'Ендпоинт для вывода чеков',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'getReceiptsTelegramEndpoint',
                'value' => "/bots/telegram/get-receipts",
                'group' => 'Основные',
            ],
            [
                'name' => 'Ендпоинт для вывода призов',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'getPrizesTelegramEndpoint',
                'value' => "/bots/telegram/get-prizes",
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