<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%reports_template}}`.
 */
class m241120_173852_add_generated_at_column_to_reports_template_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reports_template}}', 'generated_at', $this->dateTime());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reports_template}}', 'generated_at');
    }
}
