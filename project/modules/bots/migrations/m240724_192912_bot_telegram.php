<?php

use app\components\Migration;
use app\modules\bots\models\Bot;

/**
 * Table for Bot
 */
class m240724_192912_bot_telegram extends Migration
{
    public $table = 'bot_telegram';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer(),
            'profile_id' => $this->integer(),
            'chat_id' => $this->bigInteger(),
            'message_id' => $this->bigInteger(),
            'first_name' => $this->string(100),
            'username' => $this->string(100),
            'content' => $this->text(),
            'buttons' => $this->text(),
            'type' => $this->string(32),
            'channel' => $this->enum(['in', 'out'], true, 'in'),
            'inline_reset' => $this->enum(['yes', 'no'], true, 'no'),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->createColumnIndex('channel');
        $this->createColumnIndex('inline_reset');
        $this->createColumnIndex('type');
        $this->addForeignKey('fk_' . $this->table . '_profile', $this->table, 'profile_id', 'profile', 'id', 'NO ACTION', 'NO ACTION');
        $this->addForeignKey('fk_' . $this->table . '_user', $this->table, 'user_id', 'user', 'id');
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
