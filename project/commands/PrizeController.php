<?php

namespace app\commands;

use app\components\helpers\MyHelper;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use yii\console\Controller;
use yii\console\ExitCode;

class PrizeController extends Controller
{
    public function actionGarant($id = 250): void
    {
        $t = time();
        $profiles = Profile::find()
            ->andWhere('(SELECT count(*) FROM prize p WHERE p.profile_id = profile.id AND p.category="garant" AND type=8) = 0')
            ->andWhere('(SELECT count(*) FROM receipt r WHERE r.profile_id = profile.id AND r.status="approved") > 0')
            ->limit($id)
            ->all();
        foreach ($profiles as $profile) {
            $prize = Prize::find()->andWhere(['use' => 'no', 'type' => 8])->one();
            if (!Prize::find()->where(['profile_id' => $profile->id, 'category' => Prize::CATEGORY_GUARANTEED, 'type' => 8])->exists()) {
                $receipt = Receipt::find()->where(['profile_id' => $profile->id, 'status' => Receipt::STATUS_APPROVED])->one();
                if ($receipt){
                    $prize?->updateAttributes([
                        'use' => 'yes',
                        'use_at' => MyHelper::now(),
                        'created_at' => MyHelper::now(),
                        'updated_at' => MyHelper::now(),
                        'status_at' => MyHelper::now(),
                        'profile_id' => $profile->id,
                        'receipt_id' => $receipt?->id,
                        'status' => Receipt::STATUS_APPROVED
                    ]);
                }
            }
        }
        var_dump(time() - $t);

        $profiles = Profile::find()
            ->andWhere('(SELECT count(*) FROM prize p WHERE p.profile_id = profile.id AND p.category="garant" AND type=9) = 0')
            ->andWhere('(SELECT count(*) FROM receipt r WHERE r.profile_id = profile.id AND r.status="approved") > 0')
            ->limit($id)
            ->all();
        foreach ($profiles as $profile) {
            $prize = Prize::find()->andWhere(['use' => 'no', 'type' => 9])->one();
            if (!Prize::find()->where(['profile_id' => $profile->id, 'category' => Prize::CATEGORY_GUARANTEED, 'type' => 9])->exists()) {
                $receipt = Receipt::find()->where(['profile_id' => $profile->id, 'status' => Receipt::STATUS_APPROVED])->one();
                if ($receipt){
                    $prize?->updateAttributes([
                        'use' => 'yes',
                        'use_at' => MyHelper::now(),
                        'created_at' => MyHelper::now(),
                        'updated_at' => MyHelper::now(),
                        'status_at' => MyHelper::now(),
                        'profile_id' => $profile->id,
                        'receipt_id' => $receipt?->id,
                        'status' => Receipt::STATUS_APPROVED
                    ]);
                }
            }
        }
        var_dump(time() - $t);
    }

    public function actionDel()
    {
        exit;
        $sql = "SELECT profile_id, COUNT(*) FROM `prize` WHERE profile_id IS NOT NULL GROUP BY profile_id HAVING count(*)>1 ORDER BY `COUNT(*)` DESC";
        $rows = \Yii::$app->db->createCommand($sql)->queryAll();
        foreach ($rows as $row) {
            $prizes = Prize::find()->where(['profile_id' => $row['profile_id']])->all();
            $i = 1;
            foreach ($prizes as $prize) {
                if ($i >= 2) {
                    var_dump("del" . $prize->id . ' ' . $prize->created_at);
                    $sql = "UPDATE prize SET del=1, profile_id=null, receipt_id=null, status='checking', status_at=null, `use`='no', use_at=null  WHERE id={$prize->id}";
                    \Yii::$app->db->createCommand($sql)->execute();
                } else {
                    var_dump("nodel" . $prize->id . ' ' . $prize->created_at);
                }
                $i++;
            }
            //exit;
        }
    }
}
