<?php

namespace app\components;

use app\components\interfaces\ReceiptRegionInterface;
use app\models\SystemParametr;
use app\modules\game\models\Game;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use Exception;
use Yii;
use yii\base\Component;

class Report extends Component
{
    const FILE_PATH = '@app/html/uploads/temp/';

    public string $filename = 'report';

    private array $cols = [
        '',
        '01.10.2024', '02.10.2024', '03.10.2024', '04.10.2024', '05.10.2024', '06.10.2024', '1 неделя',
        '07.10.2024', '08.10.2024', '09.10.2024', '10.10.2024', '11.10.2024', '12.10.2024', '13.10.2024', '2 неделя',
        '14.10.2024', '15.10.2024', '16.10.2024', '17.10.2024', '18.10.2024', '19.10.2024', '20.10.2024', '3 неделя',
        '21.10.2024', '22.10.2024', '23.10.2024', '24.10.2024', '25.10.2024', '26.10.2024', '27.10.2024', '4 неделя',
        '28.10.2024', '29.10.2024', '30.10.2024', '31.10.2024', '01.11.2024', '02.11.2024', '03.11.2024', '5 неделя',
        '04.11.2024', '05.11.2024', '06.11.2024', '07.11.2024', '08.11.2024', '09.11.2024', '10.11.2024', '6 неделя',
        '11.11.2024', '12.11.2024', '13.11.2024', '14.11.2024', '15.11.2024', '16.11.2024', '17.11.2024', '7 неделя',
        '18.11.2024', '19.11.2024', '20.11.2024', '21.11.2024', '22.11.2024', '23.11.2024', '24.11.2024', '8 неделя',
        '25.11.2024', '26.11.2024', '27.11.2024', '28.11.2024', '29.11.2024', '30.11.2024', '01.12.2024', '9 неделя',
        'Итого'
    ];

    public function generateMainReport($id = 0)
    {
        $this->filename = 'main_report';
        try {
            $lastGen = SystemParametr::firstOrCreate(['parametr' => $this->filename]);
            if ($lastGen->value == date('Y-m-d')) {
                return Yii::$app->response->sendFile($this->getFile(), $this->filename . '-' . date('Y-m-d') . '.csv');
            }
            $fp = fopen($this->getFile(), 'wb');
            fwrite($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($fp, $this->cols, ';');
            fputcsv($fp, $this->row('УЧАСТНИКИ'), ';');
            fputcsv($fp, $this->row('ВСЕГО Уникальные участники всей акции (один раз зарегистрировал валидный чек)', static function ($start, $finish) {
                return Profile::find()
                    ->select('profile.id')
                    ->joinWith('receipts receipt')
                    ->where('receipt.id IS NOT NULL')
                    ->andWhere(['between', 'profile.created_at', $start, $finish])
                    ->andWhere(['receipt.status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['<=', 'profile.created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE])
                    ->groupBy('profile.id')
                    ->count();
            }), ';');
            fputcsv($fp, $this->row('ВСЕГО Уникальные участники всей акции', static function ($start, $finish) {
                return Profile::find()
                    ->select('id')
                    ->where(['between', 'created_at', $start, $finish])
                    ->andWhere(['<=', 'created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE])
                    ->groupBy('id')
                    ->count();
            }), ';');
            fputcsv($fp, $this->row('Зарегистрированных участников через сайт', static function ($start, $finish) {
                return Profile::find()
                    ->select('id')
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['reg_bot' => 'no'])
                    ->andWhere(['<=', 'created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE])
                    ->groupBy('id')
                    ->count();
            }), ';');
            fputcsv($fp, $this->row('Зарегистрированных участников через бот', static function ($start, $finish) {
                return Profile::find()
                    ->select('id')
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['reg_bot' => 'yes'])
                    ->andWhere(['<=', 'created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE])
                    ->groupBy('id')
                    ->count();
            }), ';');


            fputcsv($fp, $this->row('РЕГИСТРАЦИЯ ЧЕКОВ'));
            fputcsv($fp, $this->row('Всего чеков (принятые+отклонённые)', static function ($start, $finish) {
                return Receipt::find()
                    ->where(['between', 'created_at', $start, $finish])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->count();
            }), ';');
            fputcsv($fp, $this->row('Всего чеков (принятые)', static function ($start, $finish) {
                return Receipt::find()
                    ->where(['in', 'status', [Receipt::STATUS_APPROVED]])
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->count();
            }), ';');
            fputcsv($fp, $this->row('Всего чеков (отклоненные)', static function ($start, $finish) {
                return Receipt::find()
                    ->where(['in', 'status', [Receipt::STATUS_REJECTED]])
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->count();
            }), ';');

            /*fputcsv($fp, $this->row('Зарегистрированные валидные чеки доставки', static function ($start, $finish) {
                return Receipt::find()
                    ->where(['in', 'status', [Receipt::STATUS_APPROVED]])
                    ->andWhere(['delivery' => 'yes'])
                    ->andWhere(['between', 'created_at', $start, $finish])->count();
            }), ';');
            fputcsv($fp, $this->row('Средняя сумма чеки доставки', static function ($start, $finish) {
                $count = Receipt::find()
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['delivery' => 'yes'])
                    ->andWhere(['status' => Receipt::STATUS_APPROVED])
                    ->count();
                $sum = Receipt::find()
                    ->select('SUM(`sum`)')
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['delivery' => 'yes'])
                    ->andWhere(['status' => Receipt::STATUS_APPROVED])
                    ->scalar();
                return $sum && $count ? round(($sum / $count) / 100, 2) : 0;
            }), ';');*/
            fputcsv($fp, $this->row('ТЕСТ-ИГРА'));
            fputcsv($fp, $this->row('Кол-во участников сыгравших в игру', static function ($start, $finish) {
                $allProfiles = Game::find()
                    ->select(['profile_id'])
                    ->where(['between', 'created_at', $start, $finish])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->groupBy('profile_id')
                    ->column();
                return count($allProfiles);
            }), ';');
            fputcsv($fp, $this->row('Кол-во участников, которые правильно ответили на вопрос', static function ($start, $finish) {
                $allProfiles = Game::find()
                    ->select(['profile_id'])
                    ->where(['between', 'created_at', $start, $finish])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->groupBy(['profile_id'])
                    ->column();
                $incorrectAnswerProfiles = Game::find()
                    ->select(['profile_id'])
                    ->where(['between', 'created_at', $start, $finish])
                    ->andWhere(['is_correct_answer' => 0])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->groupBy(['profile_id'])
                    ->column();
                return count($allProfiles) - count($incorrectAnswerProfiles);
            }), ';');

            fputcsv($fp, $this->row('КОЛИЧЕСТВО УЧАСТНИКОВ'));
            for ($i = 1; $i <= 5; $i++) {
                $operator = '=';
                $operatorTitle = '';
                if ($i == 5) {
                    $operator = '>=';
                    $operatorTitle = '+';
                }
                fputcsv($fp, $this->row('Кол-во участников зарегистрировавших ' . $i . $operatorTitle . ' чек', static function ($start, $finish) use ($i, $operator) {
                    return Receipt::find()
                        ->select('profile_id')
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                        ->groupBy('profile_id')
                        ->having('count(*)  ' . $operator . $i)
                        ->count();
                }), ';');
            }

            fputcsv($fp, $this->row('РАЗЫГРАНО ПРИЗОВ'));
            $prizeMap = [
                Prize::TYPE_DIGITAL => 'Гарантированный (игры для вечеринки)',
                Prize::TYPE_CERT_MAGNIT_1000 => 'Еженедельный Сертификат «Магнит» 1 000 рублей',
                Prize::TYPE_CERT_MAGNIT_2000 => 'Еженедельный Сертификат «Магнит» 2 000 рублей',
                Prize::TYPE_CERT_MVIDEO_3500 => 'Сертификат «М.Видео» номиналом 3 500 рублей (колонка)',
                Prize::TYPE_CERT_MVIDEO_15000 => 'Сертификат «М.Видео» номиналом 15 000 рублей (пати-колонка)',
                Prize::TYPE_CERT_MVIDEO_250000 => 'Сертификат «М.Видео» номиналом 250 000 рублей (кинотеатр)',
                Prize::TYPE_SPECIAL_PRIZE => 'Бокс для вечеринки 4000 рублей',
                Prize::TYPE_GAME_PRIZE => 'Годовой запас Delicados Nachos 13 631 рублей',
                Prize::TYPE_MAIN_PRIZE => 'Главынй приз 500 000 рублей на вечеринку',
            ];
            foreach ($prizeMap as $type => $typeName) {
                fputcsv($fp, $this->row($typeName, static function ($start, $finish) use ($type) {
                    return Prize::find()
                        ->where(['status' => Prize::STATUS_APPROVED])
                        ->andWhere(['type' => $type])
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->count();
                }), ';');
            }

            fputcsv($fp, $this->row('CПЛИТ ПО ПРОДУКТАМ'));
            foreach (ReceiptPattern::GROUP_MAP as $groupId => $groupName) {
                if ($groupId > 0) {
                    fputcsv($fp, $this->row($groupName . ' - Участники', static function ($start, $finish) use ($groupId) {
                        return Receipt::find()
                            ->select('receipt.profile_id')
                            ->andWhere(['between', 'receipt.created_at', $start, $finish])
                            ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $groupId])
                            ->andWhere(['not in', 'receipt.profile_id', Report::getLimitCreatedProfileByDate()])
                            ->groupBy('receipt.profile_id')
                            ->count();
                    }), ';');
                    fputcsv($fp, $this->row($groupName . ' - Чеки', static function ($start, $finish) use ($groupId) {
                        return Receipt::find()
                            ->andWhere(['between', 'receipt.created_at', $start, $finish])
                            ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $groupId])
                            ->andWhere(['not in', 'receipt.profile_id', Report::getLimitCreatedProfileByDate()])
                            ->count();
                    }), ';');
                    fputcsv($fp, $this->row($groupName . ' - Продукты', static function ($start, $finish) use ($groupId) {
                        return ReceiptProduct::find()
                            ->alias('product')
                            ->leftJoin('receipt_pattern pattern', 'pattern.id = product.pattern_id')
                            ->leftJoin('receipt receipt', 'receipt.id = product.receipt_id')
                            ->andWhere(['between', 'receipt.created_at', $start, $finish])
                            ->andWhere(['pattern.group' => $groupId])
                            ->andWhere(['not in', 'receipt.profile_id', Report::getLimitCreatedProfileByDate()])
                            ->sum('product.quantity');
                    }), ';');
                }
            }

            fputcsv($fp, $this->row('СПЛИТ ПО ГЕО (топ 10)'));
            $geoTop = Receipt::find()
                ->select(['city', 'count(id) as count'])
                ->andWhere(['status' => Receipt::STATUS_APPROVED])
                ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                ->groupBy('city')
                ->orderBy('count desc')
                ->limit(10)
                ->all();
            foreach ($geoTop as $geo) {
                fputcsv($fp, $this->row($geo->city, static function ($start, $finish) use ($geo) {
                    return Receipt::find()
                        ->where(['status' => Receipt::STATUS_APPROVED])
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->andWhere(['city' => $geo->city])
                        ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                        ->count();
                }), ';');
                fputcsv($fp, $this->row($geo->city . ' - %', static function ($start, $finish) use ($geo) {
                    $countForCity = Receipt::find()
                        ->where(['status' => Receipt::STATUS_APPROVED])
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->andWhere(['city' => $geo->city])
                        ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                        ->count();
                    $totalCount = Receipt::find()
                        ->where(['status' => Receipt::STATUS_APPROVED])
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                        ->count();
                    return ($totalCount == 0 ? 0 : round($countForCity / $totalCount * 100)) . '%';
                }), ';');
            }

            fputcsv($fp, $this->row('КОЛИЧЕСТВО ПРОДУКЦИИ В ЧЕКЕ'));
            for ($count = 1; $count <= 5; $count++) {
                fputcsv($fp, $this->row($count . ' шт.', static function ($start, $finish) use ($count) {
                    return Receipt::find()
                        ->alias('r')
                        ->andWhere(['between', 'r.created_at', $start, $finish])
                        ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                        ->andWhere('(SELECT SUM(product.quantity) FROM receipt_product product WHERE product.receipt_id = r.id AND product.pattern_id IS NOT NULL GROUP BY product.receipt_id) = ' . $count)
                        ->andWhere(['not in', 'r.profile_id', Report::getLimitCreatedProfileByDate()])
                        ->count();
                }), ';');
            }

            fputcsv($fp, $this->row('ПРИЧИНА ОТКЛОНЕНИЯ'));
            $rejectsTop = Receipt::find()
                ->select(['reject_reason', 'count(*)'])
                ->andWhere(['status' => Receipt::STATUS_REJECTED])
                ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                ->groupBy('reject_reason')
                ->orderBy('count(*)')
                ->limit(10)
                ->all();
            foreach ($rejectsTop as $rejectTop) {
                fputcsv($fp, $this->row($rejectTop->reject_reason, static function ($start, $finish) use ($rejectTop) {
                    return Receipt::find()
                        ->where(['reject_reason' => $rejectTop->reject_reason, 'status' => Receipt::STATUS_REJECTED])
                        ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                        ->andWhere(['between', 'created_at', $start, $finish])
                        ->count();
                }), ';');
            }

            fclose($fp);
            $lastGen->value = date('Y-m-d');
            $lastGen->save();

        } catch (Exception $e) {
            print_r("<pre>" . $e->getMessage() . "</pre>");
            print_r("<pre>" . $e->getTraceAsString() . "</pre>");
            die();
        }
    }

    public function generateRegionReport($id = 0)
    {
        $names = ReceiptRegionInterface::REGION_NAMES;
        $this->filename = 'region_report';
        $lastGen = SystemParametr::firstOrCreate(['parametr' => $this->filename]);
        if ($lastGen->value == date('Y-m-d')) {
//            return Yii::$app->response->sendFile($file, $filename . '-' . date('Y-m-d') . '.csv');
        }
        $fp = fopen($this->getFile(), 'wb');
        fwrite($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($fp, $this->cols, ';');
        fputcsv($fp, $this->row('УЧАСТНИКИ'), ';');
        foreach ($names as $name => $ids) {
            fputcsv($fp, $this->row($name, static function ($start, $finish) use ($ids) {
                return Profile::find()
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['<=', 'created_at', PrizeDistribution::LIMIT_DATE_CREATE_PROFILE])
                    ->andWhere(['in', 'receipt_region', $ids])
                    ->count();
            }), ';');
        }
        fputcsv($fp, $this->row('ЧЕКИ'), ';');
        foreach ($names as $name => $ids) {
            fputcsv($fp, $this->row($name, static function ($start, $finish) use ($ids) {
                return Receipt::find()
                    ->andWhere(['between', 'created_at', $start, $finish])
                    ->andWhere(['in', 'region', $ids])
                    ->andWhere(['not in', 'profile_id', Report::getLimitCreatedProfileByDate()])
                    ->count();
            }), ';');
        }
        fclose($fp);
        $lastGen->value = date('Y-m-d');
        $lastGen->save();
    }

    public function getFile()
    {
        return Yii::getAlias(self::FILE_PATH) . $this->filename . '.csv';
    }

    private function row($name, $function = null): array
    {
        $row = [$name];
        if ($function) {
            $itogStart = false;
            $itogFinish = false;
            $weekStart = false;
            $weekFinish = false;
            $i = 1;
            $cols = $this->cols;
            unset($cols[0]);
            foreach ($cols as $col) {
                if (strripos($col, 'неделя') !== false) {
                    $count = 0;
                    if ($weekStart) {
                        $count = Yii::$app->fileCache->get($name . "_" . $col);
                        if (empty($count)) {
                            $count = $function($weekStart, $weekFinish);
                            Yii::$app->fileCache->set($name . $col, $count, 1800);
                        }
                    }
                    $row[$i] = $count;
                    $weekStart = false;
                } elseif (strripos($col, 'Итого') !== false) {
                    $count = Yii::$app->fileCache->get($name . "_" . $col);
                    if (empty($count)) {
                        $count = $function($itogStart, $itogFinish);
                        Yii::$app->fileCache->set($name . $col, $count, 1800);
                    }
                    $row[$i] = $count;
                } elseif (date('Y-m-d', strtotime($col)) < date('Y-m-d')) {
                    $start = date('Y-m-d 00:00:00', strtotime($col));
                    $finish = date('Y-m-d 23:59:59', strtotime($col));
                    if ($itogStart === false) {
                        $itogStart = $start;
                    }
                    $itogFinish = $finish;
                    if ($weekStart === false) {
                        $weekStart = $start;
                    }
                    $weekFinish = $finish;
                    $count = Yii::$app->fileCache->get($name . "_" . $col);
                    if (empty($count)) {
                        $count = $function($start, $finish);
                        Yii::$app->fileCache->set($name . $col, $count, 1800);
                    }
                    $row[$i] = $count;
                } else {
                    $row[$i] = 0;
                }
                $i++;
            }
        }
        return $row;
    }

    /**
     * @param string|null $alias
     * @return \yii\db\ActiveQuery
     */
    public static function getLimitCreatedProfileByDate(string $alias = null): \yii\db\ActiveQuery
    {
        $query = Profile::find()->select([!empty($alias) ? $alias . '.id' : 'id']);
        if (!empty($alias)) {
            $query->alias($alias);
        }
        $query->andWhere([
            '>',
            !empty ($alias) ? $alias . '.created_at' : 'created_at',
            PrizeDistribution::LIMIT_DATE_CREATE_PROFILE]);

        return $query;
    }

}