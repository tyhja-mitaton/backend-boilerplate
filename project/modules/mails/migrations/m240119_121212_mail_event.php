<?php

use app\components\Migration;

/**
 * Table for Mail
 */
class m240119_121212_mail_event extends Migration
{
    public function up()
    {
        $this->createTable('mail_event', [
            'id' => $this->bigPrimaryKey(),
            'mail_id' => $this->integer(),
            'status' => $this->string(20),
            'status_at' => $this->dateTime(),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->addForeignKey('fk_mail_event_mail', 'mail_event', 'mail_id', 'mail', 'id');
    }

    public function down()
    {
        $this->dropTable('mail_event');
    }
}
