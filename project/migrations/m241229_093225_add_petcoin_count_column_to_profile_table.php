<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%profile}}`.
 */
class m241229_093225_add_petcoin_count_column_to_profile_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%profile}}', 'petcoin_count', $this->integer()->defaultValue(0));
        $this->addColumn('{{%profile}}', 'is_test_passed', $this->boolean()->defaultValue(0));
        $this->addColumn('{{%profile}}', 'correct_answers_count', $this->integer()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%profile}}', 'petcoin_count');
        $this->dropColumn('{{%profile}}', 'is_test_passed');
        $this->dropColumn('{{%profile}}', 'correct_answers_count');
    }
}
