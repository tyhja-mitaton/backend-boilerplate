<?php

use app\components\Migration;

/**
 * Handles adding columns to table `{{%receipt_history}}`.
 */
class m241116_180901_add_index_column_to_receipt_history_table extends Migration
{

    public $table = 'receipt_history';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createColumnIndex('receipt_id');
        $this->createColumnIndex('profile_id');
        $this->createColumnIndex('user_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('receipt_id');
        $this->dropColumnIndex('profile_id');
        $this->dropColumnIndex('user_id');
    }
}
