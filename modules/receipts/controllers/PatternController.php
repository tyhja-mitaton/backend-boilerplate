<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\components\helpers\MyHelper;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Exception;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * CRUD actions for Receipt_pattern model.
 */
class PatternController extends CRUDController
{
    public array $words = [
        0 => 'Чеки (Паттерны)', //Список
        1 => 'паттерн', //добавить запись
        2 => 'паттерна', //добавление записи
    ];

    public array $topButtons = [
        'Проверить продукты всех чеков' => 'check-ajax-prepare'
    ];

    public string $model = ReceiptPattern::class;
    public string $indexModel = ReceiptPattern::class;
    public string $createModel = ReceiptPattern::class;
    public string $updateModel = ReceiptPattern::class;
    public string $editableModel = ReceiptPattern::class;
    public string $deleteModel = ReceiptPattern::class;

    public function actionCheck()
    {
        return $this->render('check', ['iframe' => Yii::$app->request->get('iframe')]);
    }

    public function actionCheckAjaxPrepare(): Response
    {
        $result = self::checkAjax();
        Yii::$app->getSession()->setFlash('check', $result + ['url' => 'check-ajax-process']);
        return $this->redirect(['check', 'iframe' => Yii::$app->request->get('iframe')]);
    }

    public function actionCheckAjaxProcess(): array
    {
        $r = Yii::$app->request;
        $result = self::checkAjax([
            'offset' => $r->post('offset'),
            'count' => $r->post('count'),
        ]);
        Yii::$app->response->format = Response::FORMAT_JSON;
        return $result;
    }

    /**
     */
    public function actionCheckAjaxEnd(): Response|\yii\console\Response|string
    {
        Yii::$app->getSession()->setFlash('success', 'Проверка продуктов на паттерны успешно завершено!');
        if (Yii::$app->request->get('iframe')){
            return $this->render('@app/views/crud/_empty');
        }else{
            return $this->redirect(['pattern/index']);
        }
    }

    /**
     * @throws Exception
     * @throws \yii\base\Exception
     */
    public static function checkAjax($data = null): array
    {
        set_time_limit(0);
        $partSize = 1000;      //  уменьшать, если недостаточно памяти
        $stepsByAjax = 2;      //  уменьшать, если недостаточно времени

        if (!$data) {
            $count = ReceiptProduct::find()->count();
            return [
                'offset' => 0,
                'count' => $count,
            ];
        }
        $offset = ArrayHelper::keyExists('offset', $data) ? $data['offset'] : '';
        $count = ArrayHelper::keyExists('count', $data) ? $data['count'] : '';
        $patterns = ReceiptPattern::find()->all();
        for ($i = 0; $i < $stepsByAjax; $i++) {
            $models = ReceiptProduct::find()->limit($partSize)->offset($offset + $i * $partSize)->all();
            if (count($models) === 0) {
                return [
                    'offset' => 'end',
                ];
            }
            foreach ($models as $product){
                foreach ($patterns as $pattern){
                    /* @var $pattern ReceiptPattern */
                    $product->patternCheck($pattern, $pattern->status === ReceiptPattern::STATUS_WHITE ? 'promotional' : 'black');
                }
            }
        }
        $nextOffset = $offset + $i * $partSize;
        if ($nextOffset >= $count) {
            $nextOffset = 'end';
        }

        return [
            'offset' => $nextOffset,
            'count' => $count,
        ];
    }
}
