<?php

use yii\db\Migration;

/**
 * Class m241116_083439_alter_column_to_report_content_table
 */
class m241116_083439_alter_column_to_report_content_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->dropIndex('idx-report_content-unique', '{{%report_content}}');
        $this->dropIndex('idx-report_content-date', '{{%report_content}}');
        $this->dropIndex('idx-report_content-sub_attribute', '{{%report_content}}');
        $this->dropIndex('idx-report_content-attribute', '{{%report_content}}');

        $this->dropColumn('{{%report_content}}', 'date');
        $this->dropColumn('{{%report_content}}', 'subAttribute');

        $this->addColumn('{{%report_content}}', 'sub_attribute', $this->string());
        $this->addColumn('{{%report_content}}', 'start', $this->dateTime()->notNull());
        $this->addColumn('{{%report_content}}', 'end', $this->dateTime()->notNull());

        $this->createIndex('idx-report_content-unique', '{{%report_content}}', ['attribute', 'sub_attribute', 'start', 'end'], true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-report_content-unique', '{{%report_content}}');

        $this->dropColumn('{{%report_content}}', 'sub_attribute');
        $this->dropColumn('{{%report_content}}', 'start');
        $this->dropColumn('{{%report_content}}', 'end');

        $this->addColumn('{{%report_content}}', 'date', $this->date()->notNull());
        $this->addColumn('{{%report_content}}', 'subAttribute', $this->string());

        $this->createIndex('idx-report_content-attribute', '{{%report_content}}', 'attribute');
        $this->createIndex('idx-report_content-sub_attribute', '{{%report_content}}', 'subAttribute');
        $this->createIndex('idx-report_content-date', '{{%report_content}}', 'date');
        $this->createIndex('idx-report_content-unique', '{{%report_content}}', ['attribute', 'subAttribute', 'date'], true);
    }
}
