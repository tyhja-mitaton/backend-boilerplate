<?php

namespace app\components\interfaces;

interface ReceiptRegionInterface
{

    public const REGION_TYPE_NONE = 'none';
    public const REGION_TYPE_FIND = 'find';

    public const REGION_TYPE_MAP = [
        self::REGION_TYPE_NONE => 'Не определен',
        self::REGION_TYPE_FIND => 'Опрелен',
    ];

    public const REGION_30 = 30;
    public const REGION_34 = 34;
    public const REGION_134 = 134;
    public const REGION_8 = 8;
    public const REGION_108 = 108;
    public const REGION_61 = 61;
    public const REGION_161 = 161;
    public const REGION_58 = 58;
    public const REGION_63 = 63;
    public const REGION_163 = 163;
    public const REGION_763 = 763;
    public const REGION_64 = 64;
    public const REGION_164 = 164;
    public const REGION_73 = 73;
    public const REGION_173 = 173;
    public const REGION_7 = 7;
    public const REGION_107 = 107;
    public const REGION_9 = 9;
    public const REGION_109 = 109;
    public const REGION_23 = 23;
    public const REGION_93 = 93;
    public const REGION_123 = 123;
    public const REGION_15 = 15;
    public const REGION_115 = 115;
    public const REGION_1 = 1;
    public const REGION_101 = 101;
    public const REGION_26 = 26;
    public const REGION_126 = 126;
    public const REGION_31 = 31;
    public const REGION_36 = 36;
    public const REGION_136 = 136;
    public const REGION_46 = 46;
    public const REGION_146 = 146;
    public const REGION_48 = 48;
    public const REGION_57 = 57;
    public const REGION_157 = 157;
    public const REGION_68 = 68;

    public const REGION_NAMES = [
        'Астраханская область' => [30],
        'Волгоградская область' => [34, 134],
        'Республика Калмыкия' => [8, 108],
        'Ростовская область' => [61, 161],
        'Пензенская область' => [58],
        'Самарская область' => [63, 163, 763],
        'Саратовская область' => [64, 164],
        'Ульяновская область' => [73, 173],
        'Кабардино-Балкарская Республика' => [7, 107],
        'Карачаево-Черкесская Республика' => [9, 109],
        'Краснодарский край' => [23, 93, 123],
        'Республика Северная Осетия' => [15, 115],
        'Республика Адыгея' => [1, 101],
        'Ставропольский край' => [26, 126],
        'Белгородская область' => [31],
        'Воронежская область' => [36, 136],
        'Курская область' => [46, 146],
        'Липецкая область' => [48],
        'Орловская область' => [57, 157],
        'Тамбовская область' => [68],
    ];

    public const REGION_MAP = [
        self::REGION_30 => 'Астраханская область',
        self::REGION_34 => 'Волгоградская область',
        self::REGION_134 => 'Волгоградская область',
        self::REGION_8 => 'Республика Калмыкия',
        self::REGION_108 => 'Республика Калмыкия',
        self::REGION_61 => 'Ростовская область',
        self::REGION_161 => 'Ростовская область',
        self::REGION_58 => 'Пензенская область',
        self::REGION_63 => 'Самарская область',
        self::REGION_163 => 'Самарская область',
        self::REGION_763 => 'Самарская область',
        self::REGION_64 => 'Саратовская область',
        self::REGION_164 => 'Саратовская область',
        self::REGION_73 => 'Ульяновская область',
        self::REGION_173 => 'Ульяновская область',
        self::REGION_7 => 'Кабардино-Балкарская Республика',
        self::REGION_107 => 'Кабардино-Балкарская Республика',
        self::REGION_9 => 'Карачаево-Черкесская Республика',
        self::REGION_109 => 'Карачаево-Черкесская Республика',
        self::REGION_23 => 'Краснодарский край',
        self::REGION_93 => 'Краснодарский край',
        self::REGION_123 => 'Краснодарский край',
        self::REGION_15 => 'Республика Северная Осетия',
        self::REGION_115 => 'Республика Северная Осетия',
        self::REGION_1 => 'Республика Адыгея',
        self::REGION_101 => 'Республика Адыгея',
        self::REGION_26 => 'Ставропольский край',
        self::REGION_126 => 'Ставропольский край',
        self::REGION_31 => 'Белгородская область',
        self::REGION_36 => 'Воронежская область',
        self::REGION_136 => 'Воронежская область',
        self::REGION_46 => 'Курская область',
        self::REGION_146 => 'Курская область',
        self::REGION_48 => 'Липецкая область',
        self::REGION_57 => 'Орловская область',
        self::REGION_157 => 'Орловская область',
        self::REGION_68 => 'Тамбовская область',
    ];

}

