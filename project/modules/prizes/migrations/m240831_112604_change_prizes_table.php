<?php

use app\components\Migration;

/**
 * Class m240831_112604_change_prizes_table
 */
class m240831_112604_change_prizes_table extends Migration
{
    public $table = 'prize';

    /**
     * {@inheritdoc}
     */
    public function up()
    {
        $this->alterColumn($this->table, 'category', $this->enum(['main', 'guaranteed', 'week', 'month', 'spec', 'game'], true));
        $this->addColumn($this->table, 'stage', $this->string(20));
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        $this->dropColumn($this->table, 'stage');
    }
}
