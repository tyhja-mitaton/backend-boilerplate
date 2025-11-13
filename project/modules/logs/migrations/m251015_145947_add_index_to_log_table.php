<?php


use yii\db\Migration;

/**
 * Class m251015_145947_add_index_to_log_table
 */
class m251015_145947_add_index_to_log_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createIndex('idx-log-created_at', 'log', 'created_at');
        $this->createIndex('idx-log-ip', 'log', 'ip');
        $this->createIndex('idx-log-profile_id', 'log', 'profile_id');

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-log-created_at', 'log');
        $this->dropIndex('idx-log-ip', 'log');
        $this->dropIndex('idx-log-profile_id', 'log');
    }

}
