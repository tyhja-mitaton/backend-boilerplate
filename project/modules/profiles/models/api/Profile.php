<?php

namespace app\modules\profiles\models\api;

use app\modules\prizes\models\Prize;
use app\modules\receipts\models\Receipt;

/**
 * This is the model class for table "profile".
 *
 */
class Profile extends \app\modules\profiles\models\Profile
{

    public function fields(): array
    {
        $fields = [
            "id",
            "email",
            "phone",
            "first_name",
            "last_name",
            "patronymic",
            "birthday",
            "city",
            "region",
            "agree_rules",
            "agree_pd",
            "agree_other",
            "email_confirm",
            "status",
            "promocode",
        ];

        $fields['receipts_count'] = function () {
            return Receipt::find()->where(['profile_id' => $this->id])->count();
        };
        $fields['receipts_approved_count'] = function () {
            return Receipt::find()->where(['profile_id' => $this->id, 'status' => Receipt::STATUS_APPROVED])->count();
        };

        $fields['referrals'] = function () {
            return \app\modules\profiles\models\Profile::find()->where(['referral' => $this->promocode])->count();
        };
        $fields['referrals_with_receipt'] = function () {
            return \app\modules\profiles\models\Profile::find()
                ->where(['profile.referral' => $this->promocode])
                ->andWhere('(SELECT COUNT(*) FROM receipt WHERE receipt.profile_id=profile.id AND receipt.status="approved") > 0')
                ->count();
        };

//        $fields['prizes'] = function () {
//            $prize1 = Prize::find()->where(['type' => 1, 'status' => Prize::STATUS_APPROVED])->one();
//            $prize2 = Prize::find()->where(['type' => 2, 'status' => Prize::STATUS_APPROVED])->one();
//            $prize3 = Prize::find()->where(['type' => 3, 'status' => Prize::STATUS_APPROVED])->one();
//            $receiptExists = Receipt::find()->where(['status' => Prize::STATUS_APPROVED])->exists();
//            return [
//                1 => [
//                    'status' => $prize1 ? ($prize1->alert === 'yes' ? 'good' : 'doc') : ($receiptExists ? 'raffle' : 'none'),
//                    'link' => '',
//                    'push' => $prize1 ? $prize1->push : 'none'
//                ],
//                2 => [
//                    'status' => $prize2 ? ($prize2->alert === 'yes' ? 'good' : 'doc') : ($receiptExists ? 'raffle' : 'none'),
//                    'link' => '',
//                    'push' => $prize2 ? $prize2->push : 'none'
//                ],
//                3 => [
//                    'status' => $prize3 ? ($prize3->alert === 'yes' ? 'good' : 'doc') : ($receiptExists ? 'raffle' : 'none'),
//                    'link' => '',
//                    'push' => $prize3 ? $prize3->push : 'none'
//                ],
//            ];
//        };
        return $fields;
    }
}
