<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Class m241211_125240_add_params
 */
class m241211_125240_add_params extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $rows = [
            [
                'name' => 'Заголовок сообщения при успешной регистрации чека в телеграм плагине',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'addReceiptTelegramSuccessTitle',
                'value' => 'Спасибо за чек',
                'group' => 'Основные',
            ],
            [
                'name' => 'Подзаголовок сообщения при успешной регистрации чека в телеграм плагине',
                'description' => 'Используется для телеграм плагинов',
                'param' => 'addReceiptTelegramSuccessSubtitle',
                'value' => 'Ваш чек будет обрабатываться до 5 рабочих дней.
Узнать статус чека можно в меню в разделе «Мои чеки».',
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
