<?php

namespace app\modules\prizes\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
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
        return [
            'id' => 'id',
            'use_at' => function () {
                return $this->use_at ? date('d.m.Y', strtotime($this->use_at)) : null;
            },
            'type' => 'type',
            'type_name' => function () {
                return ArrayHelper::keyExists($this->type, Prize::TYPE_MAP) ? Prize::TYPE_MAP[$this->type] : '';
            },
            'category' => 'category',
            'category_name' => function () {
                return ArrayHelper::keyExists($this->category, Prize::CATEGORY_MAP) ? Prize::CATEGORY_MAP[$this->category] : '';
            },
            'code' => 'code',
            'code_name' => function () {
                return match ($this->category) {
                    Prize::CATEGORY_GUARANTEED => ArrayHelper::keyExists($this->code, PrizeDistribution::CODE_DIGITAL_MAP)
                        ? PrizeDistribution::CODE_DIGITAL_MAP[$this->code]['name']
                        : '',
                    Prize::CATEGORY_WEEK, Prize::CATEGORY_MONTH, Prize::CATEGORY_SPEC => ArrayHelper::keyExists($this->code, PrizeDistribution::CODE_PRIZES_MAP)
                        ? PrizeDistribution::CODE_PRIZES_MAP[$this->code]['name']
                        : '',
                    Prize::CATEGORY_MAIN => PrizeDistribution::MAIN_PRIZE['name'],
                    Prize::CATEGORY_GAME => PrizeDistribution::GAME_PRIZE['name'],
                    default => '',
                };
            },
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
