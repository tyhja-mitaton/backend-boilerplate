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
    public const CODE_PRIZE_AUCHAN_PHOTO = 'prize_auchan_photo';
    public const CODE_PRIZE_AUCHAN_MOVIE = 'prize_auchan_movie';
    public const CODE_PRIZE_AUCHAN_100K = 'prize_auchan_100k';

    public const CODE_PRIZES_MAP = [
        self::CODE_PRIZE_AUCHAN_PHOTO => ['name' => 'Еженедельный приз - Фотосессия с питомцем', 'amount' => 0],
        self::CODE_PRIZE_AUCHAN_MOVIE => ['name' => 'Еженедельный приз - Мини-фильм о питомце', 'amount' => 0],
        self::CODE_PRIZE_AUCHAN_100K => ['name' => 'Главный приз – 100 000 (Сто тысяч) рублей', 'amount' => 100000],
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

    public const MAIN_STAGE = [
        'buy' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'registration' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'date' => '2025-01-15'
    ];

    public const LIMIT_DATE_CREATE_PROFILE = '2025-09-30 23:59:59';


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
                self::CODE_PRIZE_AUCHAN_PHOTO,
                self::CODE_PRIZE_AUCHAN_MOVIE,
                self::CODE_PRIZE_AUCHAN_100K,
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
    public static function savePrize($profileId, $receiptId, $category, $type, $code, $data, $stageDate, $link = null, $useTime = null): PrizeDistribution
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