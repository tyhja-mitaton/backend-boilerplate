<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%poll_report}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%profile}}`
 */
class m250217_165105_create_poll_report_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%poll_report}}', [
            'id' => $this->primaryKey(),
            'question' => $this->string()->notNull(),
            'answer' => $this->string(),
            'profile_id' => $this->integer()->notNull(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // add foreign key for table `{{%profile}}`
        $this->addForeignKey(
            '{{%fk-poll_report-profile_id}}',
            '{{%poll_report}}',
            'profile_id',
            '{{%profile}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%profile}}`
        $this->dropForeignKey(
            '{{%fk-poll_report-profile_id}}',
            '{{%poll_report}}'
        );

        $this->dropTable('{{%poll_report}}');
    }
}
