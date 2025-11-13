<?php

namespace app\modules\receipts\models\fns;

use app\extensions\dicr\fns\openapi\FNSClient;
use app\models\SystemParametr;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use Yii;
use yii\base\Exception;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

class ReceiptLavka extends ReceiptMain
{
    /**
     * проверка чека сервисом proverkacheka.com
     * @throws InvalidConfigException
     * @throws GuzzleException
     * @throws Exception
     */
    public function check(): bool|null
    {
        /* @var $fnsClient FNSClient */
        $parseQR = self::parseQR($this->qr);
        //если не прошел первоначальную проверку
        if (!$this->beforeFnsCheck()) {
            return false;
        }
        $file = Yii::getAlias('@app') . '/data/serialize/fns_data/' . $this->id . '.srz';
        if (!file_exists($file)) {
            $fns_data = null;
        } else {
            $fns_data = file_get_contents($file);
        }
        /* @var  $fnsResult array */
        $fnsResult = null;
        if ($fns_data) {
            $fnsResult = unserialize($fns_data);
        }
        $good = true;
        if ($fns_data && is_array($fnsResult) && ArrayHelper::keyExists('userInn', $fnsResult)) {
            $fnsResult = unserialize($fns_data);
        } else {
            //ФНС
            //usleep(100000);
            $lavkaParametr = SystemParametr::firstOrCreate(['parametr' => 'lavka' . date('Y-m-d')]);
            $lavkaParametrCount = (int)$lavkaParametr->value;
            if ($lavkaParametrCount >= 85000 || time() >= strtotime('2024-05-31 19:00:00')) {
                return false;
            }
            $lavkaParametr->value = $lavkaParametrCount + 1;
            $lavkaParametr->save();
            $token = getenv('LAVKATECH_RECEIPT_TOKEN');
            $url = "не использовать данный сервис";//"https://fmi.lavkatech.ru:8443/API_FNS/API_get?time={$parseQR['dateQr']}&sum={$parseQR['sumQr']}&fn={$parseQR['fn']}&fd={$parseQR['fiscalDocumentId']}&fp={$parseQR['fiscalSign']}&ot={$parseQR['typeOperation']}&ph=&tokenLavTech=" . $token;
            $arrContextOptions = array(
                "ssl" => array(
                    "verify_peer" => false,
                    "verify_peer_name" => false,
                ),
            );
            $response = file_get_contents($url, false, stream_context_create($arrContextOptions));
            try {
                $fnsResult = Json::decode($response);
            } catch (\Exception|InvalidArgumentException $e) {
                $good = false;
                $fnsResult = $response.' '.date('Y-m-d H:i:s');
            }
        }
        $this->updateAttributes([
            'fns' => 'yes',
        ]);
        file_put_contents($file, serialize($fnsResult));
        if (!$good && strtotime($this->created_at) < time() - 3600 * 24 * 2) {
            $this->changeStatus(self::STATUS_REJECTED, 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.');
        }
        if (!$good) {
            return false;
        }
        return $this->mainCheck($fnsResult);
    }

}
