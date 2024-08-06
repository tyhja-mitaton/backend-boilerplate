<?php

namespace app\components;

use Yii;
use yii\helpers\Url;
use yii\helpers\Html;

class YooMoney extends yii\base\BaseObject
{
    public static function balance()
    {
        $client_order_id = Yii::$app->security->generateRandomString(16);

        $pass = '4mb3RkHkD9NvMMfRULv3';
        $cer_path = PATH_DATA.'205086.cer';
        $key_path = PATH_DATA.'private.key';
        $ymcertificate = PATH_DATA.'new_key_cer_YooMoney_deposit_response_verify_with_all_chain.cer';

        $agent_id = '205086';

        $date1 = date('Y-m-d\TH:i:s');
        $date2 = '03:00';
        $url = 'https://payouts.yookassa.ru:9094/webservice/deposition/api/balance';

        $xml_str = <<<XML
<?xml version='1.0' encoding='UTF-8'?>
            <balanceRequest  agentId='$agent_id'
                       clientOrderId='$client_order_id'
                       requestDT='$date1+$date2'></balanceRequest>
        
XML;

        $descriptorspec = array(
            0 => array("pipe", "r"),
            1 => array("pipe", "w"),
            2 => array("pipe", "w"));

        $process = proc_open('export RANDFILE=".rnd"; openssl smime -sign -signer ' . $cer_path . ' -inkey ' . $key_path . ' -nochain -nocerts -outform PEM -nodetach -passin pass:"'.$pass.'"', $descriptorspec, $pipes);

//        \A::p($process);
//        exit;

        if (is_resource($process)) {
            fwrite($pipes[0], $xml_str);
            fclose($pipes[0]);
            $execResult = stream_get_contents($pipes[1]);
//            \A::p($execResult);
//            exit;
            $execErrors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            $return_value = proc_close($process);
//            \A::p($execResult);
//            exit;
            if ($return_value == 0) {
                $input = $execResult;
            } else {
                $input = "Ошибка во время формирования закрытого пакета: {$execErrors}.";
            }
        } else {
            $input = 'failed no resourse';
        }

        $execResult = $input;

//        \A::p($execResult);
//        \A::p($execErrors);
//        exit;

//Отправляем зашифрованный запрос
        $send_request_pkcs7 = curl_init();
        curl_setopt($send_request_pkcs7, CURLOPT_URL, $url);
        curl_setopt($send_request_pkcs7, CURLOPT_POST, 1);
        curl_setopt($send_request_pkcs7, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLVERSION, "CURL_SSLVERSION_TLSv1_2");
        curl_setopt($send_request_pkcs7, CURLOPT_SSLKEYPASSWD, $pass);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLKEY, $key_path);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLCERT, $cer_path);
        curl_setopt($send_request_pkcs7, CURLOPT_HTTPHEADER, array("Content-type: application/pkcs7-mime"));
        curl_setopt($send_request_pkcs7, CURLOPT_POSTFIELDS, $execResult);
        curl_setopt($send_request_pkcs7, CURLOPT_RETURNTRANSFER, true);

        $rezult_pkcs7_request = curl_exec($send_request_pkcs7);
        $info = curl_getinfo($send_request_pkcs7);
        curl_close($send_request_pkcs7);

//        \A::p($rezult_pkcs7_request);
//        exit;

        $descriptorspec = array(
            0 => array("pipe", "r"),
            1 => array("pipe", "w"),
            2 => array("pipe", "w"));

        $process = proc_open('openssl smime -verify -noverify -inform PEM -nointern -certfile ' . $ymcertificate . ' -CAfile ' . $ymcertificate, $descriptorspec, $pipes);

        if (is_resource($process)) {
            fwrite($pipes[0], $rezult_pkcs7_request);
            fclose($pipes[0]);
            $content = stream_get_contents($pipes[1]);
            $execErrors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);

            $resCode = proc_close($process);

            if ($resCode != 0) {
                if ($resCode == 2 || $resCode == 4) {
                    $output = "Failed with code $resCode : $execErrors.";
                } else {
                    $output = 'OpenSSL call failed:' . $resCode . '\n' . $content;
                }
            } else {
                $output = $content;
            }
        } else {
            $output = 'failed no resourse';
        }

        $resp_xml = $output;

//        \A::p($resp_xml);
//        exit;

        $result_data = simplexml_load_string($resp_xml);
        if ( !$result_data ) {
            return [
                'error'=>'error failed simplexml_load_string',
            ];
        }
        $attributes_xml = current($result_data->attributes());

        return [
            'ya_status'=>$attributes_xml['status'],
            'ya_data'=>serialize($attributes_xml),
        ];
    }

    public static function custom($phone, $sum, $order_id, $desc)
    {
        $pass = '4mb3RkHkD9NvMMfRULv3';
        $cer_path = PATH_DATA.'205086.cer';
        $key_path = PATH_DATA.'private.key';
        $ymcertificate = PATH_DATA.'new_key_cer_YooMoney_deposit_response_verify_with_all_chain.cer';

        $agent_id = '205086'; // номер в яндекс

        $date1 = date('Y-m-d\TH:i:s');
        $date2 = '03:00';

        $payment_number = $phone;
        $amount = $sum.'.00'; //сумма платежа
        $currency = '643'; // код валюты 10643 - тестовая валюта, 643 - рос.рубли

//        $url = 'https://calypso.yamoney.ru:9094/webservice/deposition/api/makeDeposition';
        $url = 'https://payouts.yookassa.ru:9094/webservice/deposition/api/makeDeposition';

        $xml_str = <<<XML
<?xml version='1.0' encoding='UTF-8'?>
            <makeDepositionRequest agentId='$agent_id'
                       clientOrderId='$order_id'
                       requestDT='$date1+$date2' 
                       dstAccount='$payment_number'
                       amount='$amount'
                       currency='$currency'
                       contract='$desc'><paymentParams>
                           <pof_offerAccepted>1</pof_offerAccepted>
         </paymentParams></makeDepositionRequest>
        
XML;

        $descriptorspec = array(
            0 => array("pipe", "r"),
            1 => array("pipe", "w"),
            2 => array("pipe", "w"));

        $process = proc_open('export RANDFILE=".rnd"; openssl smime -sign -signer ' . $cer_path . ' -inkey ' . $key_path . ' -nochain -nocerts -outform PEM -nodetach -passin pass:"'.$pass.'"', $descriptorspec, $pipes);

        if (is_resource($process)) {
            fwrite($pipes[0], $xml_str);
            fclose($pipes[0]);
            $execResult = stream_get_contents($pipes[1]);
            $execErrors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            $return_value = proc_close($process);
            if ($return_value == 0) {
                $input = $execResult;
            } else {
                $input = "Ошибка во время формирования закрытого пакета: {$execErrors}.";
            }
        } else {
            $input = 'failed no resourse';
        }

        $execResult = $input;

//Отправляем зашифрованный запрос
        $send_request_pkcs7 = curl_init();
        curl_setopt($send_request_pkcs7, CURLOPT_URL, $url);
        curl_setopt($send_request_pkcs7, CURLOPT_POST, 1);
        curl_setopt($send_request_pkcs7, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLVERSION, "CURL_SSLVERSION_TLSv1_2");
        curl_setopt($send_request_pkcs7, CURLOPT_SSLKEYPASSWD, $pass);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLKEY, $key_path);
        curl_setopt($send_request_pkcs7, CURLOPT_SSLCERT, $cer_path);
        curl_setopt($send_request_pkcs7, CURLOPT_HTTPHEADER, array("Content-type: application/pkcs7-mime"));
        curl_setopt($send_request_pkcs7, CURLOPT_POSTFIELDS, $execResult);
        curl_setopt($send_request_pkcs7, CURLOPT_RETURNTRANSFER, true);

        $rezult_pkcs7_request = curl_exec($send_request_pkcs7);
        $info = curl_getinfo($send_request_pkcs7);
        curl_close($send_request_pkcs7);

        $descriptorspec = array(
            0 => array("pipe", "r"),
            1 => array("pipe", "w"),
            2 => array("pipe", "w"));

        $process = proc_open('openssl smime -verify -noverify -inform PEM -nointern -certfile ' . $ymcertificate . ' -CAfile ' . $ymcertificate, $descriptorspec, $pipes);

        if (is_resource($process)) {
            fwrite($pipes[0], $rezult_pkcs7_request);
            fclose($pipes[0]);
            $content = stream_get_contents($pipes[1]);
            $execErrors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);

            $resCode = proc_close($process);

            if ($resCode != 0) {
                if ($resCode == 2 || $resCode == 4) {
                    $output = "Failed with code $resCode : $execErrors.";
                } else {
                    $output = 'OpenSSL call failed:' . $resCode . '\n' . $content;
                }
            } else {
                $output = $content;
            }
        } else {
            $output = 'failed no resourse';
        }

        $resp_xml = $output;

        Log::create('yandex', [
            'output',
            $order_id,
            $xml_str,
            $resp_xml,
        ]);

        $result_data = simplexml_load_string($resp_xml);

        if ( !$result_data ) {
            Log::create('yandexError_dixy', [
                'error failed simplexml_load_string',
                $order_id,
            ]);
            return [
                'error'=>'error failed simplexml_load_string',
            ];
        }
        $attributes_xml = current($result_data->attributes());

        return [
            'ya_status'=>$attributes_xml['status'],
            'ya_data'=>serialize($attributes_xml),
        ];
    }
}
