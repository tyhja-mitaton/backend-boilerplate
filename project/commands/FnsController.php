<?php

namespace app\commands;

use app\extensions\dicr\fns\openapi\types\GetTicketResult;
use app\extensions\ftp\FtpClient;
use app\modules\receipts\models\fns\ReceiptFns;
use app\modules\receipts\models\fns\ReceiptMain;
use app\modules\receipts\models\Receipt;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Console\Helper\ProgressBar;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\console\Controller;
use yii\console\ExitCode;

class FnsController extends Controller
{
    public function actionAa()
    {
        $rows = \Yii::$app->db->createCommand("SELECT * FROM `receipt` WHERE product_names !='' AND status='checking' ORDER BY `receipt`.`id` DESC")->queryAll();
        foreach ($rows as $row) {
            $file = \Yii::getAlias('@app') . '/data/serialize/fns_data/' . $row['id'] . '.srz';
            if (!file_exists($file)) {
                $fns_data = null;
            } else {
                $fns_data = file_get_contents($file);
            }
            /* @var  $fnsResult GetTicketResult */
            $fnsResult = null;
            $type = 'lavka';
            if ($fns_data) {
                $fnsResult = unserialize($fns_data, [GetTicketResult::class]);
            }
            if ($fns_data && $fnsResult instanceof GetTicketResult && $fnsResult->Code == 200) {
                $type = 'fns';
            } elseif ($fns_data && is_array($fnsResult) && $fnsResult['code'] == 1) {
                $type = 'procheck';
            }
            \Yii::$app->db->createCommand("UPDATE `receipt` SET fns_type=:type WHERE id=:id", [
                ':type' => $type,
                ':id' => $row['id']
            ])->execute();

        }
    }

    /**
     * @throws GuzzleException
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function actionIndex($id = 50): int
    {
        $date = date('Y-m-d H:i:s', strtotime('-3 days'));
        $sql = "UPDATE `receipt` SET fns='no' WHERE created_at < '{$date}' AND fns='yes' AND status='checking' AND product_names IS NULL";
        \Yii::$app->db->createCommand($sql)->execute();
        $t = time();
        $i = 1;
        while ($i <= $id) {
            $tt = microtime();
            $receipt = Receipt::find()
                ->where(['status' => Receipt::STATUS_CHEKING, 'fns' => 'no'])
                ->andWhere('qr IS NOT NULL')
                ->orderBy('id ASC')
                ->limit($id)->one();
            /* @var $receipt Receipt */
            if ($receipt && $receipt->status != Receipt::STATUS_APPROVED) {
                /* @var $receiptOne ReceiptMain */
                $receiptOne = $receipt->getFnsClassName()::findOne($receipt->id);
                try {
                    var_dump($receiptOne->id);
                    var_dump($tt);
                    var_dump(time() - $t);
                    sleep(1);
                    $receiptOne->check();
                } catch (Exception $e) {
                    if ($receipt->fns_type == 'fns') {
                        $receipt->updateAttributes(['fns_type' => 'none']);
                    }
                }
            }
            var_dump($i);
            $i++;
        }
        var_dump(time() - $t);
        return ExitCode::OK;
    }

    public function actionCheckReceipts()
    {
        Yii::$app->urlManager->setBaseUrl('https://api.delicados-promo.ru');
        $receipts = Receipt::find()
            ->andWhere('qr IS NOT NULL')
            ->andWhere(['status' => [Receipt::STATUS_CHEKING, Receipt::STATUS_REJECTED]])
            ->all();
        $total = count($receipts);
        $i = 0;
        foreach ($receipts as $receipt) {
            $receiptOne = $receipt->getFnsClassName()::findOne($receipt->id);
            $receiptOne->check();
            echo "\r{$i}/{$total}   {$receipt->id}                                                     ";
            $i++;
        }
        echo "\n";
    }

    public function actionIdentifyCities()
    {
        try {
            $receipts = ReceiptFns::find()
                ->andWhere(['not', ['qr' => null]])
                ->andWhere(['status' => Receipt::STATUS_APPROVED])
                ->andWhere(['city' => "НЕ ОПРЕДЕЛЁН"])
                ->all();
            /** @var ReceiptFns $receipt */
            $total = count($receipts);
            $i = 0;
            foreach ($receipts as $receipt) {
                $fnsCheckResult = $receipt->getFnsCheckResult();
                if (isset($fnsCheckResult->Ticket['content'])) {
                    $receipt->findCity($fnsCheckResult->Ticket['content']);
                }
                $i++;
                echo "\r{$i}/{$total} city = {$receipt->city}                                                        ";
            }
        } catch (Exception $e) {
            print_r($e->getMessage());
            print_r($e->getTraceAsString());
            die();
        }
        echo "\n";
    }

    /**
     * @throws \app\extensions\ftp\FtpException
     */
    public function actionCdn()
    {
        //https://291030.selcdn.ru/backend_receipts/jaguar2/00ad16a298cc0ae14adf2dc2e6d.jpg
        $dir = __DIR__ . '/../html/uploads/receipt/';
        $files = scandir($dir);
        $ftp_dir = '/backend_receipts/jaguar2/';
        $ftp = new FtpClient();
        $ftp->connect('ftp.ru-1.storage.selcloud.ru', false);
        $ftp->login(getenv('FTP_CDN_LOGIN'), getenv('FTP_CDN_PASSWORD'));
        $ftp->pasv(true);
        //сохраянем на FTP
        $this->sendCdn($files, $ftp, $ftp_dir, $dir);
    }

    private function sendCdn($files, $ftp, $ftp_dir, $dir): void
    {
        if (is_array($files)) {
            foreach ($files as $fileNameRow => $file) {
                if (strlen($file) > 2 && $file != '.gitignore') {
                    echo $file . "\n";
                    $info = pathinfo($file);
                    $fileNameRow = $info['basename'];
                    $ftp->put($ftp_dir . $fileNameRow, $dir . $file, FTP_BINARY);
                    @unlink($dir . $file);
                }
            }
        }
    }

}
