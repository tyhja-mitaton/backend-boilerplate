<?php

use app\components\Migration;

/**
 * Table for param_history
 */
class m240508_131212_add_main_params extends Migration
{
    public function up()
    {
        $rows = [
            [
                'name' => 'Название проекта',
                'description' => 'Название проекта',
                'param' => 'projectName',
                'value' => 'Проект007',
                'group' => 'Основные',
            ],
            [
                'name' => 'Дата начало промо',
                'description' => 'Указать в формате YYYY-MM-DD HH:II:SS',
                'param' => 'promoStartDateTime',
                'value' => date('Y-m-d 00:00:00', strtotime('-2 days')),
                'group' => 'Основные',
            ],
            [
                'name' => 'Дата окончания промо',
                'description' => 'Указать в формате YYYY-MM-DD HH:II:SS',
                'param' => 'promoFinishDateTime',
                'value' => date('Y-m-d 00:00:00', strtotime('+3 months')),
                'group' => 'Основные',
            ],
            [
                'name' => 'Адрес фронтенд приложения',
                'description' => 'Все редиректы будут выполняться на этот адрес',
                'param' => 'frontendUrl',
                'value' => 'https://site.ru',
                'group' => 'Основные',
            ],
            [
                'name' => 'Токен для парса визитов участников яндекс метрики',
                'description' => 'Страница для получения нового токена: https://oauth.yandex.ru/authorize?response_type=token&client_id=0890eba83d1d49ac9dee21034b3ff4f3',
                'param' => 'yaToken',
                'value' => '',
                'group' => 'Основные',
            ],
            [
                'name' => 'ID счетчика Яндекс метрики',
                'description' => 'ID счетчика Яндекс метрики',
                'param' => 'yaCounterId',
                'value' => '',
                'group' => 'Основные',
            ],
            [
                'name' => 'API ключ телеграм бота',
                'description' => 'API ключ телеграм бота',
                'param' => 'telegramApiKey',
                'value' => '',
                'group' => 'Основные',
            ],
        ];
        foreach ($rows as $row) {
            $param = \app\modules\params\models\Param::findOne(['param' => $row['param']]);
            if (!$param) {
                $this->insert('param', $row + [
                        'created_at' => \app\components\helpers\MyHelper::now(),
                        'updated_at' => \app\components\helpers\MyHelper::now(),
                    ]);
            }
        }
    }

    public function down()
    {

    }
}
