<?php

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'date-format-view' => 'd.m.Y',
    'date-format-system' => 'Y-m-d',
    'date-time-format-view' => 'd.m.Y H:i:s',
    'date-time-format-system' => 'Y-m-d H:i:s',
    'bsVersion' => '4.0',
    'imageQuality' => '95',
    'jwtKey' => 'bcw8yr3982bdwie@ew3849rhew@!$@#fnskdjfns',
    'uniSender' => [
        'apiKeys' => [
            'project' => '6x55qk5idazd7ex3rekosqjwxmbf5przetsprfje',
            //AuthCode
            'authCode' => '6fafz8ypmzumhwk1ayk83a4xuesjj1tc8qsqsbta',
        ],
        'templates' => [
            'authCode' => [
                'id' => 'dc5390d8-1719-11ee-8ec5-d6bd2753c9c8',
                'title' => 'Код авторизации',
            ],
            'registerEmailConfirm' => [
                'id' => '1f0a2b04-4f49-11ef-b71c-1a7eba8a83cc',
                'title' => 'Подтверждения Email',
            ],
            'resendPasswordEmail' => [
                'id' => 'c16bf76a-4f49-11ef-b5e8-1a7eba8a83cc',
                'title' => 'Забыли пароль',
            ],
            'receiptApproved' => [
                'id' => '33f06216-4f4b-11ef-81cf-1a7eba8a83cc',
                'title' => 'Чек принят',
            ],
            'receiptRejected' => [
                'id' => 'b80f0954-4f4a-11ef-8fa2-1a7eba8a83cc',
                'title' => 'Чек не принят',
            ],
            'feedbackAnswer' => [
                'id' => '656df020-4f4a-11ef-ac15-1a7eba8a83cc',
                'title' => 'Ответ на ОС',
            ],
            'prizeWeek2' => [
                'id' => 'cfd5c806-4f4b-11ef-989b-5a76f6cdca02',
                'title' => 'Приз Подарочная карта',
            ],
            'prizeWeek3' => [
                'id' => 'b37e0c36-4f4b-11ef-9d81-1a7eba8a83cc',
                'title' => 'Приз сертификат Giftery',
            ],
        ]
    ],
    'receiptFakeIdStart' => '120000',
    'telegram' => [
        'logBotToken' => getenv('TELEGRAM_LOG_BOT_TOKEN'),
    ]
];
