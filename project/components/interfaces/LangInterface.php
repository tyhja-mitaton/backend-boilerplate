<?php

namespace app\components\interfaces;

interface LangInterface
{
    public const LANG_RU = 'ru';
    public const LANG_EN = 'en';
    public const LANG_KZ = 'kz';
    public const LANG_AM = 'am';
    public const LANG_AZ = 'az';
    public const LANG_GE = 'ge';
    public const LANG_UZ = 'uz';
    public const LANG_TJ = 'tj';

    public const LANG_MAP = [
        self::LANG_RU => 'Русский',
        self::LANG_EN => 'Английский',
        self::LANG_KZ => 'Казахский',
        self::LANG_AM => 'Армянский',
        self::LANG_AZ => 'Азербайджанский',
        self::LANG_GE => 'Грузинский',
        self::LANG_UZ => 'Узбекский',
        self::LANG_TJ => 'Таджикский',
    ];

}
