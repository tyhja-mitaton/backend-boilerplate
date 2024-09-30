<?php

use app\components\Migration;
use app\modules\prizes\models\Prize;

/**
 * Table for Prize
 */
class m240219_192912_prize extends Migration
{
    public $table = 'prize';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer(),
            'receipt_id' => $this->integer(),
            'raffle_id' => $this->integer(),
            'category' => $this->enum(array_keys(Prize::CATEGORY_MAP)),
            'type' => $this->integer(3),
            'code' => $this->string(100)->unique()->null(),
            'data' => $this->text(),
            'use' => $this->enum(['yes','no'], true, 'no'),
            'use_at' => $this->dateTime(),
            'push' => $this->enum(['yes','no'], true, 'no'),
            'alert' => $this->enum(['yes','no'], true, 'no'),
            'alert_at' => $this->dateTime(),
            'mail_id' => $this->integer(),
            'status' => $this->enum(array_keys(Prize::STATUS_MAP), true, Prize::STATUS_NONE),
            'status_at' => $this->dateTime(),
            'reject_reason' => $this->string(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->createColumnIndex('category');
        $this->createColumnIndex('type');
        $this->addColumnForeignKey('profile');
        $this->addColumnForeignKey('receipt');
        $this->addColumnForeignKey('raffle');
        $this->addColumnForeignKey('mail');
    }

    public function down()
    {
        $this->dropColumnIndex('category');
        $this->dropColumnIndex('type');
        $this->dropColumnForeignKey('profile');
        $this->dropColumnForeignKey('receipt');
        $this->dropColumnForeignKey('raffle');
        $this->dropColumnForeignKey('mail');
        $this->dropTable($this->table);
    }
}
