<?php

use yii\db\Migration;


class m250926_174546_add_token_hash_to_profile_table extends Migration
{

    public function safeUp()
    {
        $this->addColumn('profile', 'token_hash', $this->string(64)->null()->after('status'));
    }

    public function safeDown()
    {
        $this->dropColumn('profile', 'token_hash');
    }

}
