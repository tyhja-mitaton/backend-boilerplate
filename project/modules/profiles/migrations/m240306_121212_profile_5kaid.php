<?php

use app\components\Migration;

/**
 * Table for Profile
 */
class m240306_121212_profile_5kaid extends Migration
{
    public function up()
    {
        $this->createTable('profile_5kaid', [
            'id' => $this->bigPrimaryKey(),
            'profile_id' => $this->integer(),
            'state' => $this->string(),
            'nonce' => $this->string(),
            'verifier' => $this->string(),
            'challenge' => $this->string(),
            '5kaid' => $this->integer(),
            'data' => $this->text(),
            'code' => $this->string(),
            'access_token' => $this->text(),
            'refresh_token' => $this->text(),
            'status' => $this->string(10)->defaultValue("start")->notNull(),
            'ip' => $this->string(100),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('profile_5kaid');
    }
}
