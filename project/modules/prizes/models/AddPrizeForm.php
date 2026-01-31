<?php

namespace app\modules\prizes\models;

use app\components\telegram\messages\PrizeNotification;
use app\modules\bots\models\bot\Telegram;
use app\modules\receipts\models\Receipt;
use yii\base\Model;

class AddPrizeForm extends Model
{
    public $prize;
    public $receipts;

    public function rules()
    {
        return [
            [['prize'], 'integer'],
            [['receipts'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'prize' => 'Приз',
            'receipts' => 'Чеки',
        ];
    }

    public function save()
    {
        $receipts = Receipt::find()->where(['id' => $this->receipts])->all();
        foreach ($receipts as $receipt) {
            if (($receipt->status == Receipt::STATUS_APPROVED)) {
                $category = match ((int)$this->prize) {
                    PrizeSpec::TYPE_COUPON => Prize::CATEGORY_GUARANTEED,
                    PrizeSpec::TYPE_DISH => Prize::CATEGORY_SPEC,
                    PrizeSpec::TYPE_MAIN_300000 => Prize::CATEGORY_MAIN,
                };

                $prize = new Prize();
                $prize->profile_id = $receipt->profile_id;
                if ($receipt) {
                    $prize->receipt_id = $receipt->id;
                }
                $prize->type = $this->prize;
                $prize->category = $category;
                $prize->status = Prize::STATUS_APPROVED;
                $prize->data = PrizeSpec::TYPE_MAP[$this->prize];
                $prize->save(false);

                if ($prize && $receipt?->profile?->telegram_id) {
                    $telegram = new Telegram();
                    $telegram->profile = $receipt->profile;
                    (new PrizeNotification($telegram))->execute($prize->id);
                }
            }
        }
    }

}