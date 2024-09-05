<?php

use app\components\Migration;

/**
 * Table for file_history
 */
class m240510_131212_file_history extends Migration
{
    public function up()
    {
        $this->createTable('file_history', [
            'id' => $this->primaryKey(),
            'file_id' => $this->integer(),
            'user_id' => $this->integer(),
            'action' => $this->string(10)->defaultValue('update'),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('file_history');
    }
}
