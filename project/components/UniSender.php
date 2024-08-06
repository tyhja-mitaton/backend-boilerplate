<?php

namespace app\components;

use app\modules\mails\models\Mail;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

class UniSender extends Model
{
    public static bool $log = true;

    /**
     * @param string $template
     * @param bool $return
     * @return mixed
     */
    public static function template(string $template, bool $return = false): mixed
    {
        $templates = Yii::$app->params['uniSender']['templates'];
        if (ArrayHelper::keyExists($template, $templates)) {
            return $return ? $templates[$template] : $templates[$template]['id'];
        }
        return false;
    }

    /**
     * @param string $apiKey
     * @param $email string
     * @param string $template
     * @param $params array
     * @param array $attachments
     * @param int|null $profile_id
     * @param int|null $user_id
     * @param bool $log
     * @return array
     * @throws GuzzleException
     */
    public static function sendMailProjectKey(string $apiKey, string $email, string $template, array $params, array $attachments = [], int $profile_id = null, int $user_id = null, bool $log = true): array
    {
        $template = self::template($template) !== false ? self::template($template) : $template;

        $headers = array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-API-KEY' => $apiKey,
        );

        $client = new Client([
            'base_uri' => 'https://go2.unisender.ru/ru/transactional/api/v1/'
        ]);
        $requestBody = [
            "message" => [
                "recipients" => [['email' => $email]],
                "track_read" => 1,
                "template_id" => $template,
                "global_substitutions" => $params,
                'attachments' => $attachments
            ]
        ];
        try {
            $response = $client->request('POST', 'email/send.json', [
                    'headers' => $headers,
                    'json' => $requestBody,
                ]
            );
            $result = 1;
            $res = $response->getBody()->getContents();
            $json = Json::decode($res);
            $job_id = $json['job_id'];
        } catch (BadResponseException|ConnectException  $e) {
            $result = 0;
            $res = $e->getMessage();
            $job_id = null;
            Yii::error('uniSenderError=' . Json::encode([$e->getMessage(), $e->getCode(), $e->getTraceAsString()]));
        }
        $mail_id = null;
        if (self::$log && $log) {
            $mail = new Mail();
            $mail->load([
                'profile_id' => $profile_id,
                'user_id' => $user_id,
                'project_key' => $apiKey,
                'email' => $email,
                'template' => $template,
                'sent' => $result ? 'yes' : 'no',
                'sent_at' => date('Y-m-d H:i:s'),
                'sent_data' => serialize($res),
                'params' => Json::encode($params),
                'job_id' => $job_id,
            ], '');
            $mail->save(false);
            $mail_id = $mail->id;
        }
        return [
            'sent' => (bool)$result,
            'mail_id' => $mail_id,
            'job_id' => $job_id,
            'response' => $res
        ];
    }

    /**
     * @param $email string
     * @param string $template
     * @param $params array
     * @param array $attachments
     * @param int|null $profile_id
     * @param int|null $user_id
     * @param bool $log
     * @return array
     * @throws GuzzleException
     */

    public static function sendMail(string $email, string $template, array $params, array $attachments = [], int $profile_id = null, int $user_id = null, bool $log = true): array
    {
        $apiKey = Yii::$app->params['uniSender']['apiKeys']['project'];
        return self::sendMailProjectKey($apiKey, $email, $template, $params, $attachments, $profile_id, $user_id, $log);
    }

    /**
     * @param $email string
     * @param $params array
     * @param int|null $user_id
     * @param bool $log
     * @return array
     * @throws GuzzleException
     */
    public static function sendAuthCode(string $email, array $params, int $user_id = null, bool $log = true): array
    {
        $apiKey = Yii::$app->params['uniSender']['apiKeys']['authCode'];
        $template = self::template('authCode');
        $headers = array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-API-KEY' => $apiKey,
        );

        $client = new Client([
            'base_uri' => 'https://go2.unisender.ru/ru/transactional/api/v1/'
        ]);
        $requestBody = [
            "message" => [
                "recipients" => [['email' => $email]],
                "track_read" => 1,
                "template_id" => $template,
                "global_substitutions" => $params,
            ]
        ];
        try {
            $response = $client->request('POST', 'email/send.json', array(
                    'headers' => $headers,
                    'json' => $requestBody,
                )
            );
            $result = 1;
            $res = $response->getBody()->getContents();
            $json = Json::decode($res);
            $job_id = $json['job_id'];
        } catch (BadResponseException|ConnectException  $e) {
            $result = 0;
            $res = $e->getMessage();
            $job_id = null;
            Yii::error('uniSenderError=' . Json::encode([$e->getMessage(), $e->getCode(), $e->getTraceAsString()]));
        }
        $mail_id = null;
        if (self::$log && $log) {
            $mail = new Mail();
            $mail->load([
                'user_id' => $user_id,
                'email' => $email,
                'project_key' => $apiKey,
                'template' => $template,
                'subject' => 'Код авторизации',
                'sent' => $result ? 'yes' : 'no',
                'sent_at' => date('Y-m-d H:i:s'),
                'sent_data' => serialize($res),
                'params' => Json::encode($params),
                'job_id' => $job_id,
            ], '');
            $mail->save(false);
            $mail_id = $mail->id;
        }
        return [
            'sent' => (bool)$result,
            'mail_id' => $mail_id,
            'job_id' => $job_id,
            'response' => $res
        ];
    }

}
