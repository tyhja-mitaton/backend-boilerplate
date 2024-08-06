<?php

use app\components\Migration;

/**
 * Table for Profile
 */
class m240214_121212_profile_phone_code extends Migration
{
    public $table = 'profile_phone_code';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'phone' => $this->string(100),
            'code' => $this->integer(),
            'status' => $this->enum(['active','noactive'], true, 'noactive'),
            'ip' => $this->string(100),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->createColumnIndex('phone');
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
