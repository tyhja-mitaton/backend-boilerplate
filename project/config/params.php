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
            'project' => '6cb4gqmk8y6ey551gig9yeg9sda7zkwp9pyqufue',
            //AuthCode
            'authCode' => '6fafz8ypmzumhwk1ayk83a4xuesjj1tc8qsqsbta',
        ],
        'templates' => [
            'authCode' => [
                'id' => 'dc5390d8-1719-11ee-8ec5-d6bd2753c9c8',
                'title' => 'Код авторизации',
            ],
            'registerEmailConfirm' => [
                'id' => '824b4a6e-7eff-11ef-b5a0-f6ee9cb0c610',
                'title' => 'Подтверждения Email',
            ],
            'resendPasswordEmail' => [
                'id' => 'f765867a-7eff-11ef-8bee-f6ee9cb0c610',
                'title' => 'Забыли пароль',
            ],
            'receiptApproved' => [
                'id' => '33f06216-4f4b-11ef-81cf-1a7eba8a83cc',
                'title' => 'Чек принят',
            ],
            'receiptRejected' => [
                'id' => 'af117694-7f00-11ef-b95f-ba0b3544cf73',
                'title' => 'Чек не принят',
            ],
            'feedbackAnswer' => [
                'id' => '83938ce6-7f00-11ef-960b-f6ee9cb0c610',
                'title' => 'Ответ на ОС',
            ],
            'digital_prize_1' => [
                'id' => '876fc528-7f23-11ef-9a42-ba0b3544cf73',
            ],
            'digital_prize_2' => [
                'id' => 'cb1d2058-7f24-11ef-8460-ba0b3544cf73',
            ],
            'digital_prize_3' => [
                'id' => 'ff44ab6c-7f24-11ef-b05a-ba0b3544cf73',
            ],
        ],
        'webhook' => 'https://go2.unisender.ru/ru/transactional/api/v1/webhook/set.json',
    ],
    'receiptFakeIdStart' => '120000',
    'telegram' => [
        'logBotToken' => env('TELEGRAM_LOG_BOT_TOKEN'),
        'chatId' => env('TELEGRAM_LOG_CHAT_ID'),
        'stickerReceiptApproved' => env('STICKER_RECEIPT_APPROVED'),
        'stickerReceiptRejected' => env('STICKER_RECEIPT_REJECTED'),
        'stickerPetcoinsCount' => env('STICKER_PETCOINS_COUNT'),
        'stickerPrize' => env('STICKER_PRIZE'),
    ],
    'graylog' => [
        'host' => env('GRAYLOG_HOST'),
        'port' => env('GRAYLOG_PORT')
    ]
];
