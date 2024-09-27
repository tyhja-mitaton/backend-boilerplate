<?php

use app\components\Migration;

/**
 * Class m240923_233342_prize_code_not_unique
 */
class m240923_233342_prize_code_not_unique extends Migration
{
    public $tableName = '{{%prize}}';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->dropIndex('code', $this->tableName);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->createIndex('code', $this->tableName, 'code', true);
    }
}
