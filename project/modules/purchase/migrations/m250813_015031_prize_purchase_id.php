<?php

use app\components\Migration;

/**
 * Class m250813_015031_prize_purchese_id
 */
class m250813_015031_prize_purchase_id extends Migration
{
    public $table = 'prize';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn($this->table, 'purchase_id', $this->integer());
        $this->createIndex('idx-prize-purchase_id', $this->table, 'purchase_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn($this->table, 'purchase_id');
    }
}
