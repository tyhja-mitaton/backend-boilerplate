<?php

use app\components\Migration;

/**
 * Class m240917_143510_add_link_in_prizes
 */
class m240917_143510_add_link_in_prizes extends Migration
{
    public $table = 'prize';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn($this->table, 'file', $this->string(1000)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn($this->table, 'file');
    }
}
