<?php

namespace app\modules\receipts\models\fns;

use app\extensions\dicr\fns\openapi\FNSClient;
use app\extensions\dicr\fns\openapi\types\GetTicketInfo;
use app\extensions\dicr\fns\openapi\types\GetTicketResult;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\receipts\models\ReceiptTin;
use yii\helpers\ArrayHelper;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\helpers\Json;
use yii\log\Logger;

class ReceiptFns extends ReceiptMain
{
    /**
     * @throws InvalidConfigException
     * @throws Exception
     */
    public function check(): bool|null
    {
        //если не прошел первоначальную проверку
        if (!$this->beforeFnsCheck()) {
            return false;
        }

        if (!empty($fnsResult = $this->getFnsCheckResult())) {
            $this->updateAttributes([
                'fns' => 'yes',
            ]);
            file_put_contents($this->getFnsDataFile(), serialize($fnsResult));
            if ($fnsResult->Code != 200) {
                if ($fnsResult->Code == 456 || $fnsResult->Code == 544 || $fnsResult->Code == 400 || $fnsResult->Code == 545) {
                    $this->changeStatus(self::STATUS_REJECTED, 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.');
                } elseif ($fnsResult->Code == 455 && strtotime($this->created_at) < time() - 3600 * 24 * 2) {
                    $this->changeStatus(self::STATUS_REJECTED, 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.');
                }
                return false;
            }
            //Если пришла ошибка при проверке от ФНС
            return $this->mainCheck($fnsResult->Ticket['content']);
        }

        return false;
    }

    /**
     * @return GetTicketResult|false|null
     * @throws InvalidConfigException
     */
    public function getFnsCheckResult()
    {
        /* @var $fnsClient FNSClient */
        $fnsClient = Yii::$app->get('fnsClient');
        $parseQR = self::parseQR($this->qr);

        $file = $this->getFnsDataFile();
        if (!file_exists($file)) {
            $fns_data = null;
        } else {
            $fns_data = file_get_contents($file);
        }

        /* @var  $fnsResult GetTicketResult */
        $fnsResult = null;
        if ($fns_data) {
            $fnsResult = unserialize($fns_data, [GetTicketResult::class]);
        }
        if ($fns_data && $fnsResult instanceof GetTicketResult && $fnsResult->Code == 200) {
            $fnsResult = unserialize($fns_data, [GetTicketResult::class]);
        } else {
            //ФНС
            try {
                $ticketInfo = new GetTicketInfo([
                    'Sum' => $parseQR['sum'],
                    'Date' => $parseQR['date'],
                    'Fn' => $parseQR['fn'],
                    'TypeOperation' => $parseQR['typeOperation'],
                    'FiscalDocumentId' => $parseQR['fiscalDocumentId'],
                    'FiscalSign' => $parseQR['fiscalSign'],
                ]);
                $fnsResult = $fnsClient->getTicket($ticketInfo);
            } catch (\Exception $e) {
                Yii::$app->log->logger->log($e->getMessage() . "\n" . $e->getFile() . "\n" . $e->getTraceAsString(), Logger::LEVEL_ERROR, "FNS");
                return false;
            }
        }
        return $fnsResult;
    }

    /**
     * @return string
     */
    private function getFnsDataFile()
    {
        return Yii::getAlias('@app') . '/data/serialize/fns_data/' . $this->id . '.srz';
    }
}
