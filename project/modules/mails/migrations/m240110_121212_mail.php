<?php

use app\components\Migration;

/**
 * Table for Mail
 */
class m240110_121212_mail extends Migration
{
    public function up()
    {
        $this->createTable('mail', [
            'id' => $this->primaryKey(),
            'email' => $this->string(),
            'profile_id' => $this->integer(),
            'user_id' => $this->integer(),
            'job_id' => $this->string(),
            'params' => $this->text(),
            'subject' => $this->string(),
            'template' => $this->string(),
            'view' => $this->string(),
            'project_key' => $this->string(),
            'sent' => $this->enum(['yes','no'], true, 'no'),
            'sent_at' => $this->dateTime(),
            'sent_data' => $this->text(),
            'delivered' => $this->enum(['yes','no'], true, 'no'),
            'delivered_at' => $this->dateTime(),
            'delivered_data' => $this->text(),
            'opened' => $this->enum(['yes','no'], true, 'no'),
            'opened_at' => $this->dateTime(),
            'opened_data' => $this->text(),
            'unsubscribed' => $this->enum(['yes','no'], true, 'no'),
            'unsubscribed_at' => $this->dateTime(),
            'unsubscribed_data' => $this->text(),
            'soft_bounced' => $this->enum(['yes','no'], true, 'no'),
            'soft_bounced_at' => $this->dateTime(),
            'soft_bounced_data' => $this->text(),
            'hard_bounced' => $this->enum(['yes','no'], true, 'no'),
            'hard_bounced_at' => $this->dateTime(),
            'hard_bounced_data' => $this->text(),
            'spam' => $this->enum(['yes','no'], true, 'no'),
            'spam_at' => $this->dateTime(),
            'spam_data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->addForeignKey('fk_mail_profile', 'mail', 'profile_id', 'profile', 'id');
        $this->addForeignKey('fk_mail_user', 'mail', 'user_id', 'user', 'id');
    }

    public function down()
    {
        $this->dropTable('mail');
    }
}
