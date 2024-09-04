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
        self::CODE_DIGITAL_PRIZE_1 => 'Диджитал-подарок №1',
        self::CODE_DIGITAL_PRIZE_2 => 'Диджитал-подарок №2',
        self::CODE_DIGITAL_PRIZE_3 => 'Диджитал-подарок №3',
    ];

    public const CODE_CERTIFICATE_MAGNIT_1000 = 'certificate_magnit_1000';
    public const CODE_CERTIFICATE_MAGNIT_2000 = 'certificate_magnit_2000';
    public const CODE_CERTIFICATE_MVIDEO_3500 = 'certificate_mvideo_3500';
    public const CODE_CERTIFICATE_MVIDEO_15000 = 'certificate_mvideo_15000';
    public const CODE_CERTIFICATE_MVIDEO_250000 = 'certificate_mvideo_250000';
    public const CODE_SPECIAL_PRIZE = 'special_prize_8000';

    public const CODE_PRIZES_MAP = [
        self::CODE_CERTIFICATE_MAGNIT_1000 => ['name' => 'Сертификат Магнит', 'amount' => 1000],
        self::CODE_CERTIFICATE_MAGNIT_2000 => ['name' => 'Сертификат Магнит, 2 штуки по 1000р', 'amount' => 2000],
        self::CODE_CERTIFICATE_MVIDEO_3500 => ['name' => 'Сертификат М.Видео на покупку Портативной колонки', 'amount' => 3500],
        self::CODE_CERTIFICATE_MVIDEO_15000 => ['name' => 'Сертификат М.Видео на покупку Пати-колокни', 'amount' => 15000],
        self::CODE_CERTIFICATE_MVIDEO_250000 => ['name' => 'Сертификат М.Видео на покупку Домашнего кинотеатра', 'amount' => 250000],
        self::CODE_SPECIAL_PRIZE => ['name' => 'party-set Delicados Nachos (начос, соусы и тортильи), праздничные украшения и подписка на Яндекс.Плюс', 'amount' => 8000],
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
        1 => ['start' => '2024-09-19', 'end' => '2024-09-25', 'date' => '2024-10-04', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        2 => ['start' => '2024-09-26', 'end' => '2024-10-02', 'date' => '2024-10-11', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        3 => ['start' => '2024-10-03', 'end' => '2024-10-09', 'date' => '2024-10-18', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        4 => ['start' => '2024-10-10', 'end' => '2024-10-16', 'date' => '2024-10-25', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_CERTIFICATE_MVIDEO_250000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        5 => ['start' => '2024-10-17', 'end' => '2024-10-23', 'date' => '2024-11-01', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        6 => ['start' => '2024-10-24', 'end' => '2024-10-30', 'date' => '2024-11-08', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        7 => ['start' => '2024-10-31', 'end' => '2024-11-06', 'date' => '2024-11-15', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
        8 => ['start' => '2024-11-07', 'end' => '2024-11-14', 'date' => '2024-11-22', 'prizes' => [
            self::CODE_CERTIFICATE_MAGNIT_1000 => 3,
            self::CODE_CERTIFICATE_MAGNIT_2000 => 3,
            self::CODE_CERTIFICATE_MVIDEO_3500 => 3,
            self::CODE_CERTIFICATE_MVIDEO_15000 => 1,
            self::CODE_CERTIFICATE_MVIDEO_250000 => 1,
            self::CODE_SPECIAL_PRIZE => 1,
        ]],
    ];

    public const CODE_MAIN_PRIZE = 'main_prize_500000';
    public const MAIN_PRIZE = ['name' => 'Главный приз', 'sum' => 500000];
    public const MAIN_STAGE = ['start' => '2024-09-19', 'end' => '2024-11-14', 'date' => '2024-11-29'];

    public const CODE_GAME_PRIZE = 'game_prize_3600';
    public const GAME_PRIZE = ['name' => 'Годовой запас Delicados', 'sum' => 3600];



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
        ksort($profileNonexistentCodes);
        if (count($profileNonexistentCodes) === 0) {
            return null;
        }

        $model = new self();
        $model->profile_id = $profile_id;
        $model->receipt_id = $receipt_id;
        $model->category = self::CATEGORY_GUARANTEED;
        $model->type = self::TYPE_DIGITAL;
        $model->code = $profileNonexistentCodes[0];
        $model->data = self::CODE_DIGITAL_MAP[$profileNonexistentCodes[0]];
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
        $currentStage = null;
        foreach (self::STAGES as $stage) {
            if ($stage['date'] === date('Y-m-d')) {
                $currentStage = $stage;
                break;
            }
        }
        if (Prize::find()->where(['stage' => $currentStage['date']])->count() > 0) {
            return null;
        }
        if (!empty($currentStage)) {
            $receipts = self::getReceiptsForRaffle($currentStage);
            $winners = [];
            foreach ($currentStage['prizes'] as $prize => $count) {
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
                    $winners[] = [$receipt->profile_id, $receipt->id, $category, $type, $prize, $data, $currentStage['date'],MyHelper::now()];
                    unset($receipts[$receiptRandomNumber]);
                    ksort($receipts);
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

        $receipts = self::getReceiptsForRaffle(self::MAIN_STAGE, true);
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
     * @return array|Receipt[]
     */
    private static function getReceiptsForRaffle(array $stage, bool $withoutOldPrizes = false)
    {
        $oldPrizes = Prize::find()->all();
        $query = Receipt::find()
            ->where(['between', 'created_at', $stage['start'], $stage['end']]);
        if (!$withoutOldPrizes) {
            $oldWinnersPersons = ArrayHelper::getColumn($oldPrizes, 'profile_id');
            $query->andWhere(['not in', 'profile_id', $oldWinnersPersons]);
        }
        return $query->all();
    }
}
