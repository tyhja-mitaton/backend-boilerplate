<?php

namespace app\modules\purchase\jobs;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\purchase\models\Purchase;
use Yii;
use yii\base\BaseObject;

class QuestReportJob extends BaseObject implements \yii\queue\JobInterface
{
    private $buttons = [
        Purchase::BUTTON_REGISTRATION,
        Purchase::BUTTON_SELECT_DOG,
        Purchase::BUTTON_NAME,
        Purchase::BUTTON_HISTORY_BEGIN,
        Purchase::BUTTON_START,
        Purchase::BUTTON_STEP_1_1,
        Purchase::BUTTON_STEP_1_2,
        Purchase::BUTTON_STEP_1_3,
        Purchase::BUTTON_STEP_1_4,
        Purchase::BUTTON_STEP_1_FINISH,
        Purchase::BUTTON_STEP_2_1,
        Purchase::BUTTON_STEP_2_2,
        Purchase::BUTTON_STEP_2_FINISH,
        Purchase::BUTTON_STEP_3_1,
        Purchase::BUTTON_STEP_3_2,
        Purchase::BUTTON_STEP_3_3,
        Purchase::BUTTON_STEP_3_4,
        Purchase::BUTTON_STEP_3_5,
        Purchase::BUTTON_STEP_3_FINISH,
        Purchase::BUTTON_FINAL_MORE,
        Purchase::BUTTON_FINAL_BONUS
    ];

    /**
     * @param $queue
     * @return void
     * @throws \yii\db\Exception
     */
    public function execute($queue): void
    {
        $dir = Yii::$app->basePath . '/html/uploads/quest_reports/';
        @mkdir($dir);
        $report = fopen($dir . 'quest_report_' . date('Y-m-d') . '_' . date('H-i-s') . '.csv', 'wb');
        fputs($report, chr(0xEF) . chr(0xBB) . chr(0xBF));

        $this->addMainInfo($report);
        $this->countsButtonsClick($report);
        $this->middleTimeButtonClick($report);
        $this->allClicks($report);

        fclose($report);
    }

    private function addMainInfo($report)
    {
        fputcsv($report, ['ОБЩАЯ ИНФОРМАЦИЯ'], ';');
        $allQuestUsers = Purchase::find()
            ->select('telegram_id')
            ->distinct()
            ->where(['button' => 'Клик Регистрация Пройти квест'])
            ->count();
        $allFinishedUsers = Purchase::find()
            ->select('telegram_id')
            ->distinct()
            ->where(['button' => 'Клик Шаг 3 Продолжить'])
            ->count();
        fputcsv($report, ['Всего участников', $allQuestUsers], ';');
        fputcsv($report, ['Завершивших квест', $allFinishedUsers], ';');
        fputcsv($report, ['Процент завершивших квест', $allFinishedUsers / $allQuestUsers * 100], ';');
        fputcsv($report, [], ';');
    }

    private function countsButtonsClick($report)
    {
        fputcsv($report, ['КОЛИЧЕСТВО КЛИКОВ ПО КНОПКАМ'], ';');
        fputcsv($report, ['Кнопка', 'Количество кликов'], ';');
        foreach ($this->buttons as $button) {
            $count = Purchase::find()
                ->select('telegram_id')
                ->where(['button' => $button])
                ->count();
            fputcsv($report, [$button, $count], ';');
        }
        fputcsv($report, [], ';');
    }

    private function middleTimeButtonClick($report)
    {
        fputcsv($report, ['СРЕДНЕЕ ВРЕМЯ МЕЖДУ КЛИКАМИ'], ';');
        $quests = Purchase::find()->all();
        $quests = ArrayHelper::index($quests, null, ['telegram_id', 'session']);
        $buttons = [];
        foreach ($quests as $telegramId => $questSessions) {
            foreach ($questSessions as $session => $quests) {
                foreach ($quests as $key => $quest) {
                    if (isset($quests[$key + 1])) {
                        $buttons['"' . $quest->button . '" и "' . $quests[$key + 1]->button . '"'][] = strtotime($quests[$key + 1]->created_at) - strtotime($quest->created_at);
                    }
                }
            }
        }
        fputcsv($report, ['Две кнопки', 'Среднее время между кликами (в секундах)'], ';');
        foreach ($buttons as $names => $times) {
            fputcsv($report, [$names, array_sum($times) / count($times)], ';');
        }
        fputcsv($report, [], ';');
    }

    private function allClicks($report)
    {
        fputcsv($report, ['ВСЕ КЛИКИ'], ';');
        $quests = Purchase::find()->all();
        $quests = ArrayHelper::index($quests, null, ['telegram_id', 'session']);
        fputcsv($report, ['Пользователь', 'Номер сессии пользователя', 'Кнопка', 'Время клика', 'Время перед кликом (в секундах)'], ';');
        foreach ($quests as $telegramId => $questSessions) {
            foreach ($questSessions as $session => $quests) {
                foreach ($quests as $key => $quest) {
                    if (isset($quests[$key - 1])) {
                        fputcsv($report, [md5($telegramId), $session, $quest->button, $quest->created_at, strtotime($quest->created_at) - strtotime($quests[$key- 1]->created_at)], ';');
                    } else {
                        fputcsv($report, [md5($telegramId), $session, $quest->button, $quest->created_at, ''], ';');
                    }
                }
            }
            fputcsv($report, [], ';');
        }
        fputcsv($report, [], ';');
    }
}
