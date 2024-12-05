<?php

use app\components\Migration;;

/**
 * Handles adding columns to table `{{%reports_template}}`.
 */
class m241120_172206_add_status_column_to_reports_template_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn(
            '{{%reports_template}}',
            'status',
            $this->enum(['waiting', 'processing', 'completed'], true, 'waiting'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reports_template}}', 'status');
    }
}
