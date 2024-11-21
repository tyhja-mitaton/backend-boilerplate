<?php

namespace app\modules\profiles\models\api;

use app\modules\params\models\Param;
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

        $fields['last_question_number'] = function () {
            if (empty($lastAnswer = $this->getGames()->orderBy(['question_number' => SORT_DESC])->one())) {
                return 0;
            }
            return $lastAnswer->question_number;
        };

        $fields['current_question_number'] = function () {
            $startDate = strtotime(Param::getParam('promoStartDateTime'));
            $dateDiff = time() - $startDate;
            $days = ceil($dateDiff / (60 * 60 * 24));
            return ($days <= 0 || $days > 34) ? 34 : $days;
        };

        $fields['prizes'] = function () {
            return ProfilePrizes::find()
                ->where(['profile_id' => $this->id])
                ->andWhere(['status' => Prize::STATUS_APPROVED])
                ->all();
        };
        return $fields;
    }
}
