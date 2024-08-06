<?php

use yii\db\Migration;

/**
 * Table for system_params
 */
class m240624_121212_datas extends Migration
{
    public function up()
    {
        $this->execute(file_get_contents(__DIR__ . '/datas.sql'));
    }

    public function down()
    {
    }
}
