<?php

namespace app\modules\mails\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use Yii;
use yii\behaviors\TimestampBehavior;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;

/**
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $project_key [varchar(255)]
 * @property string $url [varchar(255)]
 * @property int $user_id [int(11)]
 */
class MailWebhook extends ActiveRecord implements YesOrNoInterface
{
    private static array $headers = [
        'X-API-KEY' => '',
        'Content-Type' => 'application/json'
    ];
    private static string $body = <<<STRING
{
  "url": "{STR_REPLACE}",
  "status": "active",
  "event_format": "json_post",
  "delivery_info": 0,
  "single_event": 0,
  "max_parallel": 10,
  "events": {
    "spam_block": [
      "*"
    ],
    "email_status": [
      "delivered",
      "opened",
      "clicked",
      "unsubscribed",
      "soft_bounced",
      "hard_bounced",
      "spam"
    ]
  }
}
STRING;

    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                'value' => function () {
                    return date("Y-m-d H:i:s");
                },
            ],
        ];
    }

    /**
     * @return string
     */
    public static function tableName(): string
    {
        return 'mail_webhook';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }


    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',

        ];
    }


    public static function entityFields(): array
    {
        return [
            "id" => [
                "title" => "ID",
                "type" => "integer",
                "format" => "int64",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }

    public static function createNew($projectKey, $url): void
    {
        self::$headers['X-API-KEY'] = $projectKey;
        self::$body = str_replace('{STR_REPLACE}', $url, self::$body);
        try {
            $client = new Client();
            $request = new Request('POST', Yii::$app->params['uniSender']['webhook'], self::$headers, self::$body);
            $res = $client->sendAsync($request)->wait();
            $webHook = new self();
            $webHook->project_key = $projectKey;
            $webHook->url = $url;
            $webHook->user_id = Yii::$app->user->id;
            $webHook->save();
        } catch (\Exception $exception) {
            Yii::error($exception);
        }
    }

}
