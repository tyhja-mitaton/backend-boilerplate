<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%queue_error}}`.
 */
class m241021_092241_create_queue_error_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%queue_error}}', [
            'id' => $this->primaryKey(),
            'unixtimestamp' => $this->integer(),
            'event_date' => $this->dateTime(),
            'message' => $this->text(),
            'job_class' => $this->text(),
            'job_data' => $this->text(),
            'error' => $this->text(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%queue_error}}');
    }
}
