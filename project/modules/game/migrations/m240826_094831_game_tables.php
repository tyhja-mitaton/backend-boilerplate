<?php

use app\components\Migration;


/**
 * Class m240826_094831_game_tables
 */
class m240826_094831_game_tables extends Migration
{
    public $table = 'game';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer()->notNull()->comment("Участник"),
            'question_number' => $this->integer()->notNull()->comment("Номер вопроса"),
            'correct_answer_one' => $this->enum(['right', 'left'], true),
            'correct_answer_two' => $this->enum(['right', 'left'], true),
            'answer_one' => $this->enum(['right', 'left'], true),
            'answer_two' => $this->enum(['right', 'left'], true),
            'fingerprint' => $this->string()->notNull()->comment("Фингерпринт"),
            'ip_address' => $this->string()->comment("IP-адрес"),
            'is_correct_answer' => $this->boolean()->notNull()->comment("Ответил верно"),
            'created_at' => $this->dateTime()->comment("Дата создания"),
            'updated_at' => $this->dateTime()->comment("Дата обновления"),
        ]);
        $this->addColumnForeignKey('profile');
    }

    public function down()
    {
        $this->dropColumnForeignKey('profile');
        $this->dropTable($this->table);
    }
}
