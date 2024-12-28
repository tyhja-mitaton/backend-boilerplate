<?php

use app\components\Migration;

/**
 * Handles adding columns to table `{{%receipt_product}}`.
 */
class m241116_174743_add_index_columns_to_receipt_product_table extends Migration
{

    public $table = 'receipt_product';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createColumnIndex('receipt_id');
        $this->createColumnIndex('profile_id');
        $this->createColumnIndex('pattern_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('receipt_id');
        $this->dropColumnIndex('profile_id');
        $this->dropColumnIndex('pattern_id');
    }
}
