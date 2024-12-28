<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%report_content}}`.
 */
class m241117_112322_add_id_column_to_report_content_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%report_content}}', 'id', $this->primaryKey());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%report_content}}', 'id');
    }
}
