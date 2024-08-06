<?php

use app\components\Migration;

/**
 * Table for Raffle
 */
class m240207_195912_raffle extends Migration
{
    public function up()
    {
        $this->createTable('raffle', [
            'id' => $this->primaryKey(),
            'category' => $this->string(20)->notNull()->defaultValue('week'),
            'region_type' => $this->string(20)->notNull()->defaultValue('none'),
            'prize1' => $this->integer()->defaultValue(0)->notNull(),
            'prize2' => $this->integer()->defaultValue(0)->notNull(),
            'prize3' => $this->integer()->defaultValue(0)->notNull(),
            'prize4' => $this->integer()->defaultValue(0)->notNull(),
            'prize5' => $this->integer()->defaultValue(0)->notNull(),
            'prize6' => $this->integer()->defaultValue(0)->notNull(),
            'prize7' => $this->integer()->defaultValue(0)->notNull(),
            'prize8' => $this->integer()->defaultValue(0)->notNull(),
            'prize9' => $this->integer()->defaultValue(0)->notNull(),
            'prize10' => $this->integer()->defaultValue(0)->notNull(),
            'prize11' => $this->integer()->defaultValue(0)->notNull(),
            'start' => $this->dateTime(),
            'end' => $this->dateTime(),
            'raffle_date' => $this->dateTime(),
            'raffle' => $this->enum(['yes','no'], true, 'no'),
            'raffle_at' => $this->dateTime(),
            'formula' => $this->string(20),
            'data' => $this->text(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('raffle');
    }
}
