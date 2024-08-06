<?php

namespace app\components;

use Yii;

class InPayCall extends yii\base\BaseObject
{
    public static $log = true;

    public static $login = 'Zewa202TMA_03';
    public static $pass = 'w5A7HOPhc';
    public static $test = false;

    public static function send($transaction_id, $phone, $code)
    {
        $request_xml = '<' . '?xml version="1.0" encoding="utf-8" ?' . '>
        <request>
               <login>' . self::$login . '</login>
               <password>' . self::$pass . '</password>
               <action>call</action>
                  <params>
                     <transaction_id>' . $transaction_id . '</transaction_id>
                     <msisdn>' . $phone . '</msisdn>
                     <code>'.$code.'</code>
                  </params>
            </request>';
        $url = 'https://ssl.inglobal.ru/flashcall/';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/xml'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 50);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_xml);
        $xml_answer = curl_exec($ch);
        curl_close($ch);
        $xmlObj = simplexml_load_string($xml_answer);
        $result = $xmlObj->result;
        $error = $xmlObj->error;
        $status_call = $xmlObj->status_call;
        //echo(htmlspecialchars($xml_answer));

        self::log([
            $transaction_id,
            $phone,
            $code,
            $xml_answer,
            $result,
            $error,
            $status_call,
        ]);

        return $xmlObj;
    }

    public static function status($transaction_id)
    {
        $request_xml = '<' . '?xml version="1.0" encoding="utf-8" ?' . '>
                        <request>
                        <login>' . self::$login . '</login>
                        <password>' . self::$pass . '</password>
                        <action>get_status</action>
                        <params>
                        <transaction_id>' . $transaction_id . '</transaction_id>
                        </params>
                        </request>';

        $url = 'https://ssl.inglobal.ru/inpay/';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/xml'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 50);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_xml);
        $xml_answer = curl_exec($ch);
        curl_close($ch);

        $xmlObj = simplexml_load_string($xml_answer);

        return $xmlObj;
    }

    public static function balance()
    {
        $request_xml = '<' . '?xml version="1.0" encoding="utf-8" ?' . '>
                        <request>
                        <login>' . self::$login . '</login>
                        <password>' . self::$pass . '</password>
                        <action>get_balance</action>
                        </request>';

        $url = 'https://ssl.inglobal.ru/inpay/';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/xml'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 50);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_xml);
        $xml_answer = curl_exec($ch);
        curl_close($ch);

        $xmlObj = simplexml_load_string($xml_answer);

        return $xmlObj;
    }

    public static function log($val)
    {
        $request = Yii::$app->request;
        $logs_path = Yii::getAlias('@app') . '/runtime/logs/';
        $filesize = @filesize($logs_path . 'inpayCall.txt') / (1024 * 1024);
        if ($filesize > 100) {
            rename($logs_path . 'inpayCall.txt', $logs_path . 'inpayCall_' . time() . '.txt');
        }
        $f = @fopen($logs_path . 'inpayCall.txt', 'a');
        if ($f) {
            fputcsv($f, array_merge([
                'date' => time(),
                'user_id' => Yii::$app->user->id,
                'ip' => $request->userIP,
                'agent' => $request->userAgent,
            ], $val), "\t");
            fclose($f);
        }
    }
}
