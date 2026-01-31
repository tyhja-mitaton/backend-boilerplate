<?php

namespace app\modules\prizes\models;

interface PrizeDistributionStrategyInterface
{
    /**
     * @param array $config Конфиг акции (призы, периоды, лимиты)
     * @return Prize[]|null
     */
    public function distributePrizes(): ?array;
}