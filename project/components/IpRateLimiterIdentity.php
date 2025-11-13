<?php

namespace app\components;

use yii\filters\RateLimitInterface;
use Yii;

class IpRateLimiterIdentity implements RateLimitInterface
{
    private string $ip;

    public function __construct(string $ip)
    {
        $this->ip = $ip ?: 'unknown';
    }

    public function getRateLimit($request, $action)
    {
        // 45 запросов за 60 секунд
        return [45, 60];
    }

    public function loadAllowance($request, $action)
    {
        $cacheKey = 'ratelimit:like:ip:' . $this->ip;
        $data = Yii::$app->cache->get($cacheKey);

        if (!$data) {
            return [45, time()];
        }
        return $data;
    }

    public function saveAllowance($request, $action, $allowance, $timestamp)
    {
        $cacheKey = 'ratelimit:like:ip:' . $this->ip;
        Yii::$app->cache->set($cacheKey, [$allowance, $timestamp], 60);
    }
}
