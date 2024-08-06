<?php

use app\components\Migration;

/**
 * Table for Receipt
 */
class m240211_121212_receipt extends Migration
{
    public function up()
    {
        $this->createTable('receipt', [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer(),
            'qr' => $this->string(),
            'buy_at' => $this->dateTime(),
            'status' => $this->string(10)->notNull()->defaultValue('checking'),
            'status_at' => $this->dateTime(),
            'photos' => $this->text(),
            'reject_reason' => $this->string(),
            'checking_reason' => $this->string(),
            'hash' => $this->string(),
            'sum' => $this->bigInteger()->defaultValue(0)->notNull(),
            'promotional_sum' => $this->bigInteger()->defaultValue(0)->notNull(),
            'promotional_count' => $this->double()->defaultValue(0)->notNull(),
            'tin' => $this->bigInteger(),
            'fdn' => $this->bigInteger(),
            'region' => $this->integer(),
            'region_type' => $this->string(10)->defaultValue('none')->notNull(),
            'voted' => $this->enum(['yes', 'no'], true, 'no'),
            'voted_for' => $this->enum(['none', 'timati', 'parad'], true, 'none'),
            'voted_at' => $this->dateTime(),
            'store' => $this->string(),
            'city' => $this->string(),
            'ip' => $this->string(),
            'delivery' => $this->enum(['yes', 'no'], true, 'no'),
            'frod' => $this->enum(['yes', 'no'], true, 'no'),
            'frod_desc' => $this->string(),
            'dublicate_id' => $this->integer(),
            'source' => $this->string(),
            'source_data' => $this->text(),
            'product_names' => $this->text(),
            'fns' => $this->enum(['yes', 'no'], true, 'no'),
            'fns_data' => $this->text(),
            'fns_type' => $this->string(10)->defaultValue('none')->notNull(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
    }

    public function down()
    {
        $this->dropTable('receipt');
    }
}
