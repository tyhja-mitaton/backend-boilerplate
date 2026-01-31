<?php

namespace app\modules\prizes\models;

class PrizeSpec extends Prize
{
    const TYPE_COUPON = 1;
    const TYPE_DISH = 2;
    const TYPE_MAIN_300000 = 3;

    public const CATEGORY_MAP = [
        self::CATEGORY_GUARANTEED => 'Гарантированный',
        self::CATEGORY_WEEK => 'Еженедельный',
        self::CATEGORY_MAIN => 'Главный',
    ];

    public const CATEGORY_MAP_TELEGRAM_BOT = [
        self::CATEGORY_GUARANTEED => 'Гарантированный',
        self::CATEGORY_WEEK => 'Еженедельного',
        self::CATEGORY_MAIN => 'Главного',
    ];

    public const CATEGORY_TYPES = [
        self::CATEGORY_GUARANTEED,
        self::CATEGORY_MAIN,
        self::CATEGORY_WEEK,
    ];

    public const TYPE_MAP = [
        self::TYPE_COUPON => 'Гид с изысканными рецептами и купон на 50 руб.',
        self::TYPE_DISH => 'Миска для вступивших в ЗООКЛУБ',
        self::TYPE_MAIN_300000 => 'Главный приз - 300000 руб.',
    ];

    public const TYPE_MAP_TELEGRAM_BOT = [
        self::TYPE_COUPON => 'Гид с изысканными рецептами и купон на 50 руб.',
        self::TYPE_DISH => 'Миска для вступивших в ЗООКЛУБ',
        self::TYPE_MAIN_300000 => 'Главный приз - 300000 руб.',
    ];

    const IMAGES = [
        self::TYPE_COUPON => '/images/coupon.jpg',
        self::TYPE_DISH => '/images/dish.png',
        self::TYPE_MAIN_300000 => '/images/main.png',
    ];
}