<?php

use app\components\Migration;
use app\modules\congratulations\models\Congratulation;

/**
 * Table for Congratulation
 */
class m240730_202912_congratulation_text extends Migration
{
    public $table = 'congratulation_text';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'key' => $this->integer(),
            'short' => $this->string(),
            'full' => $this->string(),
            'type' => $this->string(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
