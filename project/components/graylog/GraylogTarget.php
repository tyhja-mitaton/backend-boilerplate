<?php
namespace app\components\graylog;

use app\modules\profiles\models\Profile;
use Exception;
use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\VarDumper;
use yii\log\Logger;
use yii\log\Target;
use app\components\graylog\jobs\GraylogJob;

class GraylogTarget extends Target
{

    /**
     * @var array default additional fields
     */
    public $additionalFields = [];

    /**
     * @var boolean whether to add authenticated user|profile ID
     */
    public $addIdentityID = true;

    /**
     * @var boolean whether to log context/ Add
     */
    public $shouldLogContext = true;

    /** @var null|string */
    public $source = null;

    public $queue = null;

    /** @var array  */
    public $transport = [];

    /** @var string  */
    public $authType = 'Bearer';


    /**
     * @inheritdoc
     */
    public function collect($messages, $final): void
    {
        $this->messages = array_merge($this->messages, static::filterMessages($messages, $this->getLevels(), $this->categories, $this->except));
        $count = count($this->messages);
        if ($count > 0 && ($final || $this->exportInterval > 0 && $count >= $this->exportInterval)) {
            if (($context = $this->getContextMessage()) !== '' && $this->shouldLogContext) {
                $this->messages[] = [$context, Logger::LEVEL_INFO, 'application', YII_BEGIN_TIME, [], 0];
            }
            $oldExportInterval = $this->exportInterval;
            $this->exportInterval = 0;
            $this->export();
            $this->exportInterval = $oldExportInterval;

            $this->messages = [];
        }
    }

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function export(): void
    {
        foreach ($this->messages as $message) {
            list($text, $level, $category, $timestamp) = $message;
            $targetMessage = new GraylogMessage([
                'level' => GrayLogger::getNameByYiiLevelInt($level),
                'level_name' => $this->mapLogCustomLevel($level, $category),
                'timestamp' => $timestamp]);

            if (is_array($text) && isset($text['additional']['replace_category'])) {
                $targetMessage->category = $text['additional']['replace_category'];
                unset($text['additional']['replace_category']);
            } else {
                $targetMessage->category = $category;
            }

            if (is_string($text)) {
                $targetMessage->setShortMessage($text);
            } elseif ($text instanceof \Throwable) {
                $this->fillMessageWithExceptionData($targetMessage, $text);
            } else {
                $this->fillMessageWithArrayData($targetMessage, $text);
            }

            if (isset($message[4]) && is_array($message[4])) {
                $this->fillMessageWithStackTrace($targetMessage, $message[4]);
            }
            if ($this->addIdentityID) {
                $this->addUserProfileID($targetMessage);
            }
            if ($this->additionalFields && is_array($this->additionalFields)) {
                $this->fillMessageWithAdditionalFields($targetMessage, $this->additionalFields);
            }

            if ($this->queue) {
                $this->pushQueue($targetMessage);
            } else {
                $this->push($targetMessage);
            }
        }
    }

    /**
     * @param $yiiLevel
     * @param $category
     * @return string
     * @throws Exception
     */
    private function mapLogCustomLevel($yiiLevel, $category): string
    {
        if ($category === 'api' || $category === 'action') {
            return $category;
        }
        return GrayLogger::getNameByYiiLevelInt($yiiLevel);
    }

    /**
     * @param GraylogMessage $message
     * @param \Throwable $exception
     * @return void
     */
    private function fillMessageWithExceptionData(GraylogMessage $message, \Throwable $exception): void
    {
        $message->setShortMessage('Exception ' . get_class($exception) . ': ' . $exception->getMessage());
        $message->setFullMessage((string)$exception);
        $message->setLine($exception->getLine());
        $message->setFile($exception->getFile());
    }

    /**
     * @param GraylogMessage $message
     * @param array $array
     * @return void
     */
    private function fillMessageWithArrayData(GraylogMessage $message, array $array): void
    {
        $short = ArrayHelper::remove($array, 'short');
        $full = ArrayHelper::remove($array, 'full');
        $additional = ArrayHelper::remove($array, 'additional');

        if ($short !== null) {
            $message->setShortMessage($short);
            $message->setFullMessage(VarDumper::dumpAsString($array));
        } else {
            $message->setShortMessage(VarDumper::dumpAsString($array));
        }

        if ($full !== null) {
            $message->setFullMessage(VarDumper::dumpAsString($full));
        }

        if (is_array($additional)) {
            foreach ($additional as $key => $val) {
                if (is_string($key)) {
                    if (!is_string($val)) {
                        $val = VarDumper::dumpAsString($val);
                    }
                    $message->setAdditional($key, $val);
                }
            }
        }
    }

    /**
     * @param GraylogMessage $message
     * @param array $stacktrace
     * @return void
     */
    private function fillMessageWithStackTrace(GraylogMessage $message, array $stacktrace): void
    {
        $traces = [];
        foreach ($stacktrace as $index => $trace) {
            $traces[] = "{$trace['file']}:{$trace['line']}";
            if ($index === 0) {
                $message->setFile($trace['file']);
                $message->setLine($trace['line']);
            }
        }
        $message->setAdditional('trace', implode("\n", $traces));
    }

    /**
     * Add any additional fields the user specifies
     * @param GraylogMessage $message
     * @param array $additionalFields
     * @return void
     */
    private function fillMessageWithAdditionalFields(GraylogMessage $message, array $additionalFields): void
    {
        foreach ($additionalFields as $key => $value) {
            if (is_string($key) && !empty($key)) {
                if (is_callable($value)) {
                    $value = call_user_func($value, Yii::$app);
                }
                if (!is_string($value) && !empty($value)) {
                    $value = VarDumper::dumpAsString($value);
                }
                if (empty($value)) {
                    continue;
                }
                $message->setAdditional($key, $value);
            }
        }
    }

    private function push(GraylogMessage $message): void
    {
        $service = new GraylogService($message, [
            'transport' => $this->transport,
            'source' => $this->source,
        ]);
        $service->push();
    }

    /**
     * @param GraylogMessage $message
     * @return void
     */
    private function pushQueue(GraylogMessage $message): void
    {
        Yii::$app->get($this->queue)->push(new GraylogJob([
            'source' => $this->source,
            'transport' => $this->transport,
            'message' => $message->toArray(),
        ]));
    }

    /**
     * @param GraylogMessage $targetMessage
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    private function addUserProfileID(GraylogMessage $targetMessage): void
    {
        $token = $this->getAuthToken();
        if ((Yii::$app->has('user')) && ($user = Yii::$app->get('user')) && ($identity = $user->getIdentity(false))) {
            $this->setIdentityId($targetMessage, $identity);
        } elseif (!empty($token)) {
            $profile = Profile::findIdentityByAccessToken($token);
            if ($profile) {
                $this->setIdentityId($targetMessage, $profile);
            }
        }
        $this->setAuthToken($targetMessage, $token);
    }

    /**
     * @param GraylogMessage $targetMessage
     * @param \yii\web\IdentityInterface $identity
     * @return void
     */
    private function setIdentityId(GraylogMessage $targetMessage, \yii\web\IdentityInterface $identity): void
    {
        if ($identity instanceof Profile) {
            $targetMessage->setAdditional('profile', $identity->id);
        } else {
            $targetMessage->setAdditional('user', $identity->id);
        }
    }

    /**
     * @return string|null
     */
    private function getAuthToken(): string|null
    {
        $authToken = Yii::$app->request->headers->get('Authorization');
        $token = null;
        if (!empty($authToken)) {
            $token = match ($this->authType) {
                'Bearer' => substr($authToken, 7),
                'Basic' => substr($authToken, 6),
                default => $authToken,
            };
        }
        return $token;
    }

    /**
     * @param GraylogMessage $targetMessage
     * @param string|null $token
     * @return void
     */
    private function setAuthToken(GraylogMessage $targetMessage, ?string $token): void
    {
        if (!empty($token)) {
            $targetMessage->setAdditional('auth_type', $this->authType);
            $targetMessage->setAdditional('auth_token', $token);
        }
    }

}