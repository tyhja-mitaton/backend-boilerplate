<?php

namespace app\modules\prizes\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\PrizeIndex;
use app\modules\prizes\models\PrizeSpec;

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
        return [
            'id' => 'id',
            'use_at' => function () {
                return $this->use_at ? date('d.m.Y', strtotime($this->use_at)) : null;
            },
            'type' => 'type',
            'type_name' => function () {
                return ArrayHelper::keyExists($this->type, PrizeSpec::TYPE_MAP) ? PrizeSpec::TYPE_MAP[$this->type] : '';
            },
            'category' => 'category',
            'category_name' => function () {
                return ArrayHelper::keyExists($this->category, PrizeSpec::CATEGORY_MAP) ? PrizeSpec::CATEGORY_MAP[$this->category] : '';
            },
            'code' => 'code',
            'data' => 'data',
            'stage' => function () {
                return $this->stage ? date('d.m.Y', strtotime($this->stage)) : null;
            },
            'prize_link' => function () {
                return $this->getCertificateUrl();
            },
        ];
    }
}
