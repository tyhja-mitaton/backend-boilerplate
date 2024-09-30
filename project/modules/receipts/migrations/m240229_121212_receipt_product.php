<?php

use app\components\Migration;

/**
 * Table for Receipt_product
 */
class m240229_121212_receipt_product extends Migration
{
    public function up()
    {
        $this->createTable('receipt_product', [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer(),
            'receipt_id' => $this->integer(),
            'pattern_id' => $this->integer(),
            'promotional' => $this->enum(['yes','no'], true, 'no'),
            'black' => $this->enum(['yes','no'], true, 'no'),
            'name' => $this->string(),
            'gtin' => $this->string(),
            'price' => $this->integer()->defaultValue(0),
            'quantity' => $this->double()->defaultValue(0),
            'sum' => $this->integer()->defaultValue(0),
            'payment_type' => $this->integer()->defaultValue(0),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('receipt_product');
    }
}
