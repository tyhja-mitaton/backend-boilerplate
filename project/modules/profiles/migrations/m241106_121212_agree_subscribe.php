<?php

use app\components\Migration;

class m241106_121212_agree_subscribe extends Migration
{
    public $table = 'profile';

    public function up()
    {
        $this->addColumn($this->table, 'agree_subscribe', $this->enum(['yes', 'no'], true, 'no'));
    }

    public function down()
    {
        $this->dropColumn($this->table, 'agree_subscribe');
    }
}
