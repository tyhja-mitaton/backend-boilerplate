<?php

namespace app\modules\prizes\models;

use app\components\telegram\messages\MyPrizes;
use app\modules\bots\models\bot\Telegram;
use app\modules\receipts\models\Receipt;
use yii\base\Model;
use yii\helpers\Json;

class AddPrizeForm extends Model
{
    public $prize;
    public $receipt;

    public function rules()
    {
        return [
            [['prize', 'receipt'], 'required'],
            ['receipt', 'integer'],
            ['prize', 'string'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'prize' => 'Приз',
            'receipt' => 'Чек',
        ];
    }

    public function save()
    {
        $receipt = Receipt::findOne($this->receipt);
        if ($receipt && $receipt->status == Receipt::STATUS_APPROVED) {
            $category = match ($this->prize) {
                PrizeDistribution::CODE_PRIZE_AUCHAN_PHOTO,
                PrizeDistribution::CODE_PRIZE_AUCHAN_MOVIE => PrizeDistribution::CATEGORY_WEEK,
                PrizeDistribution::CODE_PRIZE_AUCHAN_100K => PrizeDistribution::CATEGORY_MAIN,
            };
            $type = PrizeDistribution::TYPE_PRIZES_MAP[$this->prize];
            $data = Json::encode(PrizeDistribution::CODE_PRIZES_MAP[$this->prize]);
            $prize = PrizeDistribution::savePrize(
                $receipt->profile_id,
                $receipt->id,
                $category,
                $type,
                $this->prize,
                $data,
                date('Y-m-d', time()),
                null,
                date('Y-m-d', time()) . ' 00:00:00'
            );
            if ($prize && $receipt->profile->telegram_id) {
                $prize->updateAttributes(['status' => Prize::STATUS_APPROVED]);
                $telegram = new Telegram();
                $telegram->profile = $receipt->profile;
                (new MyPrizes($telegram))->execute();
                return true;
            }
        }
        return false;
    }

}