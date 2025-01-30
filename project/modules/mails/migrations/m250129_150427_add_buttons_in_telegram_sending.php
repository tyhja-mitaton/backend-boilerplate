<?php

use yii\db\Migration;

/**
 * Class m250130_090427_add_buttons_in_telegram_sending
 */
class m250129_150427_add_buttons_in_telegram_sending extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('telegram_sending', 'buttons', $this->json()->comment("Кнопки"));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('telegram_sending', 'buttons');
    }
}
