<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%profile_refresh_tokens}}`.
 */
class m250905_160956_create_profile_refresh_tokens_table extends Migration
{
    public string $table = 'profile_refresh_tokens';

    public function safeUp()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey()->unsigned(),
            'profile_id' => $this->integer()->notNull(),
            'token' => $this->string()->notNull(),
            'ip' => $this->string(50),
            'user_agent' => $this->string(1000),
            'created_at' => $this->dateTime()->notNull(),
        ]);

        // Индекс на profile_id для ускорения выборки
        $this->createIndex(
            'idx-profile_refresh_tokens-profile_id',
            $this->table,
            'profile_id'
        );

        $this->createIndex(
            'idx-profile_refresh_tokens-token',
            $this->table,
            'token',
            true
        );

        $this->addForeignKey(
             'fk-profile_refresh_tokens-profile_id',
             $this->table,
             'profile_id',
             'profile',
             'id',
             'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-profile_refresh_tokens-profile_id', $this->table);
        $this->dropIndex('idx-profile_refresh_tokens-token', $this->table);
        $this->dropIndex('idx-profile_refresh_tokens-profile_id', $this->table);
        $this->dropTable($this->table);
    }
}
