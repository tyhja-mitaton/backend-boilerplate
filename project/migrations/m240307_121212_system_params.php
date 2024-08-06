<?php

use yii\db\Migration;

/**
 * Table for system_params
 */
class m240307_121212_system_params extends Migration
{
    public function up()
    {
        $this->createTable('system_parametr', [
            'id' => $this->primaryKey(),
            'parametr' => $this->string(),
            'value' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('system_parametr');
    }
}
