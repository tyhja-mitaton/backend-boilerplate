<?php

use app\components\Migration;

/**
 * Table for Receipt_tin
 */
class m240229_141212_receipt_tin extends Migration
{
    public function up()
    {
        $this->createTable('receipt_tin', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'tin' => $this->bigInteger(),
            'type' => $this->string(10)->defaultValue('store')->notNull(),
            'status' => $this->string(10)->defaultValue('white'),
            'group' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('receipt_tin');
    }
}
