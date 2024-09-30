<?php

use app\components\Migration;

/**
 * Table for Receipt_pattern
 */
class m240418_131212_receipt_history extends Migration
{
    public function up()
    {
        $this->createTable('receipt_history', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'receipt_id' => $this->integer(),
            'profile_id' => $this->integer(),
            'user_id' => $this->integer(),
            'action' => $this->string(10)->defaultValue('update'),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('receipt_history');
    }
}
