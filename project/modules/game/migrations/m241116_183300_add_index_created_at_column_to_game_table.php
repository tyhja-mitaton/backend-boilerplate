<?php

use app\components\Migration;

/**
 * Handles adding columns to table `{{%game}}`.
 */
class m241116_183300_add_index_created_at_column_to_game_table extends Migration
{

    public $table = 'game';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createColumnIndex('created_at');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumnIndex('created_at');
    }
}
