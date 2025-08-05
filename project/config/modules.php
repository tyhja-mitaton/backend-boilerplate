<?php

return [
    'users' => [
        'class' => app\modules\users\Module::class,
    ],
    'profiles' => [
        'class' => app\modules\profiles\Module::class,
    ],
    'receipts' => [
        'class' => app\modules\receipts\Module::class,
    ],
    'prizes' => [
        'class' => app\modules\prizes\Module::class,
        'console' => true
    ],
    'feedbacks' => [
        'class' => app\modules\feedbacks\Module::class,
        'console' => true
    ],
    'congratulations' => [
        'class' => app\modules\congratulations\Module::class,
        'console' => true
    ],
    'bots' => [
        'class' => app\modules\bots\Module::class,
        'console' => true
    ],
    'raffles' => [
        'class' => app\modules\raffles\Module::class,
        'console' => true
    ],
    'reports' => [
        'class' => app\modules\reports\Module::class,
        'console' => true
    ],
    'mails' => [
        'class' => app\modules\mails\Module::class,
    ],
    'docs' => [
        'class' => app\modules\docs\Module::class,
    ],
    'logs' => [
        'class' => app\modules\logs\Module::class,
    ],
    'params' => [
        'class' => app\modules\params\Module::class,
    ],
    'files' => [
        'class' => app\modules\files\Module::class,
    ],
    'game' => [
        'class' => app\modules\game\Module::class,
    ],
    'purchase' => [
        'class' => app\modules\purchase\Module::class,
    ],
];
