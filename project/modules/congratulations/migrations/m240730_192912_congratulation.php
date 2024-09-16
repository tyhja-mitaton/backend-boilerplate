<?php

use app\components\Migration;
use app\modules\congratulations\models\Congratulation;

/**
 * Table for Congratulation
 */
class m240730_192912_congratulation extends Migration
{
    public $table = 'congratulation';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'first_name' => $this->string(),
            'first_name_id' => $this->integer(),
            'last_name' => $this->string(),
            'last_name_id' => $this->string(),
            'text' => $this->string(),
            'text_id' => $this->integer(),
            'ip' => $this->string(),
            'code' => $this->integer()->unique(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
