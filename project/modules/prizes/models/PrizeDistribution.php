<?php

namespace app\modules\prizes\models;


use app\components\helpers\MyHelper;
use app\components\UniSender;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\game\models\Game;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use yii\helpers\Json;

/**
 * PrizeDistribution
 */
class PrizeDistribution extends Prize
{
    public const MAX_DIGITAL_PRIZES = 13201;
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
        self::CODE_DIGITAL_PRIZE_1 => 'Delicados_BaileLoco.pdf',
        self::CODE_DIGITAL_PRIZE_2 => 'Delicados_FotoFiesta.pdf',
        self::CODE_DIGITAL_PRIZE_3 => 'Delicados_LuchaDeRisas.pdf',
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
        1 => ['start' => '2024-10-01'/*'2024-08-30'*/, 'end' => '2024-10-06', 'date' => '2024-10-14', 'prizes' => [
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

    private const PATTERN_GROUP_DELICADOS = 9;
    private const PATTERN_GROUP_DELICADOS_SPECIAL = 10;

    /**
     * @param int $profile_id
     * @param int $receipt_id
     * @return Prize|null
     * @throws \yii\db\Exception
     */
    public static function addDigitalPrizeForProfile(int $profile_id, int $receipt_id): ?Prize
    {
        $profile = Profile::findOne($profile_id);
        if (!$profile) {
            return null;
        }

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
        $prizeCode = $profileNonexistentCodes[0];

        $result = self::savePrize(
            $profile_id,
            $receipt_id,
            self::CATEGORY_GUARANTEED,
            self::TYPE_DIGITAL,
            $prizeCode,
            Json::encode(self::CODE_DIGITAL_MAP[$prizeCode]),
            '2024-10-01',
            self::DIGITAL_PRIZE_LINKS[$prizeCode]
        );
        $result->updateAttributes(['status' => self::STATUS_APPROVED]);

        if ($result && $result->id) {
            UniSender::sendMail($profile->email, $prizeCode, []);
        }

        return $result;
    }

    /**
     * @return array|null
     * @throws \yii\db\Exception
     */
    public static function periodicalDistribution(): ?array
    {
        $currentStages = [];
//        $currentStages[] = self::STAGES[1]; //TODO Удалить
        foreach (self::STAGES as $stage) {
            if ($stage['date'] === date('Y-m-d')) {
                $currentStages[] = $stage;
            }
        }
        // Проверка на наличие стадий розыгрыша на сегодня
        if (empty($currentStages)) {
            return null;
        }
        foreach ($currentStages as $currentStage) {
            // Проверка наличия ранее выданных призов для текущей стадии (Т.е. розыгрыш уже проводился)
            if (Prize::find()->where(['stage' => $currentStage['date']])->count() > 0) {
                continue;
            }
            // Запрос для получения всех чеков учавствующих в текущем розыгрыше
            $winners = [];
            foreach ($currentStage['prizes'] as $prizeCode => $countPrizes) {
                $receiptsQuery = self::getReceiptsForRaffleQuery($currentStage)
                    ->select(['receipt.id', 'receipt.profile_id', 'receipt_product.pattern_id'])
                    ->distinct()
                    ->joinWith('products')
                    ->leftJoin('receipt_pattern', 'receipt_product.pattern_id = receipt_pattern.id');
                if ($prizeCode === self::CODE_SPECIAL_PRIZE) {
                    // Органичиваем чеки только с товарами для специального розыгрыша
                    $receiptsQuery = $receiptsQuery
                        ->andWhere(['receipt_pattern.group' => self::PATTERN_GROUP_DELICADOS_SPECIAL]);
                } else {
                    $receiptsQuery = $receiptsQuery->andWhere(['receipt_pattern.group' => [
                        self::PATTERN_GROUP_DELICADOS,
                        self::PATTERN_GROUP_DELICADOS_SPECIAL
                    ]]);
                }
                $receipts = $receiptsQuery->all();

                $category = match ($prizeCode) {
                    self::CODE_CERTIFICATE_MAGNIT_1000,
                    self::CODE_CERTIFICATE_MAGNIT_2000,
                    self::CODE_CERTIFICATE_MVIDEO_3500,
                    self::CODE_CERTIFICATE_MVIDEO_15000 => self::CATEGORY_WEEK,
                    self::CODE_CERTIFICATE_MVIDEO_250000 => self::CATEGORY_MONTH,
                    self::CODE_SPECIAL_PRIZE => self::CATEGORY_SPEC,
                };
                //Определяем чеки для выдачи призов, пока не закончатся призы для текущей стадии
                while ($countPrizes > 0) {
                    if (empty($receipts)) {
                        break;
                    }
                    $receipts = array_values($receipts);
                    // Выбираем случайно чек
                    $receiptRandomNumber = rand(0, count($receipts) - 1);
                    $receipt = $receipts[$receiptRandomNumber];

                    // Проверяем, нет ли уже выданного приза для этого чека
                    $receiptExist = self::find()
                        ->where(['receipt_id' => $receipt->id])
                        ->andWhere(['!=', 'category', self::CATEGORY_GUARANTEED])
                        ->exists();

//                    var_dump($receiptExist->createCommand()->rawSql);exit();
                    if ($receiptExist) {
                        unset($receipts[$receiptRandomNumber]);
                        continue;
                    }
                    $profileExistQuery = self::find()
                        ->where(['profile_id' => $receipt->profile_id]);
                    $profileExist = match ($prizeCode) {
                        self::CODE_CERTIFICATE_MAGNIT_1000,
                        self::CODE_CERTIFICATE_MAGNIT_2000,
                        self::CODE_CERTIFICATE_MVIDEO_3500,
                        self::CODE_CERTIFICATE_MVIDEO_15000,
                        self::CODE_CERTIFICATE_MVIDEO_250000 => $profileExistQuery->andWhere(['in', 'code', [
                            self::CODE_CERTIFICATE_MAGNIT_1000,
                            self::CODE_CERTIFICATE_MAGNIT_2000,
                            self::CODE_CERTIFICATE_MVIDEO_3500,
                            self::CODE_CERTIFICATE_MVIDEO_15000,
                            self::CODE_CERTIFICATE_MVIDEO_250000
                        ]])->exists(),
                        self::CODE_SPECIAL_PRIZE => $profileExistQuery->andWhere(['code' => self::CODE_SPECIAL_PRIZE])->count() >= 2,
                    };
                    if ($profileExist) {
                        unset($receipts[$receiptRandomNumber]);
                        continue;
                    }

                    $type = self::TYPE_PRIZES_MAP[$prizeCode];
                    $data = Json::encode(self::CODE_PRIZES_MAP[$prizeCode]);

                    $winners[] = self::savePrize(
                        $receipt->profile_id,
                        $receipt->id,
                        $category,
                        $type,
                        $prizeCode,
                        $data,
                        $currentStage['date']
                    );

                    unset($receipts[$receiptRandomNumber]);
                    $receipts = array_values($receipts);
                    $countPrizes--;
                }

            }

            return $winners;
        }
        return null;
    }

    /**
     * @param int $count
     * @return PrizeDistribution|null
     * @throws \yii\db\Exception
     */
    public static function mainPrizeRaffle(int $count = 10): ?PrizeDistribution
    {
        // Проверка счётчика рекурсий. Если срабатывает, то что-то не так с розыгрышем
        if ($count <= 0) {
            return null;
        }
        // Проверка даты розыгрыша на сегодня
        if (self::MAIN_STAGE['date'] != date('Y-m-d')) {
            return null;
        }
        // Проверка на прошедший розыгрыш
        if (Prize::find()->where(['code' => self::CODE_MAIN_PRIZE])->count() > 0) {
            return null;
        }

        $receipts = self::getReceiptsForRaffleQuery(self::MAIN_STAGE, true)->all();
        $receiptRandomNumber = rand(0, count($receipts) - 1);
        $receipt = $receipts[$receiptRandomNumber];
        // Проверяем, нет ли уже выданного приза для этого чека или профиля
        $exist = self::find()->where(['receipt_id' => $receipt->id])->exists() || self::find()->where(['profile_id' => $receipt->profile_id])->exists();
        if ($exist) {
            // Если приз уже выдан, то запускаем рекурсию
            self::mainPrizeRaffle($count - 1);
        }

        return self::savePrize(
            $receipt->profile_id,
            $receipt->id,
            self::CATEGORY_MAIN,
            self::TYPE_MAIN_PRIZE,
            self::CODE_MAIN_PRIZE,
            Json::encode(self::MAIN_PRIZE),
            self::MAIN_STAGE['date']
        );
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
            ->where(['>=', 'count_questions', 30])
            ->andWhere(['>=', 'correct_answers', 30])
            ->groupBy(['profile_id'])
            ->all();
        $correctPlayers = ArrayHelper::getColumn($correctPlayers, 'profile_id');
        $playerRandom = rand(0, count($correctPlayers) - 1);
        $profileId = $correctPlayers[$playerRandom];

        return self::savePrize(
            $profileId,
            null,
            self::CATEGORY_GAME,
            self::TYPE_GAME_PRIZE,
            self::CODE_GAME_PRIZE,
            Json::encode(self::GAME_PRIZE),
            self::MAIN_STAGE['date']
        );
    }

    private static function savePrize($profileId, $receiptId, $category, $type, $code, $data, $stageDate, $link = null)
    {
        $model = new self();
        $model->profile_id = $profileId;
        $model->receipt_id = $receiptId;
        $model->category = $category;
        $model->type = $type;
        $model->code = $code;
        $model->data = $data;
        $model->stage = $stageDate;
        $model->file = $link;
        $model->created_at = MyHelper::now();
        $model->save(false);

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
            ->where(['between', 'receipt.created_at', $stage['start'], $stage['end']])
            ->andWhere(['receipt.status' => Receipt::STATUS_APPROVED]);
        if (!$withoutOldPrizes) {
            $oldPrizes = Prize::find()->where(['!=', 'prize.category', self::CATEGORY_GUARANTEED])->all();
            if (count($oldPrizes) > 0) {
                $oldWinnersPersons = ArrayHelper::getColumn($oldPrizes, 'profile_id');
                if (count($oldWinnersPersons) > 0) {
                    $oldWinnersPersons = array_unique($oldWinnersPersons);
                    $query->andWhere(['not in', 'receipt.profile_id', $oldWinnersPersons]);
                }
            }
        }
        return $query;
    }
}
