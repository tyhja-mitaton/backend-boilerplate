<?php

use app\components\Migration;

/**
 * Class m250821_015031_change_is_valid
 */
class m250821_015031_change_is_valid extends Migration
{
    public $table = 'purchase';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn($this->table, 'is_valid', $this->enum(['yes', 'no']));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn($this->table, 'is_valid', $this->enum(['yes', 'no'], true));
    }
}
