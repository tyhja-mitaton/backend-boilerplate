<?php

namespace app\modules\receipts\models\fns;

use app\extensions\dicr\fns\openapi\FNSClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\helpers\Json;

class ReceiptProCheck extends ReceiptMain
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
        if ($fns_data && is_array($fnsResult) && $fnsResult['code'] == 1) {
            $fnsResult = unserialize($fns_data);
        } else {
            //ФНС
            $client = new Client();
            $headers = [
                'Content-Type' => 'application/json',
            ];
            $body = Json::encode([
                'token' => "17050.xPvdiSGAcE1bfwVfH",
                "qrraw" => $this->qr
            ]);
            $request = new Request('POST', 'https://proverkacheka.com/api/v1/check/get', $headers, $body);
            $res = $client->sendAsync($request)->wait();
            $fnsResult = Json::decode($res->getBody());
        }
        $this->updateAttributes([
            'fns' => 'yes',
        ]);
        file_put_contents($file, serialize($fnsResult));
        //Если пришла ошибка при проверке от ФНС
        if ($fnsResult['code'] != 1) {
            if (in_array($fnsResult['code'], [2, 5], true) && strtotime($this->created_at) < time() - 3600 * 24 * 2) {
                $this->changeStatus(self::STATUS_REJECTED, 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.');
            }
            return false;
        }
        return $this->mainCheck($fnsResult['data']['json']);
    }

}
