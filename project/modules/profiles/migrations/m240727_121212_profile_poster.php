<?php

use app\components\Migration;

/**
 * Table for Profile
 */
class m240727_121212_profile_poster extends Migration
{
    public $table = 'profile_poster';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer(),
            'text' => $this->string(),
            'color' => $this->string(),
            'ip' => $this->string(100),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
