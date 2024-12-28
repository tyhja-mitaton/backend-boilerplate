<?php

use app\components\Migration;


/**
 * Handles the creation of table `{{%reports_file}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%reports_template}}`
 * - `{{%user}}`
 */
class m241120_201437_create_reports_file_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%reports_file}}', [
            'id' => $this->primaryKey(),
            'file_name' => $this->string(),
            'template_id' => $this->integer(),
            'user_id' => $this->integer(),
            'queue_id' => $this->integer(),
            'status' => $this->enum(['wait', 'process', 'done', 'error'], true, 'wait'),
            'created_at' => $this->dateTime(),
        ]);

        // creates index for column `template_id`
        $this->createIndex(
            '{{%idx-reports_file-template_id}}',
            '{{%reports_file}}',
            'template_id'
        );

        // add foreign key for table `{{%reports_template}}`
        $this->addForeignKey(
            '{{%fk-reports_file-template_id}}',
            '{{%reports_file}}',
            'template_id',
            '{{%reports_template}}',
            'id',
            'SET NULL'
        );

        // creates index for column `user_id`
        $this->createIndex(
            '{{%idx-reports_file-user_id}}',
            '{{%reports_file}}',
            'user_id'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-reports_file-user_id}}',
            '{{%reports_file}}',
            'user_id',
            '{{%user}}',
            'id',
            'SET NULL'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%reports_template}}`
        $this->dropForeignKey(
            '{{%fk-reports_file-template_id}}',
            '{{%reports_file}}'
        );

        // drops index for column `template_id`
        $this->dropIndex(
            '{{%idx-reports_file-template_id}}',
            '{{%reports_file}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-reports_file-user_id}}',
            '{{%reports_file}}'
        );

        // drops index for column `user_id`
        $this->dropIndex(
            '{{%idx-reports_file-user_id}}',
            '{{%reports_file}}'
        );

        $this->dropTable('{{%reports_file}}');
    }
}