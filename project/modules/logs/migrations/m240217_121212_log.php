<?php

use app\components\Migration;

/**
 */
class m240217_121212_log extends Migration
{
    public function up()
    {
        $this->createTable('log', [
            'id' => $this->bigPrimaryKey(),
            'profile_id' => $this->integer(),
            'ip' => $this->string(),
            'module' => $this->string(),
            'controller' => $this->string(),
            'action' => $this->string(),
            'route' => $this->string(),
            'headers' => $this->text(),
            'request' => $this->text(),
            'response' => $this->text(),
            'code' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('log');
    }
}
