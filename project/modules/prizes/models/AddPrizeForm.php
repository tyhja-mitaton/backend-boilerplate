<?php

namespace app\modules\prizes\models;

use app\components\telegram\messages\MyPrizes;
use app\modules\bots\models\bot\Telegram;
use app\modules\purchase\models\Purchase;
use app\modules\receipts\models\Receipt;
use yii\base\Model;
use yii\helpers\Json;

class AddPrizeForm extends Model
{
    public $prize;
    public $receipt;
    public $purchase;

    public function rules()
    {
        return [
            [['receipt', 'purchase'], 'checkRequiredValidator'],
            [['receipt', 'purchase', 'prize'], 'integer'],
        ];
    }

    public function checkRequiredValidator($attribute, $params)
    {
        if (!$this->purchase && !$this->receipt) {
            $this->addError($attribute, 'Необходимо выбрать или чек или заказ');
        }

        if ($this->purchase && $this->receipt) {
            $this->addError($attribute, 'Необходимо выбрать только один из вариантов: заказ или чек');
        }

        return true;
    }

    public function attributeLabels()
    {
        return [
            'prize' => 'Приз',
            'receipt' => 'Чек',
            'purchase' => 'Заказ',
        ];
    }

    public function save()
    {
        $receipt = Receipt::findOne($this->receipt);
        $purchase = Purchase::findOne($this->purchase);
        if (($receipt && $receipt->status == Receipt::STATUS_APPROVED) || ($purchase && $purchase->is_valid == 'yes')) {
            $category = match ((int)$this->prize) {
                Prize::TYPE_BONUS_150,
                Prize::TYPE_BONUS_300 => Prize::CATEGORY_GUARANTEED,
                Prize::TYPE_SCALE,
                Prize::TYPE_POWERBANK => Prize::CATEGORY_WEEK,
                Prize::TYPE_IPHONE => Prize::CATEGORY_MAIN,
            };

            $prize = new Prize();
            $prize->profile_id = $receipt ? $receipt->profile_id : $purchase->profile_id;
            if ($purchase) {
                $prize->purchase_id = $purchase->id;
            }
            if ($receipt) {
                $prize->receipt_id = $receipt->id;
            }
            $prize->type = $this->prize;
            $prize->category = $category;
            $prize->status = Prize::STATUS_APPROVED;
            $prize->data = Prize::TYPE_MAP[$this->prize];
            $prize->save(false);

            if ($prize && ($receipt?->profile?->telegram_id || $purchase?->profile?->telegram_id)) {
                $prize->updateAttributes(['status' => Prize::STATUS_APPROVED]);
                $telegram = new Telegram();
                $telegram->profile = $receipt ? $receipt->profile : $purchase->profile;
                (new MyPrizes($telegram))->execute($prize->id);
                return true;
            }
        }
        return false;
    }

}