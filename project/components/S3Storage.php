<?php

namespace app\components;

use Yii;
use Aws\S3\S3Client;
use yii\base\Component;

class S3Storage extends Component
{
    public string $bucket;
    public string $region = 'ru-central1';
    public string $endpoint = 'https://storage.yandexcloud.net';
    public string $key;
    public string $secret;
    public ?string $folder = null;

    private ?S3Client $_client = null;

    protected function getClient(): S3Client
    {
        if ($this->_client === null) {
            $this->_client = new S3Client([
                'version' => 'latest',
                'region' => $this->region,
                'endpoint' => $this->endpoint,
                'credentials' => [
                    'key' => $this->key,
                    'secret' => $this->secret,
                ],
            ]);
        }
        return $this->_client;
    }

    /**
     * Формирует финальный ключ (S3 path)
     */
    protected function buildKey(string $key): string
    {
        $folder = trim((string)$this->folder, '/');
        $key = ltrim($key, '/');
        return $folder ? $folder . '/' . $key : $key;
    }

    public function listBuckets(): \Aws\Result
    {
        return $this->getClient()->listBuckets();
    }

    /**
     * Загрузка файла в S3
     */
    public function upload(string $localPath, string $key, bool $public = true): bool
    {
        $fullKey = $this->buildKey($key);

        try {
            $options = [
                'Bucket' => $this->bucket,
                'Key' => $fullKey,
                'SourceFile' => $localPath,
            ];
            if ($public) {
                $options['ACL'] = 'public-read';
            }

            $this->getClient()->putObject($options);
            return true;
        } catch (\Throwable $e) {
            Yii::error("Ошибка загрузки в S3: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Удаление файла из S3
     */
    public function delete(string $key): bool
    {
        $fullKey = $this->buildKey($key);

        try {
            $this->getClient()->deleteObject([
                'Bucket' => $this->bucket,
                'Key' => $fullKey,
            ]);
            return true;
        } catch (\Throwable $e) {
            Yii::error("Ошибка удаления из S3: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Генерация публичной ссылки
     */
    public function getUrl(string $key): string
    {
        $fullKey = $this->buildKey($key);
        return rtrim($this->endpoint, '/') . '/' . $this->bucket . '/' . ltrim($fullKey, '/');
    }

    public function exists(string $key): bool
    {
        $fullKey = $this->buildKey($key);

        try {
            $this->getClient()->headObject([
                'Bucket' => $this->bucket,
                'Key' => $fullKey,
            ]);
            return true;
        } catch (\Aws\S3\Exception\S3Exception $e) {
            if ($e->getStatusCode() === 404) {
                return false;
            }
            Yii::error("Ошибка проверки существования объекта в S3: " . $e->getMessage(), __METHOD__);
            return false;
        } catch (\Throwable $e) {
            Yii::error("Ошибка при exists() в S3: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

}
