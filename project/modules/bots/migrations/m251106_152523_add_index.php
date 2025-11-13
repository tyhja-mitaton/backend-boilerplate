<?php

use yii\db\Migration;

/**
 * Class m250424_222523_add_index
 */
class m251106_152523_add_index extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createIndex('idx-bot_telegram-chat_id', 'bot_telegram', 'chat_id');
        $this->createIndex('idx-bot_telegram-message_id', 'bot_telegram', 'message_id');
        $this->createIndex('idx-bot_telegram-chat_id_message_id', 'bot_telegram', ['message_id', 'chat_id']);
        $this->createIndex('idx-bot_telegram-created_at', 'bot_telegram', 'created_at');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-bot_telegram-chat_id', 'bot_telegram');
        $this->dropIndex('idx-bot_telegram-message_id', 'bot_telegram');
        $this->dropIndex('idx-bot_telegram-chat_id_message_id', 'bot_telegram');
        $this->dropIndex('idx-bot_telegram-created_at', 'bot_telegram');
    }
}
