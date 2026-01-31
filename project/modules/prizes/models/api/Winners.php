<?php

namespace app\modules\prizes\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\PrizeIndex;
use app\modules\prizes\models\PrizeSpec;

/**
 */
class Winners extends PrizeIndex
{

    public $user_email;

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['user_name', 'user_email'], 'safe'],
            [['use_at'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
        ];
    }

    public function fields(): array
    {
        $fields = [];
        $fields['use_at'] = function () {
            return $this->use_at ? date('d.m.Y', strtotime($this->use_at)) : null;
        };
        $fields['type'] = 'type';
        $fields['type_name'] = function () {
            return ArrayHelper::keyExists($this->type, PrizeSpec::TYPE_MAP) ? PrizeSpec::TYPE_MAP[$this->type] : '';
        };
        $fields['category'] = 'category';
        $fields['category_name'] = function () {
            return ArrayHelper::keyExists($this->category, PrizeSpec::CATEGORY_MAP) ? PrizeSpec::CATEGORY_MAP[$this->category] : '';
        };
        $fields['user_email'] = function () {
            return $this->profile->secretEmail;
        };
        $fields['user_name'] = function () {
            return $this->profile->first_name;
        };
        $fields['stage'] = function () {
            return $this->stage ? date('d.m.Y', strtotime($this->stage)) : null;
        };
        $fields['receipt_date'] = function () {
            return $this->receipt->created_at ? date('d.m.Y', strtotime($this->receipt->created_at)) : null;
        };

        return $fields;
    }
}
