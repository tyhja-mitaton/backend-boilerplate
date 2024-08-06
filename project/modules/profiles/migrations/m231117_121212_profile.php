<?php

use app\components\interfaces\GenderInterface;
use app\components\Migration;
use app\modules\profiles\models\Profile;

/**
 * Table for Profile
 */
class m231117_121212_profile extends Migration
{
    public $table = 'profile';

    public function up()
    {
        $this->createTable($this->table, [
            'id' => $this->primaryKey(),
            'login' => $this->string()->unique(),
            'email' => $this->string()->unique(),
            'phone' => $this->string(),
            'first_name' => $this->string(),
            'last_name' => $this->string(),
            'patronymic' => $this->string(),
            'gender' => $this->enum(array_keys(GenderInterface::GENDER_MAP), true, GenderInterface::GENDER_UNKNOWN),
            'birthday' => $this->date(),
            'city' => $this->string(100),
            'region' => $this->string(100),
            'country' => $this->string(100),
            'ya_id' => $this->bigInteger(),
            'address' => $this->string(),
            'receipt_region' => $this->integer(),
            'receipt_region_type' => $this->string(10)->defaultValue('none')->notNull(),
            'fingerprint' => $this->string(),
            'agree_rules' => $this->enum(['yes', 'no'], true, 'no'),
            'agree_pd' => $this->enum(['yes', 'no'], true, 'no'),
            'agree_other' => $this->enum(['yes', 'no'], true, 'no'),
            'reg_bot' => $this->enum(['yes', 'no'], true, 'no'),
            'finish' => $this->enum(['yes', 'no'], true, 'no'),
            'telegram_id' => $this->bigInteger(),
            'x5id' => $this->bigInteger()->unique(),
            'soc_yandex' => $this->string(),
            'soc_vkontakte' => $this->string(),
            'soc_facebook' => $this->string(),
            'soc_odnoklassniki' => $this->string(),
            'soc_google' => $this->string(),
            'soc_mailru' => $this->string(),
            'soc_apple' => $this->string(),
            'lang' => $this->string(3)->defaultValue('ru'),
            'password_hash' => $this->string(),
            'password_crypt' => $this->string(),
            'auth_key' => $this->string()->unique(),
            'status' => $this->enum(array_keys(Profile::STATUS_MAP), true, Profile::STATUS_ACTIVE),
            'avatar' => $this->string(),
            'hash' => $this->string(32)->unique(),
            'promocode' => $this->string(8)->unique()->notNull(),
            'referral' => $this->string(8)->null(),
            'phone_confirm' => $this->enum(['yes', 'no'], true, 'no'),
            'phone_confirm_at' => $this->dateTime(),
            'email_confirm' => $this->enum(['yes', 'no'], true, 'no'),
            'email_confirm_at' => $this->dateTime(),
            'auth_code' => $this->integer(),
            'auth_code_at' => $this->dateTime(),
            'ip' => $this->string(100),
            'about' => $this->text(),
            'receipt_fn' => $this->string(),
            'receipt_fd' => $this->string(),
            'receipt_fp' => $this->string(),
            'receipt_date' => $this->string(),
            'receipt_time' => $this->string(),
            'receipt_sum' => $this->string(),
            'delivery_fullname' => $this->string(),
            'delivery_bithday' => $this->date(),
            'delivery_passport_serial' => $this->string(),
            'delivery_passport_issued_who' => $this->string(),
            'delivery_passport_issued_date' => $this->date(),
            'delivery_passport_code' => $this->string(),
            'delivery_passport_tin' => $this->bigInteger(),
            'delivery_phone' => $this->string(),
            'delivery_region' => $this->string(),
            'delivery_city' => $this->string(),
            'delivery_street' => $this->string(),
            'delivery_home' => $this->string(),
            'delivery_bilding' => $this->string(),
            'delivery_structure' => $this->string(),
            'delivery_flat' => $this->string(),
            'delivery_index' => $this->string(),
            'delivery_agree' => $this->string(3)->defaultValue('no')->notNull(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);
        $this->createColumnIndex('created_at');
        $this->createColumnIndex('receipt_region');
        $this->createColumnIndex('receipt_region_type');
        $this->createColumnIndex('ya_id');
    }

    public function down()
    {
        $this->dropColumnIndex('created_at');
        $this->dropColumnIndex('receipt_region');
        $this->dropColumnIndex('receipt_region_type');
        $this->dropTable($this->table);
    }
}
