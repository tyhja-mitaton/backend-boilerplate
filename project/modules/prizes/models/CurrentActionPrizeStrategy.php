<?php

namespace app\modules\prizes\models;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use yii\helpers\Json;

class CurrentActionPrizeStrategy extends PrizeStrategy
{
    public const MAIN_STAGE = [
        'buy' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'registration' => ['start' => '2025-01-15 00:00:00', 'end' => '2025-02-28 23:59:59'],
        'date' => '2025-01-15'
    ];

    /**
     * @inheritDoc
     */
    public function distributePrizes(): ?array
    {
        $currentStages = [];

        $date = date('Y-m-d');
        foreach ($this->config['stages'] as $stage) {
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
            foreach ($currentStage['prizes'] as $prizeCode => $prize) {
                $numberPrizesAlreadyDrawn = Prize::find()
                    ->where(['code' => $prizeCode, 'stage' => $currentStage['date']])
                    ->andWhere(['!=', 'status', Prize::STATUS_REJECTED])
                    ->count();
                if (empty($numberPrizesAlreadyDrawn)) {
                    $numberPrizesAlreadyDrawn = 0;
                }
                $countPrizes = $prize['count'] - $numberPrizesAlreadyDrawn;
                if ($countPrizes <= 0) {
                    continue;
                }
                $category = $prize['category'];

                $receiptsQuery = self::getReceiptsForMonthWeekRaffleQuery($currentStage, $category)
                    ->select(['t.id', 't.profile_id', 'receipt_product.pattern_id'])
                    ->distinct()
                    ->joinWith('products')
                    ->leftJoin('receipt_pattern', 'receipt_product.pattern_id = receipt_pattern.id');
                //->orderBy(new Expression('RAND()'))
                //->limit($countPrizes * 5);
                /*if ($prizeCode === self::CODE_SPECIAL_PRIZE) {
                    // Ограничиваем чеки только с товарами для специального розыгрыша
                    $receiptsQuery = $receiptsQuery
                        ->andWhere(['receipt_pattern.group' => self::PATTERNS_GROUP_DELICADOS_SPECIAL]);
                } else {
                    $receiptsQuery = $receiptsQuery
                        ->andWhere(['receipt_pattern.group' => self::PATTERNS_GROUP_DELICADOS]);
                }*/
                $receipts = $receiptsQuery->asArray()->all();

                //Определяем чеки для выдачи призов, пока не закончатся призы для текущей стадии
                while ($countPrizes > 0) {
                    if (empty($receipts)) {
                        break;
                    }
                    //$receipts = array_values($receipts);
                    // Выбираем случайно чек
                    $receiptRandomNumber = rand(0, count($receipts) - 1);
                    $receipt = $receipts[$receiptRandomNumber];

                    // Проверяем, нет ли уже выданного приза для этого чека
                    $receiptExist = Prize::find()
                        ->where(['receipt_id' => $receipt['id']])
                        ->andWhere(['!=', 'category', Prize::CATEGORY_GUARANTEED])
                        ->andWhere(['!=', 'status', Prize::STATUS_REJECTED])
                        ->exists();

                    if ($receiptExist) {
                        unset($receipts[$receiptRandomNumber]);
                        continue;
                    }

                    if (self::getQueryProfileWinner($receipt['profile_id'])->exists()) {
                        unset($receipts[$receiptRandomNumber]);
                        continue;
                    }

                    $type = $prize['photo'];
                    $data = Json::encode($prize['photo']);

                    $winners[] = self::savePrize(
                        $receipt['profile_id'],
                        $receipt['id'],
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
     * @param array $stage
     * @param bool $withoutOldPrizes Без учёта полученных призов
     * @param string $alias
     * @return \yii\db\ActiveQuery
     */
    protected static function getReceiptsForMonthWeekRaffleQuery(array $stage, string $categoryPrize, string $alias = 't'): \yii\db\ActiveQuery
    {
        $query = self::getQueryReceiptForRaffle($stage, $alias);
        $weeklyMonthly = [Prize::CATEGORY_WEEK, Prize::CATEGORY_MONTH];
        if (in_array($categoryPrize, $weeklyMonthly) || $categoryPrize == Prize::CATEGORY_SPEC) {
            if (in_array($categoryPrize, $weeklyMonthly)) {
                $oldPrizes = Prize::find()->where(['prize.category' => $weeklyMonthly])
                    ->andWhere(['!=', 'prize.status', Prize::STATUS_REJECTED])
                    ->all();
            } else {
                $oldPrizes = Prize::find()->where(['prize.category' => Prize::CATEGORY_SPEC])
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
     * @param $profileId
     * @return \yii\db\ActiveQuery
     */
    protected static function getQueryProfileWinner($profileId = null): \yii\db\ActiveQuery
    {
        $query = Prize::find()->select('p.profile_id')->alias('p');

        if (!empty($profileId)) {
            $query->andWhere(['p.profile_id' => $profileId]);
        } else {
            $query->where(['not', ['p.profile_id' => null]]);
        }

        return $query->andWhere(['!=', 'p.status', Prize::STATUS_REJECTED])
            ->andWhere(['in', 'p.code', [
                'prize_auchan_photo',
                'prize_auchan_100k'
            ]]);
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