<?php

namespace app\commands;

use app\components\DeveloperTG;
use app\extensions\dicr\helper\ArrayHelper;
use app\models\SystemParametr;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileYaVisit;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Longman\TelegramBot\Exception\TelegramException;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Json;

class YaController extends Controller
{
    /**
     * @throws \yii\db\Exception
     */
    public function actionIndex()
    {
        //находим дату которую нужно парсить или парсится
        $dateSP = SystemParametr::findOne(['parametr' => 'yaDate']);
        if ($dateSP && $dateSP->value < date('Y-m-d')) {
            $client = new Client();
            $tg = new DeveloperTG();
            $token = 'Bearer ' . Param::findOne(['param' => 'yaToken'])->value;
            $headers = [
                'Authorization' => $token,
            ];
            $counterId = Param::findOne(['param' => 'yaCounterId'])->value;
            $date = $dateSP->value;
            //находим был ли отправлен на парс дата
            /* @var $requestInSP SystemParametr */
            $requestInSP = SystemParametr::firstOrCreate(['parametr' => 'yaRequest']);
            //если нулл не был отправлен на парс так что отправляем
            if (!$requestInSP->value) {
                $request = new Request('POST', 'https://api-metrika.yandex.net/management/v1/counter/56029951/logrequests?date1=' . $date . '&date2=' . $date . '&fields=ym:s:visitID,ym:s:clientID,ym:s:date,ym:s:isNewUser,ym:s:visitDuration,ym:s:bounce,ym:s:goalsID,ym:s:firstTrafficSource,ym:s:deviceCategory,ym:s:windowClientWidth,ym:s:windowClientHeight&source=visits', $headers);
                try {
                    $res = $client->sendAsync($request)->wait();
                    $requestInSP->updateAttributes(['value' => $res->getBody()]);
                } catch (\Exception|TelegramException $e) {
                    $tg->sendMessage('Ошибка запроса Яндекс: ' . $e->getMessage());
                }
            } else {
                $requestInSPJson = Json::decode($requestInSP->value);
                if (ArrayHelper::keyExists('log_request', $requestInSPJson)) {
                    $requestId = $requestInSPJson['log_request']['request_id'];
                    try {
                        $request = new Request('GET', 'https://api-metrika.yandex.net/management/v1/counter/' . $counterId . '/logrequest/' . $requestId, $headers);
                        /* @var $res Response */
                        $res = $client->sendAsync($request)->wait();
                        if ($res->getStatusCode() === 200) {
                            $requestProcessed = Json::decode($res->getBody());
                            if (is_array($requestProcessed) && ArrayHelper::keyExists('log_request', $requestProcessed) && $requestProcessed['log_request']['status'] === 'processed') {
                                foreach ($requestProcessed['log_request']['parts'] as $part) {
                                    $request = new Request('GET', 'https://api-metrika.yandex.net/management/v1/counter/' . $counterId . '/logrequest/' . $requestId . '/part/' . $part['part_number'] . '/download', $headers);
                                    $res = $client->sendAsync($request)->wait();
                                    $rows = str_getcsv($res->getBody(), PHP_EOL);
                                    foreach ($rows as $row) {
                                        $cols = explode("	", $row);
                                        if ($cols[0] === 'ym:s:visitID') {
                                            continue;
                                        }
                                        $profile = Profile::findOne(['ya_id' => $cols[1]]);
                                        if ($profile) {
                                            /* @var $visit ProfileYaVisit */
                                            $visit = ProfileYaVisit::firstOrNew(['id' => $cols[0]]);
                                            $visit->client_id = $cols[1];
                                            $visit->profile_id = $profile->id;
                                            $visit->ya_date = $cols[2];
                                            $visit->request_id = $requestId;
                                            $visit->ya_is_new_user = $cols[3];
                                            $visit->ya_visit_duration = $cols[4];
                                            $visit->ya_bounce = $cols[5];
                                            $visit->ya_goals_id = $cols[6];
                                            $visit->ya_first_traffic_source = $cols[7];
                                            $visit->ya_device_category = $cols[8];
                                            $visit->ya_window_client_width = $cols[9];
                                            $visit->ya_window_client_height = $cols[10];
                                            $visit->save();
                                            $profile->ya_date = $cols[2];
                                            if ($profile->ya_is_new_user === null) {
                                                $profile->ya_is_new_user = $cols[3];
                                            }
                                            $profile->ya_visit_duration = $cols[4];
                                            $profile->ya_bounce = $cols[5];
                                            $profile->ya_goals_id = $cols[6];
                                            if ($profile->ya_first_traffic_source === null) {
                                                $profile->ya_first_traffic_source = $cols[7];
                                            }
                                            $profile->ya_device_category = $cols[8];
                                            $profile->ya_window_client_width = $cols[9];
                                            $profile->ya_window_client_height = $cols[10];
                                            $profile->detachBehaviors();
                                            $profile->save(false);
                                        }
                                    }
                                }
                                $dateSP->updateAttributes(['value' => date('Y-m-d', strtotime($date) + 90000)]);
                                $requestInSP->updateAttributes(['value' => null]);
                                return ExitCode::OK;
                            }
                        }
                    } catch (\Exception|TelegramException $e) {
                        $tg->sendMessage('Ошибка запроса Яндекс: ' . $e->getMessage());
                    }
                } else {
                    $requestInSP->updateAttributes(['value' => null]);
                }
            }
            return ExitCode::OK;
        }
        return ExitCode::OK;
    }
}
