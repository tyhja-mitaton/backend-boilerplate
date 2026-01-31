<?php
return [
    'stages' => [
        1 => [
            'date' => '2025-11-15',
            'buy' => ['start' => '2025-10-01 10:00:00', 'end' => '2025-10-31 23:59:59'],
            'registration' => ['start' => '2025-10-01 10:00:00', 'end' => '2025-10-31 23:59:59'],
            'prizes' => [
                'prize_auchan_photo' => [
                    'type' => 2,
                    'name' => 'Фотосессия для вас с питомцем',
                    'count' => 10,
                    'category' => 'guaranteed',
                    'photo' => 2,
                ],
                'prize_auchan_100k' => [
                    'type' => 3,
                    'name' => '100 000р на самые яркие эмоции вместе',
                    'count' => 1,
                    'category' => 'main',
                    'photo' => 3,
                ],
            ],
        ],
        // ...
    ],
    'distribution_strategy' => \app\modules\prizes\models\CurrentActionPrizeStrategy::class,
];