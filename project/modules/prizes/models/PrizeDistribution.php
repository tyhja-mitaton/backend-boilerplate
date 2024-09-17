<?php

namespace app\modules\prizes\models;


use app\components\helpers\MyHelper;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\game\models\Game;
use app\modules\receipts\models\Receipt;
use yii\db\Query;

/**
 * PrizeDistribution
 */
class PrizeDistribution extends Prize
{
    public const MAX_DIGITAL_PRIZES = 13203;
    public const MAX_DIGITAL_PRIZES_FOR_PROFILE = 3;

    public const CODE_DIGITAL_PRIZE_1 = 'digital_prize_1';
    public const CODE_DIGITAL_PRIZE_2 = 'digital_prize_2';
    public const CODE_DIGITAL_PRIZE_3 = 'digital_prize_3';

    public const CODE_DIGITAL_MAP = [
        self::CODE_DIGITAL_PRIZE_1 => ['name' => 'Диджитал-подарок №1', 'amount' => 0],
        self::CODE_DIGITAL_PRIZE_2 => ['name' => 'Диджитал-подарок №2', 'amount' => 0],
        self::CODE_DIGITAL_PRIZE_3 => ['name' => 'Диджитал-подарок №3', 'amount' => 0],
    ];

    public const DIGITAL_PRIZE_LINKS = [
        self::CODE_DIGITAL_PRIZE_1 => '',
        self::CODE_DIGITAL_PRIZE_2 => '',
        self::CODE_DIGITAL_PRIZE_3 => '',
    ];

    public const CODE_CERTIFICATE_MAGNIT_1000 = 'certificate_magnit_1000';
    public const CODE_CERTIFICATE_MAGNIT_2000 = 'certificate_magnit_2000';
    public const CODE_CERTIFICATE_MVIDEO_3500 = 'certificate_mvideo_3500';
    public const CODE_CERTIFICATE_MVIDEO_15000 = 'certificate_mvideo_15000';
    public const CODE_CERTIFICATE_MVIDEO_250000 = 'certificate_mvideo_250000';
    public const CODE_SPECIAL_PRIZE = 'special_prize_4000';

    public const CODE_PRIZES_MAP = [
        self::CODE_CERTIFICATE_MAGNIT_1000 => ['name' => 'Сертификат «Магнит» номиналом 1000р.', 'amount' => 1000],
        self::CODE_CERTIFICATE_MAGNIT_2000 => ['name' => 'Сертификаты «Магнит» общим номиналом 2000р.', 'amount' => 2000],
        self::CODE_CERTIFICATE_MVIDEO_3500 => ['name' => 'Сертификат «М.Видео» на покупку Портативной колонки номиналом 3500р.', 'amount' => 3500],
        self::CODE_CERTIFICATE_MVIDEO_15000 => ['name' => 'Сертификат «М.Видео» на покупку Пати-колонки номиналом 15000р.', 'amount' => 15000],
        self::CODE_CERTIFICATE_MVIDEO_250000 => ['name' => 'Сертификат «М.Видео» на покупку Домашнего кинотеатра номиналом 250000р.', 'amount' => 250000],
        self::CODE_SPECIAL_PRIZE => ['name' => 'Бокс для вечеринки «Delicados».', 'amount' => 4000],
    ];

    public const TYPE_PRIZES_MAP = [
        self::CODE_CERTIFICATE_MAGNIT_1000 => self::TYPE_CERT_MAGNIT_1000,
        self::CODE_CERTIFICATE_MAGNIT_2000 => self::TYPE_CERT_MAGNIT_2000,
        self::CODE_CERTIFICATE_MVIDEO_3500 => self::TYPE_CERT_MVIDEO_3500,
        self::CODE_CERTIFICATE_MVIDEO_15000 => self::TYPE_CERT_MVIDEO_15000,
        self::CODE_CERTIFICATE_MVIDEO_250000 => self::TYPE_CERT_MVIDEO_250000,
        self::CODE_SPECIAL_PRIZE => self::TYPE_SPECIAL_PRIZE,
    ];

    public const STAGES = [
        1 => ['start' => '2024-10-01', 'end' => '2024-10-06', 'date' => '2024-10-14', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        2 => ['start' => '2024-10-07', 'end' => '2024-10-13', 'date' => '2024-10-21', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        3 => ['start' => '2024-10-14', 'end' => '2024-10-20', 'date' => '2024-10-28', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        4 => ['start' => '2024-10-21', 'end' => '2024-10-27', 'date' => '2024-11-04', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        5 => ['start' => '2024-10-28', 'end' => '2024-11-03', 'date' => '2024-11-11', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        6 => ['start' => '2024-11-04', 'end' => '2024-11-10', 'date' => '2024-11-18', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        7 => ['start' => '2024-11-11', 'end' => '2024-11-17', 'date' => '2024-11-25', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        8 => ['start' => '2024-11-18', 'end' => '2024-11-24', 'date' => '2024-12-02', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        9 => ['start' => '2024-10-01', 'end' => '2024-10-27', 'date' => '2024-11-04', 'prizes' => [
            self::CODE_CERTIFICATE_MVIDEO_250000 => 1,
        ]],
        10 => ['start' => '2024-10-28', 'end' => '2024-11-24', 'date' => '2024-12-02', 'prizes' => [
            self::CODE_CERTIFICATE_MVIDEO_250000 => 1,
        ]],
    ];

    public const CODE_MAIN_PRIZE = 'main_prize_500000';
    public const MAIN_PRIZE = ['name' => 'Главный приз.', 'amount' => 500000];
    public const MAIN_STAGE = ['start' => '2024-10-01', 'end' => '2024-11-24', 'date' => '2024-12-05'];

    public const CODE_GAME_PRIZE = 'game_prize_20000';
    public const GAME_PRIZE = ['name' => 'Годовой запас «Delicados».', 'amount' => 20971.25];



    /**
     * @param int $profile_id
     * @param int $receipt_id
     * @return Prize|null
     * @throws \yii\db\Exception
     */
    public static function addDigitalPrizeForProfile(int $profile_id, int $receipt_id): ?Prize
    {
        $countPrizes = self::find()
            ->where(['type' => self::TYPE_DIGITAL])
            ->count();
        if ($countPrizes >= self::MAX_DIGITAL_PRIZES) {
            return null;
        }

        $countReceiptPrizes = self::find()
            ->where(['receipt_id' => $receipt_id, 'type' => self::TYPE_DIGITAL])
            ->count();
        if ($countReceiptPrizes > 0) {
            return null;
        }

        $profilePrizes = self::find()
            ->where(['profile_id' => $profile_id, 'type' => self::TYPE_DIGITAL])
            ->all();
        if (count($profilePrizes) >= self::MAX_DIGITAL_PRIZES_FOR_PROFILE) {
            return null;
        }

        $profilePrizeCodes = [];
        foreach ($profilePrizes as $prize) {
            $profilePrizeCodes[] = $prize->code;
        }
        $profileNonexistentCodes = array_diff(array_keys(self::CODE_DIGITAL_MAP), $profilePrizeCodes);
        $profileNonexistentCodes = array_values($profileNonexistentCodes);
        if (count($profileNonexistentCodes) === 0) {
            return null;
        }

        $model = new self();
        $model->profile_id = $profile_id;
        $model->receipt_id = $receipt_id;
        $model->category = self::CATEGORY_GUARANTEED;
        $model->type = self::TYPE_DIGITAL;
        $model->code = $profileNonexistentCodes[0];
        $model->data = json_encode(self::CODE_DIGITAL_MAP[$profileNonexistentCodes[0]]);
        $model->stage = '2024-10-01';
        $model->created_at = MyHelper::now();
        $model->save();

        return $model;
    }

    /**
     * @return array|null
     * @throws \yii\db\Exception
     */
    public static function periodicalDistribution(): ?array
    {
        $currentStages = [];
        foreach (self::STAGES as $stage) {
            if ($stage['date'] === date('Y-m-d')) {
                $currentStages[] = $stage;
                break;
            }
        }
        if (empty($currentStages)) {
            return null;
        }
        if (Prize::find()->where(['stage' => $currentStages[0]['date']])->count() > 0) {
            return null;
        }
        foreach ($currentStages as $currentStage) {
            if (!empty($currentStage)) {
                $receiptsQuery = self::getReceiptsForRaffleQuery($currentStage);
                $winners = [];
                foreach ($currentStage['prizes'] as $prize => $count) {
                    if ($prize === self::CODE_SPECIAL_PRIZE) {
                        $receipts = $receiptsQuery->all(); //TODO Добавить условие по товарам в чеке для выдачи спецприза
                    } else {
                        $receipts = $receiptsQuery->all();
                    }
                    $category = match ($prize) {
                        self::CODE_CERTIFICATE_MAGNIT_1000,
                        self::CODE_CERTIFICATE_MAGNIT_2000,
                        self::CODE_CERTIFICATE_MVIDEO_3500,
                        self::CODE_CERTIFICATE_MVIDEO_15000 => self::CATEGORY_WEEK,
                        self::CODE_CERTIFICATE_MVIDEO_250000 => self::CATEGORY_MONTH,
                        self::CODE_SPECIAL_PRIZE => self::CATEGORY_SPEC,
                    };
                    while ($count > 0) {
                        if (empty($receipts)) {
                            break;
                        }
                        $receiptRandomNumber = rand(0, count($receipts) - 1);
                        $receipt = $receipts[$receiptRandomNumber];
                        $exist = self::find()->where(['receipt_id' => $receipt->id])->exists() || self::find()->where(['profile_id' => $receipt->profile_id])->exists();
                        if ($exist) {
                            continue;
                        }

                        $type = self::TYPE_PRIZES_MAP[$prize];
                        $data = json_encode(self::CODE_PRIZES_MAP[$prize]);
                        $winners[] = [$receipt->profile_id, $receipt->id, $category, $type, $prize, $data, $currentStage['date'], MyHelper::now()];
                        unset($receipts[$receiptRandomNumber]);
                        $receipts = array_values($receipts);
                        $count--;
                    }

                }

                if (!empty($winners)) {
                    \Yii::$app->db
                        ->createCommand()
                        ->batchInsert(
                            Prize::tableName(),
                            ['profile_id', 'receipt_id', 'category', 'type', 'code', 'data', 'stage', 'created_at'],
                            $winners
                        )->execute();
                }
                return $winners;
            }
        }
        return null;
    }

    /**
     * @param $count
     * @return PrizeDistribution|null
     * @throws \yii\db\Exception
     */
    public static function mainPrizeRaffle($count = 10): ?PrizeDistribution
    {
        if ($count <= 0) {
            return null;
        }
        if (self::MAIN_STAGE['date'] != date('Y-m-d')) {
            return null;
        }
        if (Prize::find()->where(['code' => self::CODE_MAIN_PRIZE])->count() > 0) {
            return null;
        }

        $receipts = self::getReceiptsForRaffleQuery(self::MAIN_STAGE, true)->all();
        $receiptRandomNumber = rand(0, count($receipts) - 1);
        $receipt = $receipts[$receiptRandomNumber];
        $exist = self::find()->where(['receipt_id' => $receipt->id])->exists() || self::find()->where(['profile_id' => $receipt->profile_id])->exists();
        if ($exist) {
            self::mainPrizeRaffle($count - 1);
        }

        $model = new self();
        $model->profile_id = $receipt->profile_id;
        $model->receipt_id = $receipt->id;
        $model->category = self::CATEGORY_MAIN;
        $model->type = self::TYPE_MAIN_PRIZE;
        $model->code = self::CODE_MAIN_PRIZE;
        $model->data = json_encode(self::MAIN_PRIZE);
        $model->created_at = MyHelper::now();
        $model->save();

        return $model;
    }

    public static function gamePrizeRaffle()
    {
        if (self::MAIN_STAGE['date'] != date('Y-m-d')) {
            return null;
        }

        if (Prize::find()->where(['code' => self::CODE_GAME_PRIZE])->count() > 0) {
            return null;
        }

        $correctPlayers = Game::find()
            ->select(['profile_id', 'count(question_number) count_questions', 'sum(is_correct_answer) correct_answers'])
            ->where(['count_questions' =>  30, 'correct_answers' => 30])
            ->groupBy(['profile_id'])
            ->all();
        $correctPlayers = ArrayHelper::getColumn($correctPlayers, 'profile_id');
        $playerRandom = rand(0, count($correctPlayers) - 1);
        $profileId = $correctPlayers[$playerRandom];

        $model = new self();
        $model->profile_id = $profileId;
        $model->category = self::CATEGORY_GAME;
        $model->type = self::TYPE_GAME_PRIZE;
        $model->code = self::CODE_GAME_PRIZE;
        $model->data = json_encode(self::GAME_PRIZE);
        $model->created_at = MyHelper::now();
        $model->save();

        return $model;
    }

    /**
     * @param array $stage
     * @param bool $withoutOldPrizes Без учёта полученных призов
     * @return \yii\db\ActiveQuery
     */
    private static function getReceiptsForRaffleQuery(array $stage, bool $withoutOldPrizes = false)
    {
        $query = Receipt::find()
            ->where(['between', 'created_at', $stage['start'], $stage['end']]);
        if (!$withoutOldPrizes) {
            $oldPrizes = Prize::find()->where(['!=', 'code', self::CODE_SPECIAL_PRIZE])->all();
            $oldWinnersPersons = ArrayHelper::getColumn($oldPrizes, 'profile_id');
            $query->andWhere(['not in', 'profile_id', $oldWinnersPersons]);
        }
        return $query;
    }
}
