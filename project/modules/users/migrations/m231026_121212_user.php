<?php

use app\components\Migration;

/**
 * Table for User
 */
class m231026_121212_user extends Migration
{
    public function up()
    {
        $this->createTable('user', [
            'id' => $this->primaryKey(),
            'email' => $this->string()->unique(),
            'phone' => $this->string(),
            'first_name' => $this->string(),
            'last_name' => $this->string(),
            'patronymic' => $this->string(),
            'password_hash' => $this->string(),
            'password_crypt' => $this->string(),
            'auth_key' => $this->string(),
            'status' => $this->string(20)->defaultValue('active'),
            'role' => $this->string()->notNull()->defaultValue(\app\modules\users\models\User::ROLE_ADMIN),
            'auth_code' => $this->integer(),
            'auth_code_at' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('user');
    }
}
