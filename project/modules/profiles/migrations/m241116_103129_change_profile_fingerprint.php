<?php

use app\components\Migration;

/**
 * Class m241116_103129_change_profile_fingerprint
 */
class m241116_103129_change_profile_fingerprint extends Migration
{
    public $table = 'profile';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn($this->table, 'fingerprint', $this->text());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn($this->table, 'fingerprint', $this->string(255));
    }
}
