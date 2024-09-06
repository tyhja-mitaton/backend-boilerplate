<?php

use app\components\Migration;

/**
 * Table for Profile
 */
class m240718_121212_add_ya_columns_in_profile extends Migration
{
    public function up()
    {
        $this->addColumn('profile', 'ya_date', $this->date());
        $this->addColumn('profile', 'ya_is_new_user', $this->integer(1));
        $this->addColumn('profile', 'ya_visit_duration', $this->integer());
        $this->addColumn('profile', 'ya_bounce', $this->integer(1));
        $this->addColumn('profile', 'ya_goals_id', $this->text());
        $this->addColumn('profile', 'ya_first_traffic_source', $this->string());
        $this->addColumn('profile', 'ya_device_category', $this->integer(3));
        $this->addColumn('profile', 'ya_window_client_width', $this->integer());
        $this->addColumn('profile', 'ya_window_client_height', $this->integer());
    }

    public function down()
    {
        $this->dropColumn('profile', 'ya_date');
        $this->dropColumn('profile', 'ya_is_new_user');
        $this->dropColumn('profile', 'ya_visit_duration');
        $this->dropColumn('profile', 'ya_bounce');
        $this->dropColumn('profile', 'ya_goals_id');
        $this->dropColumn('profile', 'ya_first_traffic_source');
        $this->dropColumn('profile', 'ya_device_category');
        $this->dropColumn('profile', 'ya_window_client_width');
        $this->dropColumn('profile', 'ya_window_client_height');
    }
}
