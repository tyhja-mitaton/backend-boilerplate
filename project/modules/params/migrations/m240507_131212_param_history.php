<?php

use app\components\Migration;

/**
 * Table for param_history
 */
class m240507_131212_param_history extends Migration
{
    public function up()
    {
        $this->createTable('param_history', [
            'id' => $this->primaryKey(),
            'param_id' => $this->integer(),
            'user_id' => $this->integer(),
            'action' => $this->string(10)->defaultValue('update'),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('param_history');
    }
}
