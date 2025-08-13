<?php

namespace app\components\telegram;

use app\extensions\dicr\helper\ArrayHelper;
use DateTimeImmutable;
use Yii;

trait UtilsTrait
{
    /**
     * @param array $body
     * @return array
     * @throws \Exception
     */
    private function contentProcessing(array $body): array
    {
        if (isset($body['text'])) {
            $body['text'] = $this->replaceTemplate($body['text']);
        }

        if (isset($body['buttons'])) {
            foreach ($body['buttons'] as $key1 => $item1) {
                foreach ($item1 as $key2 => $item2) {
                    if (!is_array($item2)) {
                        $body['buttons'][$key1][$key2] = $this->replaceTemplate($item2);
                    } else {
                        foreach ($item2 as $key3 => $value) {
                            if (!is_array($value)) {
                                if (($replace = $this->replaceTemplate($value)) !== false) {
                                    $body['buttons'][$key1][$key2][$key3] = $replace;
                                } else {
                                    unset($body['buttons'][$key1][$key2]);
                                }
                            } else {
                                foreach ($value as $key4 => $value2) {
                                    if (!is_array($value2)) {
                                        if (($replace = $this->replaceTemplate($value2)) !== false) {
                                            $body['buttons'][$key1][$key2][$key3][$key4] = $replace;
                                        } else {
                                            unset($body['buttons'][$key1][$key2]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $body;
    }

    private function replaceTemplate(string $text): false|string
    {
        if (stripos($text, '{{frontendUrl}}') !== false) {
            if (!empty($this->telegram->profile) && !empty($this->frontendUrl)) {
                $urlResult = filter_var($this->telegram->profile->email, FILTER_VALIDATE_EMAIL) && $this->telegram->profile->email_confirm === 'yes' ? 1 : 0;
                $fullFrontUrl = $this->frontendUrl?->value . '?result=' . $urlResult . '&auth_key=' . $this->telegram->profile->authKeyForFront();
                $text = str_replace('{{frontendUrl}}', $fullFrontUrl, $text);
            } else {
                return false;
            }
        }

        if (stripos($text, '{{miniAppUrl}}') !== false) {
            if (!empty($this->telegram->profile) && !empty($this->telegram->miniAppUrl)) {
                $miniAppUrl = $this->telegram->miniAppUrl;
                $text = str_replace('{{miniAppUrl}}', $miniAppUrl, $text);
            } else {
                return false;
            }
        }

        if (stripos($text, '{{receiptMiniAppUrl}}') !== false) {
            if (!empty($this->telegram->profile) && !empty($this->telegram->receiptMiniAppUrl)) {
                $receiptMiniAppUrl = $this->telegram->receiptMiniAppUrl;
                $text = str_replace('{{receiptMiniAppUrl}}', $receiptMiniAppUrl, $text);
                $token = $this->telegram->profile->authKeyForFront();
                $tokenObject = Yii::$app->jwt->getParser()->parse($token);
                if (!$tokenObject || ($tokenObject && $tokenObject->isExpired(new DateTimeImmutable()))) {
                    $this->telegram->profile->auth_key = '';
                }
                $text .= '&token=' . $this->telegram->profile->authKeyForFront();
            } else {
                return false;
            }
        }

        foreach ($this->templates as $template => $value) {
            if (stripos($text, '{{'. $template .'}}') !== false) {
                if (empty($value) && $value !== 0) {
                    return false;
                }
                $text = str_replace('{{'. $template .'}}', $value, $text);
            }

        }

        return is_array($text) ? current($text) : $text;
    }
}