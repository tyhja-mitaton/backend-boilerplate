<?php

namespace app\components;

use Yii;

class SMSC extends yii\base\BaseObject
{
    public static $log = true;

    public static $header = 'CRAVECLUB';
    public static $client = 6;
    public static $password = 'g3ws8KW2xc';

    public static function send($phone, $message)
    {
        $url = 'https://smsc.ru/sys/send.php';

        $fields = "?login=on11ne&psw=I8oKVx0fludBj4j6&phones={$phone}&sender=BREESAL&mes={$message}";

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url . $fields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));

        $result = curl_exec($curl);

        curl_close($curl);
        if (self::$log) {
            self::log($phone, $message, $result, $fields);
        }
        return $result;
    }

    public static function log($phones, $text, $res, $fields)
    {
        $request = Yii::$app->request;
        $logs_path = Yii::getAlias('@app') . '/runtime/logs/';
        $filesize = @filesize($logs_path . 'smsc.txt') / (1024 * 1024);
        if ($filesize > 100) {
            rename($logs_path . 'smsc.txt', $logs_path . 'smsc3_' . time() . '.txt');
        }
        $f = @fopen($logs_path . 'smsc.txt', 'a');
        if ($f) {
            fputcsv($f, [
                'date' => time(),
                'user_id' => Yii::$app->user->id,
                'ip' => $request->userIP,
                'agent' => $request->userAgent,
                'phones' => $phones,
                'text' => $text,
                'fields' => $fields,
                'answer' => $res,
            ], "\t");
            fclose($f);
        }
    }
}
