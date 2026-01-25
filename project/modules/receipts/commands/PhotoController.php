<?php

namespace app\modules\receipts\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Работа с фото чеков
 * */
class PhotoController extends Controller
{

    /**
     * Выгрузка фото в CDN
     */
    public function actionUploadCdn()
    {
        /** @var \app\components\S3Storage $s3 */
        $s3 = \Yii::$app->s3;

        // Проверим, доступен ли S3
        try {
            $s3->listBuckets();
        } catch (\Throwable $e) {
            \Yii::error('S3 недоступен: ' . $e->getMessage(), __METHOD__);
            $this->stdout("S3 недоступен: " . $e->getMessage() . "\n");
            return ExitCode::UNAVAILABLE;
        }

        $dir = \Yii::getAlias('@app/html/uploads/receipt/');
        if (!is_dir($dir)) {
            \Yii::error('Папка не найдена: ' . $dir, __METHOD__);
            $this->stdout("Папка не найдена: " . $dir . "\n");
            return ExitCode::TEMPFAIL;
        }

        $files = scandir($dir);
        if (empty($files)) {
            $this->stdout("Директория пуста. Файлы не найдены\n");
            return ExitCode::OK;
        }


        $key = 'upload-receipts_s3';
        if (!Yii::$app->mutex->acquire($key, 0)) {
            $this->stdout("Процесс уже запущен\n");
            return ExitCode::OK;
        }
        $successCountUpload = 0;
        $errorCountUpload = 0;
        $totalCountFiles = 0;
        $skipCountFiles = 0;
        try {
            foreach ($files as $file) {
                if (strlen($file) > 2 && $file != '.gitignore') {
                    $totalCountFiles++;
                    $localPath = $dir . $file;

                    if (!is_file($localPath)) {
                        continue;
                    }

                    $minAgeSec = 60;
                    $age = time() - @filemtime($localPath);
                    if ($age < $minAgeSec) {
                        $this->stdout("Пропуск (меньше 1 минуты): {$file}\n");
                        $skipCountFiles++;
                        continue;
                    }

                    if ($s3->upload($localPath, $file)) {
                         if ($s3->exists($file)) {
                             $successCountUpload++;
                             @unlink($dir . $file);
                         } else {
                             $errorCountUpload++;
                             Yii::warning("Файл не найден в S3 после выгрузки: {$file}", __METHOD__);
                         }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Yii::error($e);
        } finally {
            \Yii::$app->mutex->release($key);
        }

        if ($totalCountFiles === 0) {
            $this->stdout("Нет файлов для выгрузки!\n");
        } else {
            $this->stdout("Всего файлов в директории: $totalCountFiles. Успешно выгружено: $successCountUpload." .
                " Ошибок: $errorCountUpload. Пропущено (создано не более 1 минут назад): $skipCountFiles");
        }

        return ExitCode::OK;

    }


}
