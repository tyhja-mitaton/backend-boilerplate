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
        $this->alterColumn($this->table, 'category', $this->enum(['main', 'guaranteed', 'week', 'month'], true));
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        $this->alterColumn($this->table, 'category', $this->enum(['main', 'week'], true));
    }
}
