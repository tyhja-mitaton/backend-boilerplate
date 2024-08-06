<?php

use app\components\Migration;
use app\modules\feedbacks\models\Feedback;

/**
 * Table for Feedback
 */
class m240419_192912_feedback extends Migration
{
    public $table = 'feedback';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'phone' => $this->string(100),
            'email' => $this->string(),
            'file' => $this->string(),
            'ip' => $this->string(),
            'theme_id' => $this->integer(),
            'user_id' => $this->integer(),
            'mail_id' => $this->integer(),
            'text' => $this->text(),
            'agree' => $this->enum(['yes', 'no'], true, 'no'),
            'answer' => $this->text(),
            'answer_at' => $this->dateTime(),
            'profile_id' => $this->integer(),
            'status' => $this->enum(['new', 'open', 'answer'], true, 'new'),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
