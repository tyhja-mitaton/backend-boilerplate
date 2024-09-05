<?php

use app\components\Migration;

/**
 * Table for Mail
 */
class m240618_121212_mail_webhook extends Migration
{
    public function up()
    {
        $this->createTable('mail_webhook', [
            'id' => $this->primaryKey(),
            'project_key' => $this->string(),
            'url' => $this->string(),
            'user_id' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('mail_webhook');
    }
}
