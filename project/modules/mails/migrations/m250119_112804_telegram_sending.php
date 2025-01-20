<?php

use yii\db\Migration;

/**
 * Class m250119_112804_telegram_sending
 */
class m250119_112804_telegram_sending extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('telegram_sending', [
            'id' => $this->primaryKey()->comment("ID"),
            'title' => $this->string(255)->comment("Заголовок"),
            'text' => $this->text()->notNull()->comment("Текст"),
            'status' => $this->integer()->notNull()->comment("Статус"),
            'created_at' => $this->dateTime()->comment("Дата создания"),
            'updated_at' => $this->dateTime()->comment("Дата обновления"),
        ]);

        $this->createTable('telegram_sending_profile', [
            'id' => $this->primaryKey()->comment("ID"),
            'telegram_sending_id' => $this->integer()->notNull()->comment("ID рассылки"),
            'profile_id' => $this->integer()->notNull()->comment("ID профиля"),
            'status' => $this->integer()->notNull()->comment("Статус"),
            'created_at' => $this->dateTime()->comment("Дата создания"),
            'updated_at' => $this->dateTime()->comment("Дата обновления"),
        ]);

        $this->createIndex('idx-telegram_sending_profile-telegram_sending_id', 'telegram_sending_profile', 'telegram_sending_id');
        $this->createIndex('idx-telegram_sending_profile-profile_id', 'telegram_sending_profile', 'profile_id');

        $this->addForeignKey(
            'fk-telegram_sending_profile-telegram_sending_id',
            'telegram_sending_profile',
            'telegram_sending_id',
            'telegram_sending',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-telegram_sending_profile-profile_id',
            'telegram_sending_profile',
            'profile_id',
            'profile',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-telegram_sending_profile-profile_id', 'telegram_sending_profile');
        $this->dropForeignKey('fk-telegram_sending_profile-telegram_sending_id', 'telegram_sending_profile');
        $this->dropIndex('idx-telegram_sending_profile-profile_id', 'telegram_sending_profile');
        $this->dropIndex('idx-telegram_sending_profile-telegram_sending_id', 'telegram_sending_profile');
        $this->dropTable('telegram_sending_profile');
        $this->dropTable('telegram_sending');
    }
}
