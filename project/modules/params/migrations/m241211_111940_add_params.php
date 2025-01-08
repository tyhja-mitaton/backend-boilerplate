<?php

use yii\db\Migration;
use yii\db\Query;

    /**
     * Class m241211_111940_add_params
     */
class m241211_111940_add_params extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $rows = [
            [
                'name' => 'Адрес АПИ приложения',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'apiUrl',
                'value' => 'https://10-whiskas-v-lenta.mnbvcx.ru',
                'group' => 'Основные',
            ],
            [
                'name' => 'Ендпоинт для добавления чека',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'addReceiptTelegramEndpoint',
                'value' => '/bots/telegram/add-receipt',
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