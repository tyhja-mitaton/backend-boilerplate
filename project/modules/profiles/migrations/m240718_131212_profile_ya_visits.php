<?php

use app\components\Migration;

/**
 * Table for Profile
 */
class m240718_131212_profile_ya_visits extends Migration
{
    public $table = 'profile_ya_visits';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->bigPrimaryKey(),
            'client_id' => $this->bigInteger(),
            'request_id' => $this->integer(),
            'profile_id' => $this->integer(),
            'ya_date' => $this->date(),
            'ya_is_new_user' => $this->integer(1),
            'ya_visit_duration' => $this->integer(),
            'ya_bounce' => $this->integer(1),
            'ya_goals_id' => $this->text(),
            'ya_first_traffic_source' => $this->string(),
            'ya_device_category' => $this->integer(3),
            'ya_window_client_width' => $this->integer(),
            'ya_window_client_height' => $this->integer(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->createColumnIndex('ya_date');
        $this->createColumnIndex('client_id');
        $this->addForeignKey('fk_' . $this->table . '_profile', $this->table, 'profile_id', 'profile', 'id');
    }

    public function down()
    {
        $this->dropTable($this->table);
    }
}
