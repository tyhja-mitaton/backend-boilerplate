<?php

namespace app\components\interfaces;

interface ProductConstantsInterface
{
    public const STATUS_WHITE = 'white';
    public const STATUS_BLACK = 'black';

    public const STATUS_MAP = [
        self::STATUS_WHITE => 'Белый',
        self::STATUS_BLACK => 'Черный',
    ];

    public const GROUP_MAP = [
        1 => "REFERENCE",
    ];
}
