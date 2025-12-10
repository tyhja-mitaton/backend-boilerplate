<?php

use app\components\Migration;

/**
 * Class m250920_045252_receipt_gtin
 */
class m250920_045252_receipt_gtin extends Migration
{
    public $table = 'receipt_gtin';

    const STATUS_WHITE = 'white';
    const STATUS_BLACK = 'black';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'gtin' => $this->string(15),
            'status' => $this->enum([self::STATUS_WHITE, self::STATUS_BLACK], true, self::STATUS_WHITE),
            'group' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
