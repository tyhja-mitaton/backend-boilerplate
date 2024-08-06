<?php

namespace app\components;

use app\modules\params\models\Param;
use yii\helpers\StringHelper;
use yii\helpers\VarDumper;
use yii\log\Logger;

/**
 * Class DbTarget An Enhanced DB Target for Yii2 Log Component.
 *
 * @property double $requestedAt
 */
class DbTarget extends \yii\log\DbTarget
{
    /**
     */
    public function export(): bool
    {
        $tg = new DeveloperTG();
        try {
            parent::export();
            foreach ($this->messages as $message) {
                if ($text = $this->formatMessage($message)) {
                    $tg->sendMessage($text);
                }
            }
        } catch (\Exception $exception) {
            $tg->sendMessage("LOGTARGET: " . $exception->getMessage());
        }
        return true;
    }

    public function formatMessage($message): string
    {
        [$text, $level, $category, $timestamp] = $message;
        if (!is_string($text)) {
            // exceptions may not be serializable if in the call stack somewhere is a Closure
            if ($text instanceof \Exception || $text instanceof \Throwable) {
                $text = (string)$text;
            } else {
                $text = VarDumper::export($text);
            }
        }
        $level = Logger::getLevelName($level);

        if ($level == 'info' || in_array($category, ['yii\web\HttpException:401', 'yii\web\HttpException:404'])) {
            return false;
        }

        $res = 'Категория: ' . $category . "\n";
        $res .= 'Тип: ' . $level . "\n"
            . 'Дата: ' . date('d.m.Y, H:i:s', (int)$timestamp) . "\n"
            . 'Сообщение: <i>' . "\n" . StringHelper::truncate($text, 3000) . '</i>';
        return $res;
    }
}