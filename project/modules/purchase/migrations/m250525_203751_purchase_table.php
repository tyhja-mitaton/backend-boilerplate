<?php

use app\components\Migration;

/**
 * Class m250525_203751_purchase_table
 */
class m250525_203751_purchase_table extends Migration
{
    public $table = 'purchase';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer()->notNull(),
            'number' => $this->bigInteger()->notNull(),
            'is_valid' => $this->enum(['yes', 'no'], true),
            'created_at' => $this->string(),
        ]);

        $this->createColumnIndex('profile_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('profile_id');
        $this->dropTable($this->table);
    }
}
