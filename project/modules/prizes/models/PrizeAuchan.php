<?php

namespace app\modules\prizes\models;

use app\modules\prizes\models\Prize;

class PrizeAuchan extends Prize
{
    const PRIZE_PHOTO = 1;
    const PRIZE_MOVIE = 2;
    const PRIZE_100K = 3;

    public const TYPE_MAP = [
        self::PRIZE_PHOTO => 'Фотосессия для вас с питомцем',
        self::PRIZE_MOVIE => 'Мини-фильм о вашем питомце',
        self::PRIZE_100K => '100 000р на самые яркие эмоции вместе',
    ];

    public const TYPE_MAP_TELEGRAM_BOT = [
        self::PRIZE_PHOTO => 'Фотосессия для вас с питомцем',
        self::PRIZE_MOVIE => 'Мини-фильм о вашем питомце',
        self::PRIZE_100K => '100 000р на самые яркие эмоции вместе',
    ];

}