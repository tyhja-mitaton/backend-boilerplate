<?php

namespace app\modules\prizes\models;

use app\components\helpers\MyHelper;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;

class PrizeStrategy implements PrizeDistributionStrategyInterface
{
    protected array $config;

    public function distributePrizes(): ?array
    {
        return [];
    }

    public function __construct(array $config) {
        $this->config = $config;
    }

    public static function limitDateCreateProfile(): ?string
    {
        return Param::findOne(['param' => 'promoFinishDateTime'])->value;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public static function getLimitCreatedProfileByDate(): \yii\db\ActiveQuery
    {
        return Profile::find()->select(['id'])
            ->andWhere(['>', 'created_at', self::limitDateCreateProfile()]);
    }

    /**
     * @return bool
     */
    public static function isNeedAddLimitCreateProfile(): bool
    {
        return !empty(self::limitDateCreateProfile());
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
    public static function savePrize($profileId, $receiptId, $category, $type, $code, $data, $stageDate, $link = null, $useTime = null): Prize
    {
        $model = new Prize();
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
}