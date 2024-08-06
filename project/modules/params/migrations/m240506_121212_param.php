<?php

use app\components\Migration;

/**
 * Table for Param
 */
class m240506_121212_param extends Migration
{
    public function up()
    {
        $this->createTable('param', [
            'id' => $this->primaryKey(),
            'param' => $this->string(50)->unique(),
            'value' => $this->string(),
            'group' => $this->string(),
            'name' => $this->string(),
            'description' => $this->string(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('param');
    }
}
