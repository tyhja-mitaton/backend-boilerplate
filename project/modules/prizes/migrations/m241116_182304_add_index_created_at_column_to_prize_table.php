<?php

use app\components\Migration;

/**
 * Handles adding columns to table `{{%prize}}`.
 */
class m241116_182304_add_index_created_at_column_to_prize_table extends Migration
{

    public $table = 'prize';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createColumnIndex('created_at');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('created_at');
    }
}
