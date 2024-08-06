<?php

use app\components\Migration;

/**
 * Table for Receipt_pattern
 */
class m240229_131212_receipt_pattern extends Migration
{
    public function up()
    {
        $this->createTable('receipt_pattern', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'p_like' => $this->string(),
            'p_notlike' => $this->string(),
            'p_price_from' => $this->integer(),
            'p_price_to' => $this->integer(),
            'status' => $this->string(10)->defaultValue('white'),
            'group' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('receipt_pattern');
    }
}
