<?php

use yii\db\Migration;

/**
 * Class m250124_202804_auto_sending
 */
class m250124_202804_auto_sending extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('telegram_sending', 'auto_sending_period', $this->integer()->defaultValue(0)->comment("Периодичность авто-рассылки"));
        $this->addColumn('telegram_sending', 'event', $this->integer()->notNull()->comment("Тип рассылки"));
        $this->addColumn('telegram_sending', 'sending_at', $this->dateTime()->comment("Дата рассылки"));

        $this->addColumn('telegram_sending', 'profile_ids', $this->json()->comment("Дата рассылки"));

        $this->addColumn('telegram_sending_profile', 'event', $this->integer()->notNull()->comment("Тип рассылки"));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('telegram_sending_profile', 'event');

        $this->dropColumn('telegram_sending', 'profile_ids');

        $this->dropColumn('telegram_sending', 'event');
        $this->dropColumn('telegram_sending', 'sending_at');
        $this->dropColumn('telegram_sending', 'auto_sending_period');
    }
}
