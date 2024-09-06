<?php

use app\components\Migration;

/**
 * Table for Prize
 */
class m240219_202912_raffle_applicant extends Migration
{
    public function up()
    {
        $this->createTable('raffle_applicant', [
            'id' => $this->primaryKey(),
            'raffle_id' => $this->integer(),
            'profile_id' => $this->integer(),
            'receipt_id' => $this->integer(),
            'prize_id' => $this->integer(),
            'prize_number' => $this->integer(),
            'number' => $this->integer(),
            'type' => $this->string(50),
            'win' => $this->enum(['yes','no'], true, 'no'),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->addForeignKey('fk_raffle_applicant_raffle', 'raffle_applicant', 'raffle_id', 'raffle', 'id');
        $this->addForeignKey('fk_raffle_applicant_profile', 'raffle_applicant', 'profile_id', 'profile', 'id');
        $this->addForeignKey('fk_raffle_applicant_receipt', 'raffle_applicant', 'receipt_id', 'receipt', 'id');
        $this->addForeignKey('fk_raffle_applicant_prize', 'raffle_applicant', 'prize_id', 'prize', 'id');
    }

    public function down()
    {
        $this->dropTable('raffle_applicant');
    }
}
