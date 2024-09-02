<?php

namespace app\modules\prizes\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeIndex;

/**
 */
class ProfilePrizes extends PrizeIndex
{

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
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
            return ArrayHelper::keyExists($this->type, Prize::TYPE_MAP) ? Prize::TYPE_MAP[$this->type] : '';
        };
        $fields['category'] = 'category';
        $fields['category_name'] = function () {
            return ArrayHelper::keyExists($this->category, Prize::CATEGORY_MAP) ? Prize::CATEGORY_MAP[$this->category] : '';
        };
        $fields['code'] = function () {
            return $this->category ==  Prize::CATEGORY_GUARANTEED && $this->code ? mb_convert_encoding($this->code, 'UTF-8', mb_list_encodings()) : null;
        };

        return $fields;
    }
}
