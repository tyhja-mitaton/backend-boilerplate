<?php
/**
 * Bitrix Framework
 * @package bitrix
 * @subpackage main
 * @copyright 2001-2020 Bitrix
 */

namespace app\components\helpers;

use app\components\Log;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

class MyHelper
{
    /**
     * @param $array
     * @param $key
     * @return mixed|null
     */
    public static function arrayValueNullIfNotExists($array, $key): mixed
    {
        return ArrayHelper::keyExists($key, $array) ? $array[$key] : null;
    }

    public static function onlyNumber($str)
    {
        if ( !$str ) {
            return null;
        }
        return preg_replace('/\D+/', '', $str);
    }

    public static function generateGuid(): string
    {
        //mt_srand(microtime() * 10000);
        $charid = md5(uniqid(mt_rand(), true));

        return substr($charid, 0, 8) . '-' .
            substr($charid, 8, 4) . '-' .
            substr($charid, 12, 4) . '-' .
            substr($charid, 16, 4) . '-' .
            substr($charid, 20, 12);
    }

    public static function BarcodeProcess($fileName)
    {
        $res = self::curl('https://mj.tw0.ru/api/qr?img=' . $fileName, null, [
            'timeout' => 10,
        ]);

        if (!ArrayHelper::keyExists('result', $res) || !$res['result']){
            return false;
        }

        $res2 = Json::decode($res['result']);

        if (ArrayHelper::keyExists('data', $res2) && strlen($res2['data']) > 0) {
            return $res2['data'];
        }

        return false;
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function curl($url, $data = null, $params = [
        'cookie' => false,
        'json' => false,
        'header' => false,
        'proxy' => false,
        'referer' => false,
        'origin' => false,
        'headers' => [],
        'post' => false,
        'timeout' => 10,
        'generateAgent' => false,
        'asBody' => false,
        'sslversion' => false,
        'method' => false,
    ])
    {
        $ch = curl_init($url);

        if ($data || (ArrayHelper::keyExists('post', $params) && $params['post'])) {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, (!ArrayHelper::keyExists('asBody', $params)) ? ((ArrayHelper::keyExists('json', $params) && $params['json']) ? json_encode($data) : http_build_query($data)) : $data);
            }
        }
        if (ArrayHelper::keyExists('method', $params) && $params['method']) {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $params['method']);
        }
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        if (ArrayHelper::keyExists('header', $params) && $params['header']){
            curl_setopt($ch, CURLOPT_HEADER, $params['header']);
        }
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        if (ArrayHelper::keyExists('sslversion', $params) && $params['sslversion']) {
            curl_setopt($ch, CURLOPT_SSLVERSION, 3);
        }

        if (ArrayHelper::keyExists('timeout', $params) && $params['timeout']) {
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $params['timeout']);
            curl_setopt($ch, CURLOPT_TIMEOUT, $params['timeout']);
        }

        $headers = ArrayHelper::keyExists('headers', $params) && $params['headers'] ? $params['headers'] : [];

        if (ArrayHelper::keyExists('json', $params) && $params['json']) {
            $headers[] = 'Content-Type: application/json';
//            $headers[] = 'x-requested-with: XMLHttpRequest';
        }

        if (ArrayHelper::keyExists('origin', $params) && $params['origin']) {
            $headers[] = 'origin: ' . $params['origin'];
        }

        if (ArrayHelper::keyExists('cookie', $params) && $params['cookie']) {
            curl_setopt($ch, CURLOPT_COOKIE, $params['cookie']);
        }

        if (ArrayHelper::keyExists('referer', $params) && $params['referer']) {
            curl_setopt($ch, CURLOPT_REFERER, $params['referer']);
        }

        if (is_array($headers) && count($headers) > 0) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        if (ArrayHelper::keyExists('header', $params) && $params['header']) {
            $_headers = [];
            curl_setopt($ch, CURLOPT_HEADERFUNCTION,
                function ($curl, $header) use (&$_headers) {
                    $len = strlen($header);
                    $header = explode(':', $header, 2);
                    if (count($header) < 2) // ignore invalid headers
                        return $len;

                    $_headers[strtolower(trim($header[0]))][] = trim($header[1]);

                    return $len;
                }
            );
        }

        $result = curl_exec($ch);
        $info = curl_getinfo($ch);
        $error = null;
        if (curl_errno($ch)) {
            $error = curl_error($ch);
        }

        if (ArrayHelper::keyExists('header', $params) && $params['header']) {
            $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $header = mb_substr($result, 0, $header_size);
            $body = mb_substr($result, $header_size);

            return [
                'info' => $info,
                'result' => $body,
                'headers' => $_headers,
                'error' => $error,
            ];
        }

        return [
            'info' => $info,
            'result' => $result,
            'error' => $error,
        ];
    }

}
