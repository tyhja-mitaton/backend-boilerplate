<?php

namespace app\modules\prizes\models;

class PrizeDistributionFactory
{
    public static function create(string $campaignConfigPath): PrizeDistributionStrategyInterface
    {
        $config = require $campaignConfigPath;//'campaignConfig.php';
        $strategyClass = $config['distribution_strategy'];
        return new $strategyClass($config);
    }
}