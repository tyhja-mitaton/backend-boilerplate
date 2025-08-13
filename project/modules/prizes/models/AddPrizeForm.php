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
                Prize::TYPE_BONUS_150,
                Prize::TYPE_BONUS_300 => Prize::CATEGORY_GUARANTEED,
                Prize::TYPE_SCALE,
                Prize::TYPE_POWERBANK => Prize::CATEGORY_WEEK,
                Prize::TYPE_IPHONE => Prize::CATEGORY_MAIN,
            };

            $prize = new Prize();
            $prize->profile_id = $receipt->profile_id;
            $prize->receipt_id = $receipt->id;
            $prize->type = $this->prize;
            $prize->category = $category;
            $prize->status = Prize::STATUS_APPROVED;
            $prize->data = Prize::TYPE_MAP[$this->prize];
            $prize->save(false);

            if ($prize && $receipt->profile->telegram_id) {
                $prize->updateAttributes(['status' => Prize::STATUS_APPROVED]);
                $telegram = new Telegram();
                $telegram->profile = $receipt->profile;
//                (new MyPrizes($telegram))->execute();
                return true;
            }
        }
        return false;
    }

}