<?php

namespace app\modules\raffles\commands;

use app\components\helpers\MyHelper;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeSpec;
use app\modules\profiles\models\Profile;
use app\modules\raffles\models\RaffleApplicant;
use app\modules\raffles\models\Raffle;
use app\modules\receipts\models\Receipt;
use yii\console\Controller;

/**
 * Добавляем призы, что бы лишных призов не было
 * */
class RaffleController extends Controller
{
    public string $log = 'db';

    public function actionIndex()
    {
        $raffles = Raffle::find()->where('raffle_date < NOW()')->all();
        foreach ($raffles as $raffle) {
            if ($raffle) {
                $prizeCount = count(PrizeSpec::TYPE_MAP);
                for ($prizeNumber = 1; $prizeNumber <= $prizeCount; $prizeNumber++) {
                    $prizeField = 'prize' . $prizeNumber;
                    if ($raffle->{$prizeField} > 0) {
                        $prizeType = $prizeNumber;
                        $count = $raffle->{$prizeField};
                        $countRaffle = $raffle->{$prizeField};
                        $winnerCount = Prize::find()
                            ->where('type=:type AND status IN ("checking", "approved") AND raffle_id = :id', [
                                ':type' => $prizeType,
                                ':id' => $raffle->id
                            ])->count();
                        $loserCount = Prize::find()
                            ->where('type=:type AND (status = "rejected") AND raffle_id = :id', [
                                ':type' => $prizeType,
                                ':id' => $raffle->id
                            ])->count();
                        if ($winnerCount == $count) {
                            echo "Розышрыш прошел $raffle->id | $prizeNumber\n";
                            continue;
                        }
                        $raffle->updateAttributes(['raffle' => 'yes', 'raffle_at' => MyHelper::now()]);
                        echo "Розышрыш начался $raffle->id | $prizeNumber\n";
                        //удаляем тех победителей которые были выбраны ранее если такое было
                        $count -= $winnerCount;
                        //$startNumber = (1 + $winnerCount + $loserCount);
                        $date = date('Y-m-d_His');
                        for ($c = 1; $c <= $count; $c++) {
                            $receipts = $this->getReceipts($raffle, $prizeType);
                            if ($this->log == 'file') {
                                $f = @fopen(__DIR__ . "/../data/applicant_raffle_{$raffle->id}_prize_{$prizeType}_number_{$c}_{$date}.csv", 'ab');
                                if ($f) {
                                    fputcsv($f, [
                                        'receipt_id',
                                        'profile_id',
                                        'raffle_id',
                                        'type',
                                        'prize_number',
                                        'number',
                                        'win',
                                        'prize_id',
                                    ], ",");
                                }
                            }
                            if ($receipts) {
                                try {
                                    if ($raffle->category === Raffle::CATEGORY_WEEK) {
                                        //N = X/(Q+1)  1*N; 2*N; 3*N; 4*N … 10*N;
                                        $winner = (int)(count($receipts) / ($countRaffle + 1)) * ($c);
                                    } elseif ($raffle->category === Raffle::CATEGORY_SPEC) {
                                        //N = X/(Q+1)  1*N; 2*N; 3*N; 4*N … 10*N;
                                        $d = explode(',', $raffle->data)[1];
                                        $s = (float)"0.{$d}";
                                        $winner = (int)(((count($receipts) / ($countRaffle + 5))) * $s) * ($c);
                                    } elseif ($raffle->category === Raffle::CATEGORY_PARTNER) {
                                        //N = X/(Q+1)  1*N; 2*N; 3*N; 4*N … 10*N;
                                        $d = explode(',', $raffle->data)[1];
                                        $s = (float)"0.{$d}";
                                        $winner = (int)(((count($receipts) / ($countRaffle + 10))) * $s) * ($c);
                                    } elseif ($raffle->category === Raffle::CATEGORY_MAIN) {
                                        //N = X/(Q+1)  1*N; 2*N; 3*N; 4*N … 10*N;
                                        $d = explode(',', $raffle->data)[1];
                                        $s = (float)"0.{$d}";
                                        $winner = (int)(((count($receipts) / ($countRaffle + 15))) * $s) * ($c);
                                    }
                                    $winner = $winner < 1 ? 1 : $winner;
                                    var_dump(count($receipts));
                                    var_dump($winner);
                                    $i = 1;
                                    /* @var $receipt Receipt */
                                    foreach ($receipts as $key => $receipt) {
                                        $raffleApplicant = new RaffleApplicant();
                                        $raffleApplicant->receipt_id = $receipt->id;
                                        $raffleApplicant->profile_id = $receipt->profile_id;
                                        $raffleApplicant->raffle_id = $raffle->id;
                                        $raffleApplicant->type = $prizeType;
                                        $raffleApplicant->prize_number = $c;
                                        $raffleApplicant->number = ($key + 1);
                                        if (($key + 1) === $winner) {
                                            $raffleApplicant->win = 'yes';
                                            $prize = $this->getPrize($raffle, $prizeType);
                                            if ($prize) {
                                                $raffleApplicant->prize_id = $prize->id;
                                                $prize->updateAttributes([
                                                    'profile_id' => $receipt->profile_id,
                                                    'receipt_id' => $receipt->id
                                                ]);
                                            }
                                        }
                                        //
                                        if ($this->log == 'file') {
                                            fputcsv($f, [
                                                $raffleApplicant->receipt_id,
                                                $raffleApplicant->profile_id,
                                                $raffleApplicant->raffle_id,
                                                $raffleApplicant->type,
                                                $raffleApplicant->prize_number,
                                                $raffleApplicant->number,
                                                $raffleApplicant->win,
                                                $raffleApplicant->prize_id,
                                            ], ",");
                                        } else {
                                            $raffleApplicant->save();
                                        }
                                        $i++;
                                    }
                                } catch (\Exception $e) {
                                    var_dump([
                                        $e->getMessage(),
                                        $e->getFile(),
                                        $e->getCode(),
                                        $e->getTraceAsString()
                                    ]);
                                    echo "Ошибка при выявлении победителя, неделя $raffle->id | $prizeNumber\n";
                                    exit();
                                }
                            } else {
                                echo "Заявки не найдены, неделя $raffle->id | $prizeNumber\n";
                            }
                            if ($this->log == 'file') {
                                fclose($f);
                            }
                        }
                    }
                }
            }
        }
    }

    public function getReceipts(Raffle $raffle, $prizeType): array
    {
        /*
         * Участники совершившие покупки и действия согласно пунктам 4.1.1., 4.1.2, 4.1.3., имеют
возможность выиграть 2 приза за весь период акции, указанный в пункте 3.1.2:
1 (один) еженедельный приз от Пятёрочки и 1 (один) главный или реферальный приз, или 1 (один)
приз по реферальной программе и 1 (один) главный приз.
*/
        if ($raffle->category == Raffle::CATEGORY_WEEK) {
            $rows = [];
            $models = Receipt::find()
                ->select(['r.profile_id', 'r.id'])
                ->alias('r')
                ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                ->andWhere(['r.region_type' => Receipt::REGION_TYPE_FIND])
                ->andWhere(['between', 'r.buy_at', $raffle->start, $raffle->end])
                ->andWhere(['between', 'r.created_at', $raffle->start, date('Y-m-d H:i:s', strtotime($raffle->end) + 86400)])
                ->andWhere('(SELECT COUNT(*) FROM prize p WHERE p.profile_id = r.profile_id AND p.category IN ("week", "spec", "partner") AND p.status IN ("checking","approved")) = 0', []);
            foreach ($models->all() as $row) {
                $rows[] = $row;
            }
            return $rows;
        }
        if ($raffle->category == Raffle::CATEGORY_SPEC) {
            $rows = [];
            $models = Receipt::find()
                ->select(['r.profile_id', 'r.id'])
                ->alias('r')
                ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                ->andWhere(['r.region_type' => Receipt::REGION_TYPE_FIND])
                ->andWhere(['between', 'r.buy_at', $raffle->start, $raffle->end])
                //date('Y-m-d H:i:s', strtotime($raffle->end) + 86400)
                ->andWhere(['between', 'r.created_at', $raffle->start, $raffle->end])
                ->andWhere('(SELECT COUNT(*) FROM prize p WHERE p.profile_id = r.profile_id AND p.category IN ("week", "spec", "partner") AND p.status IN ("checking","approved")) = 0', [])
                ->andWhere('(SELECT COUNT(*) FROM receipt r2 WHERE r2.profile_id = r.profile_id AND r2.status="approved" AND r2.buy_at BETWEEN :d1 AND :d2 AND r2.created_at BETWEEN :d3 AND :d4) > 1', [
                    ':d1' => $raffle->start,
                    ':d2' => $raffle->end,
                    ':d3' => $raffle->start,
                    ':d4' => $raffle->end,
                    //':d4' => date('Y-m-d H:i:s', strtotime($raffle->end) + 86400),
                ]);
            foreach ($models->all() as $row) {
                $rows[] = $row;
            }
            return $rows;
        }
        if ($raffle->category == Raffle::CATEGORY_PARTNER) {
            $groupPrize = [
                9 => 1,// (Мираторг)',
                10 => 2,//(Kotex)',
                11 => 3,//(Ekzo)',
                12 => 4,// (Степь)',
                13 => 5,// (Purina One)',
                14 => 6,//(Persil)',
                15 => 8,//(Bombbar)',
                16 => 7,//(Растишка)',
            ];
            $rows = [];
            $models = Receipt::find()
                ->select(['r.profile_id', 'r.id'])
                ->alias('r')
                ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                ->andWhere(['r.region_type' => Receipt::REGION_TYPE_FIND])
                ->andWhere(['between', 'r.buy_at', $raffle->start, $raffle->end])
                ->andWhere(['between', 'r.created_at', $raffle->start, $raffle->end])
                ->andWhere('(SELECT COUNT(*) FROM prize p WHERE p.profile_id = r.profile_id AND p.category IN ("week", "spec", "partner") AND p.status IN ("checking","approved")) = 0', [])
                ->andWhere("(SELECT COUNT(*) FROM receipt_product pr LEFT JOIN receipt_pattern rp ON rp.id = pr.pattern_id WHERE pr.receipt_id = r.id AND pr.`promotional` = 'yes' AND rp.group = :gr) > 0", [
                    ':gr' => $groupPrize[$prizeType]
                ]);
            foreach ($models->all() as $row) {
                $rows[] = $row;
            }
            return $rows;
        }
        if ($raffle->category == Raffle::CATEGORY_MAIN) {
            $rows = [];
            foreach (Receipt::find()
                         ->select(['r.profile_id', 'r.id'])
                         ->alias('r')
                         ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                         ->andWhere(['between', 'r.buy_at', $raffle->start, $raffle->end])
                         ->andWhere(['between', 'r.created_at', $raffle->start, date('Y-m-d H:i:s', strtotime($raffle->end) + 86400)])
                         ->andWhere('(SELECT COUNT(*) FROM prize p WHERE p.profile_id = r.profile_id AND p.category=:category AND p.status IN ("checking","approved")) = 0', [':category' => $raffle->category])
                         ->andWhere('(SELECT COUNT(*) FROM prize p2 WHERE p2.profile_id = r.profile_id AND p2.category IN ("referral", "main", "week") AND p2.status IN ("checking","approved")) < 2')
                         ->all() as $row) {
                $rows[] = $row;
            }
            foreach (Receipt::find()
                         ->select(['r.profile_id', 'r.id'])
                         ->alias('r')
                         ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                         ->andWhere(['between', 'r.buy_at', $raffle->start, $raffle->end])
                         ->andWhere(['between', 'r.created_at', $raffle->start, date('Y-m-d H:i:s', strtotime($raffle->end) + 86400)])
                         ->andWhere('(SELECT COUNT(*) FROM prize p WHERE p.profile_id = r.profile_id AND p.category=:category AND p.status IN ("checking","approved")) = 0', [':category' => $raffle->category])
                         ->andWhere('(SELECT COUNT(*) FROM prize p2 WHERE p2.profile_id = r.profile_id AND p2.category IN ("referral", "main", "week") AND p2.status IN ("checking","approved")) < 2')
                         ->andWhere("(SELECT COUNT(*) FROM receipt_product pr WHERE pr.receipt_id = r.id AND pr.`promotional` = 'yes') > 0", [])
                         ->all() as $row) {
                $rows[] = $row;
            }
            return $rows;
        }
        return [];
    }

    public function getPrize(Raffle $raffle, $type): Prize|null
    {
        $prize = new Prize();
        $prize->category = $raffle->category;
        $prize->type = $type;
        $prize->code = md5(uniqid('', true));
        $prize->use = 'yes';
        $prize->use_at = $raffle->raffle_date;
        $prize->raffle_id = $raffle->id;
        $prize->status = Prize::STATUS_CHECKING;
        $prize->save();
        return $prize;
    }
}
