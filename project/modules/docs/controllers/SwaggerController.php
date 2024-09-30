<?php

namespace app\modules\docs\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\rest\OptionsAction;
use yii\web\Controller;
use yii\web\Response;

class SwaggerController extends Controller
{
    public $layout = 'main-empty';
    /**
     * @return array
     */
    public function actions(): array
    {
        return [
            'options' => [
                'class' => OptionsAction::class,
            ],
        ];
    }

    public function actionIndex(): string
    {
        Yii::$app->response->format = Response::FORMAT_HTML;
        $url = Yii::$app->urlManager->createUrl(['/docs/swagger/api']);
        return $this->render('index', [
            'url' => $url
        ]);
    }

    public function actionApi()
    {
        $json = Json::decode(file_get_contents(__DIR__ . '/../swagger/main.json'));
        $modules = require __DIR__ . '/../../../config/modules.php';
        foreach ($modules as $mod => $module) {
            if (ArrayHelper::keyExists('class', $module) && method_exists($module['class'], 'getApi')) {
                $class = $module['class'];
                $json = ArrayHelper::merge($json, Json::decode($class::getApi()));
            }
        }
        Yii::$app->response->format = Response::FORMAT_JSON;
        return $json;
    }

}
