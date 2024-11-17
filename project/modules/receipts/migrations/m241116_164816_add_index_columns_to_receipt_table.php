<?php

use app\components\Migration;

/**
 * Handles adding columns to table `{{%receipt}}`.
 */
class m241116_164816_add_index_columns_to_receipt_table extends Migration
{

    public $table = 'receipt';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createColumnIndex('created_at');
        $this->createColumnIndex('profile_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('created_at');
        $this->dropColumnIndex('profile_id');
    }
}
