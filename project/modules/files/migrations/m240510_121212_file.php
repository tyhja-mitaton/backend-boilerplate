<?php

use app\components\Migration;

/**
 * Table for File
 */
class m240510_121212_file extends Migration
{
    public function up()
    {
        $this->createTable('file', [
            'id' => $this->primaryKey(),
            'name' => $this->string(50)->unique(),
            'file' => $this->string(),
            'description' => $this->string(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('file');
    }
}
