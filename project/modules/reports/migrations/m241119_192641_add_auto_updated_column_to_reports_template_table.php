<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%reports_template}}`.
 */
class m241119_192641_add_auto_updated_column_to_reports_template_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reports_template}}', 'auto_updated', $this->boolean()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reports_template}}', 'auto_updated');
    }
}
