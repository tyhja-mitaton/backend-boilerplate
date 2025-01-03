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
class PrizeDistribution extends PrizeAuchan
{
    public const MAX_DIGITAL_PRIZES = 13201;
    public const MAX_DIGITAL_PRIZES_FOR_PROFILE = 1;

    public const CODE_DIGITAL_PRIZE_1 = 'digital_prize_1';
    public const CODE_DIGITAL_PRIZE_2 = 'digital_prize_2';
    public const CODE_DIGITAL_PRIZE_3 = 'digital_prize_3';
    public const CODE_PRIZE_AUCHAN_PHOTO = 'prize_auchan_photo';
    public const CODE_PRIZE_AUCHAN_MOVIE= 'prize_auchan_movie';
    public const CODE_PRIZE_AUCHAN_100K= 'prize_auchan_100k';

    public const CODE_DIGITAL_MAP = [
        self::CODE_PRIZE_AUCHAN_PHOTO => ['name' => 'Фотосессия для вас спитомцем', 'amount' => 5],
        self::CODE_PRIZE_AUCHAN_MOVIE => ['name' => 'Мини-фильм о вашем питомце', 'amount' => 5],
        self::CODE_PRIZE_AUCHAN_100K => ['name' => 'Главный приз 100 000р', 'amount' => 1],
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
        self::CODE_PRIZE_AUCHAN_PHOTO => self::PRIZE_PHOTO,
        self::CODE_PRIZE_AUCHAN_MOVIE => self::PRIZE_MOVIE,
        self::CODE_PRIZE_AUCHAN_100K => self::PRIZE_100K,
    ];

    public const STAGES = [
        1 => [
            'buy' => ['start' => '2025-01-15 10:00:00', 'end' => '2025-01-24 23:59:59'],
            'registration' => ['start' => '2025-01-15 10:00:00', 'end' => '2025-01-24 23:59:59'],
            'date' => '2025-01-15',
            'prizes' => [
                self::CODE_PRIZE_AUCHAN_PHOTO => 1,
                self::CODE_PRIZE_AUCHAN_MOVIE => 1,
            ]
        ],
        2 => [
            'buy' => ['start' => '2025-01-25 00:00:00', 'end' => '2025-01-31 23:59:59'],
            'registration' => ['start' => '2025-01-25 00:00:00', 'end' => '2025-01-31 23:59:59'],
            'date' => '2025-01-25',
            'prizes' => [
                self::CODE_PRIZE_AUCHAN_PHOTO => 1,
                self::CODE_PRIZE_AUCHAN_MOVIE => 1,
            ]
        ],
        3 => [
            'buy' => ['start' => '2025-02-01 00:00:00', 'end' => '2025-02-07 23:59:59'],
            'registration' => ['start' => '2025-02-01 00:00:00', 'end' => '2025-02-07 23:59:59'],
            'date' => '2025-02-01',
            'prizes' => [
                self::CODE_PRIZE_AUCHAN_PHOTO => 1,
                self::CODE_PRIZE_AUCHAN_MOVIE => 1,
            ]
        ],
        4 => [
            'buy' => ['start' => '2025-02-08 00:00:00', 'end' => '2025-02-14 23:59:59'],
            'registration' => ['start' => '2025-02-08 00:00:00', 'end' => '2025-02-14 23:59:59'],
            'date' => '2025-02-08',
            'prizes' => [
                self::CODE_PRIZE_AUCHAN_PHOTO => 1,
                self::CODE_PRIZE_AUCHAN_MOVIE => 1,
            ]
        ],
        5 => [
            'buy' => ['start' => '2025-02-15 00:00:00', 'end' => '2025-02-21 23:59:59'],
            'registration' => ['start' => '2025-02-15 00:00:00', 'end' => '2025-02-21 23:59:59'],
            'date' => '2025-02-15',
            'prizes' => [
                self::CODE_PRIZE_AUCHAN_PHOTO => 1,
                self::CODE_PRIZE_AUCHAN_MOVIE => 1,
            ]
        ],
    ];

    public const CODE_MAIN_PRIZE = 'main_prize_500000';
    public const MAIN_PRIZE = ['name' => 'Главный приз.', 'amount' => 100000];
    public const MAIN_STAGE = [
        'buy' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'registration' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'date' => '2025-01-15'
    ];

    public const CODE_GAME_PRIZE = 'game_prize_20000';
    public const GAME_PRIZE = ['name' => 'Годовой запас «Delicados».', 'amount' => 20971.25];
    public const LIMIT_DATE_CREATE_PROFILE = '2025-02-21 23:59:59';

    /**
     * 1 => "Delicados Чипсы кукурузные «начос» со вкусом сыра",
     * 2 => "Delicados Чипсы кукурузные «начос» с кусочками оливок и паприкой",
     * 3 => "Delicados Чипсы кукурузные «начос» со вкусом «Пикантная сальса» с кусочками перца чили халапеньо",
     * 4 => "Delicados Чипсы кукурузные «начос» со вкусом «Лобстер» с кусочками оливок",
     * 5 => "Delicados Чипсы кукурузные «начос» оригинальные",
     */
    private const PATTERNS_GROUP_DELICADOS = [1,2,3,4,5];
    private const PATTERNS_GROUP_DELICADOS_SPECIAL = [3,4];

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
            ->andWhere(['!=', 'prize.status', self::STATUS_REJECTED])
            ->count();
        if ($countPrizes >= self::MAX_DIGITAL_PRIZES) {
            return null;
        }

        $countReceiptPrizes = self::find()
            ->where(['receipt_id' => $receipt_id, 'type' => self::TYPE_DIGITAL])
            ->andWhere(['!=', 'prize.status', self::STATUS_REJECTED])
            ->count();
        if ($countReceiptPrizes > 0) {
            return null;
        }

        $profilePrizes = self::find()
            ->where(['profile_id' => $profile_id, 'type' => self::TYPE_DIGITAL])
            ->andWhere(['!=', 'prize.status', self::STATUS_REJECTED])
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

        $date = date('Y-m-d');
        foreach (self::STAGES as $stage) {
            if (strtotime($stage['date']) <= strtotime($date)) {
                $currentStages[] = $stage;
            }
        }
        // Проверка на наличие стадий розыгрыша на сегодня
        if (empty($currentStages)) {
            return null;
        }
        foreach ($currentStages as $currentStage) {
            $winners = [];
            foreach ($currentStage['prizes'] as $prizeCode => $countPrizes) {
                $numberPrizesAlreadyDrawn = Prize::find()
                    ->where(['code' => $prizeCode, 'stage' => $currentStage['date']])
                    ->andWhere(['!=', 'status', self::STATUS_REJECTED])
                    ->count();
                if (empty($numberPrizesAlreadyDrawn)) {
                    $numberPrizesAlreadyDrawn = 0;
                }
                $countPrizes = $countPrizes - $numberPrizesAlreadyDrawn;
                if ($countPrizes <= 0) {
                    continue;
                }
                $category = match ($prizeCode) {
                    self::CODE_PRIZE_AUCHAN_PHOTO,
                    self::CODE_PRIZE_AUCHAN_MOVIE => self::CATEGORY_WEEK,
                    //self::CODE_SPECIAL_PRIZE => self::CATEGORY_SPEC,
                };

                $receiptsQuery = self::getReceiptsForMonthWeekRaffleQuery($currentStage, $category)
                    ->select(['t.id', 't.profile_id', 'receipt_product.pattern_id'])
                    ->distinct()
                    ->joinWith('products')
                    ->leftJoin('receipt_pattern', 'receipt_product.pattern_id = receipt_pattern.id');
                /*if ($prizeCode === self::CODE_SPECIAL_PRIZE) {
                    // Ограничиваем чеки только с товарами для специального розыгрыша
                    $receiptsQuery = $receiptsQuery
                        ->andWhere(['receipt_pattern.group' => self::PATTERNS_GROUP_DELICADOS_SPECIAL]);
                } else {
                    $receiptsQuery = $receiptsQuery
                        ->andWhere(['receipt_pattern.group' => self::PATTERNS_GROUP_DELICADOS]);
                }*/
                $receipts = $receiptsQuery->all();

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
                        ->andWhere(['!=', 'status', self::STATUS_REJECTED])
                        ->exists();

                    if ($receiptExist) {
                        unset($receipts[$receiptRandomNumber]);
                        continue;
                    }

                    if (self::getQueryProfileWinner($receipt->profile_id)->exists()) {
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
                        $currentStage['date'],
                        null,
                        $currentStage['date'] . ' 00:00:00'
                    );

                    unset($receipts[$receiptRandomNumber]);
                    $receipts = array_values($receipts);
                    $countPrizes--;
                }
            }
        }
        return $winners;
    }

    /**
     * @param int $count
     * @return \yii\db\ActiveQuery|null
     * @throws \yii\db\Exception
     */
    public static function getReceiptForMainRaffleQuery(): ?\yii\db\ActiveQuery
    {
        $notActiveProfiles = Profile::find()->select(['id'])->where(['status' => [Profile::STATUS_NOACTIVE, Profile::STATUS_BAN]])->column();
        $query = self::getQueryReceiptForRaffle(self::MAIN_STAGE);
        $query->joinWith('profile');
        $query->andWhere(['not', ['t.profile_id' => self::getQueryProfileWinner()]]);
        $query->andWhere(['not', ['t.profile_id' => $notActiveProfiles]]);
        $query->andWhere(['>=', 'profile.petcoin_count', 15]);

        return $query;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public static function getLimitCreatedProfileByDate(): \yii\db\ActiveQuery
    {
        return Profile::find()->select(['id'])
            ->andWhere(['>', 'created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE]);
    }
    /**
     * @return bool
     */
    public static function isNeedAddLimitCreateProfile(): bool
    {
        return !empty(PrizeDistribution::LIMIT_DATE_CREATE_PROFILE);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public static function gamePrizeRaffle(): \yii\db\ActiveQuery
    {
        $subQuery = Game::find()
            ->alias('g')
            ->select(['g.profile_id'])
            ->having(['>=', 'SUM(g.is_correct_answer)', 30])
            ->andWhere(['not', ['g.profile_id' => self::getQueryProfileWinner()]])
            ->groupBy(['g.profile_id']);

        $query = Profile::find()->andWhere(['id' => $subQuery]);
        if (self::isNeedAddLimitCreateProfile()) {
            $query->andWhere(['not in', 'id', self::getLimitCreatedProfileByDate()]);
        }
        return $query;
    }

    /**
     * @param $profileId
     * @return \yii\db\ActiveQuery
     */
    private static function getQueryProfileWinner($profileId = null): \yii\db\ActiveQuery
    {
        $query = self::find()->select('p.profile_id')->alias('p');

        if (!empty($profileId)) {
            $query->andWhere(['p.profile_id' => $profileId]);
        } else {
            $query->where(['not', ['p.profile_id' => null]]);
        }

        return $query->andWhere(['!=', 'p.status', self::STATUS_REJECTED])
            ->andWhere(['in', 'p.code', [
                self::CODE_CERTIFICATE_MAGNIT_1000,
                self::CODE_CERTIFICATE_MAGNIT_2000,
                self::CODE_CERTIFICATE_MVIDEO_3500,
                self::CODE_CERTIFICATE_MVIDEO_15000,
                self::CODE_CERTIFICATE_MVIDEO_250000,
                self::CODE_SPECIAL_PRIZE
            ]]);
    }

    /**
     * @param $profileId
     * @param $receiptId
     * @param $category
     * @param $type
     * @param $code
     * @param $data
     * @param $stageDate
     * @param $link
     * @param $useTime
     * @return self
     * @throws \yii\db\Exception
     */
    private static function savePrize($profileId, $receiptId, $category, $type, $code, $data, $stageDate, $link = null, $useTime = null): PrizeDistribution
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
        $model->use_at = $useTime;
        $model->created_at = MyHelper::now();
        $model->save(false);

        return $model;
    }

    /**
     * @param array $stage
     * @param bool $withoutOldPrizes Без учёта полученных призов
     * @param string $alias
     * @return \yii\db\ActiveQuery
     */
    private static function getReceiptsForMonthWeekRaffleQuery(array $stage, string $categoryPrize, string $alias = 't'): \yii\db\ActiveQuery
    {
        $query = self::getQueryReceiptForRaffle($stage, $alias);
        $weeklyMonthly = [self::CATEGORY_WEEK, self::CATEGORY_MONTH];
        if (in_array($categoryPrize, $weeklyMonthly) || $categoryPrize == self::CATEGORY_SPEC) {
            if (in_array($categoryPrize, $weeklyMonthly)) {
                $oldPrizes = Prize::find()->where(['prize.category' => $weeklyMonthly])
                    ->andWhere(['!=', 'prize.status', Prize::STATUS_REJECTED])
                    ->all();
            } else {
                $oldPrizes = Prize::find()->where(['prize.category' => self::CATEGORY_SPEC])
                    ->andWhere(['!=', 'prize.status', Prize::STATUS_REJECTED])
                    ->all();
            }
            if (count($oldPrizes) > 0) {
                $oldWinnersPersons = ArrayHelper::getColumn($oldPrizes, 'profile_id');
                if (count($oldWinnersPersons) > 0) {
                    $oldWinnersPersons = array_unique($oldWinnersPersons);
                    $query->joinWith('profile')
                    ->andWhere(['not in', $alias . '.profile_id', $oldWinnersPersons])
                    ->andWhere(['>=', 'profile.petcoin_count', 3]);
                }
            }
        }
        return $query;
    }

    /**
     * @param array $stage
     * @param string $categoryPrize
     * @param string $alias
     * @return \yii\db\ActiveQuery
     */
    private static function getQueryReceiptForRaffle(array $stage, string $alias = 't'): \yii\db\ActiveQuery
    {
        $query = Receipt::find()->alias($alias)
            ->andWhere(['between', $alias . '.buy_at', $stage['buy']['start'], $stage['buy']['end']])
            ->andWhere(['between', $alias . '.created_at', $stage['registration']['start'], $stage['registration']['end']])
            ->andWhere([$alias . '.status' => Receipt::STATUS_APPROVED]);
        if (self::isNeedAddLimitCreateProfile()) {
            $query->andWhere(['not in', $alias . '.profile_id', self::getLimitCreatedProfileByDate()]);
        }
        return $query;
    }
}