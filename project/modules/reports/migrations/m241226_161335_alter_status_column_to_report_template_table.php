<?php

use app\components\Migration;

/**
 * Class m241226_161335_alter_status_column_to_report_template_table
 */
class m241226_161335_alter_status_column_to_report_template_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn(
            '{{%reports_template}}',
            'status',
            $this->enum(['waiting', 'processing', 'completed', 'error'], true, 'waiting'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn(
            '{{%reports_template}}',
            'status',
            $this->enum(['waiting', 'processing', 'completed'], true, 'waiting'));
    }

}
