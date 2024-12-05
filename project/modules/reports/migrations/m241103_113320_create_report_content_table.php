<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%report_content}}`.
 */
class m241103_113320_create_report_content_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%report_content}}', [
            'attribute' => $this->string()->notNull(),
            'subAttribute' => $this->string(),
            'value' => $this->integer()->notNull(),
            'date' => $this->date()->notNull(),
            'finish' => $this->boolean()->notNull(),
        ]);

        $this->createIndex('idx-report_content-attribute', '{{%report_content}}', 'attribute');
        $this->createIndex('idx-report_content-sub_attribute', '{{%report_content}}', 'subAttribute');
        $this->createIndex('idx-report_content-date', '{{%report_content}}', 'date');

        $this->createIndex('idx-report_content-unique', '{{%report_content}}', ['attribute', 'subAttribute', 'date'], true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-report_content-unique', '{{%report_content}}');
        $this->dropIndex('idx-report_content-date', '{{%report_content}}');
        $this->dropIndex('idx-report_content-sub_attribute', '{{%report_content}}');
        $this->dropIndex('idx-report_content-attribute', '{{%report_content}}');

        $this->dropTable('{{%report_content}}');
    }
}
