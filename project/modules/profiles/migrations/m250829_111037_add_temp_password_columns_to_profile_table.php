<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `profile`.
 */
class m250829_111037_add_temp_password_columns_to_profile_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('profile', 'temp_password_hash', $this->string(255)->null());
        $this->addColumn('profile', 'temp_password_crypt', $this->string(255)->null());
        $this->addColumn('profile', 'temp_password_expires_at', $this->dateTime()->null());
        $this->addColumn('profile', 'temp_password_used', $this->boolean()->defaultValue(false));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('profile', 'temp_password_hash');
        $this->dropColumn('profile', 'temp_password_crypt');
        $this->dropColumn('profile', 'temp_password_expires_at');
        $this->dropColumn('profile', 'temp_password_used');
    }
}
