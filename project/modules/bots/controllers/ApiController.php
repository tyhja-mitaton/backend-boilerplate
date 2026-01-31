<?php

namespace app\modules\bots\controllers;

use app\components\MainApiController;
use app\components\telegram\messages\PrizeNotification;
use app\modules\bots\models\api\Send;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeSpec;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\helpers\Url;
use yii\rest\CreateAction;

/**
 * CRUD actions for Bot model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['send'];

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['optional'] = ['send', 'get-receipts', 'get-prizes'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['send', 'get-receipts', 'get-prizes'],
                        'roles' => ['@'],
                    ],
                ])
            ],
        ]);
    }

    /**
     * @return array[]
     */
    public function actions(): array
    {
        return [
            'send' => [
                'class' => CreateAction::class,
                'modelClass' => Send::class,
            ],
        ];
    }

    /**
     * $prize = [
     *  'prize_id' => $prize->id,
     *  'prize_link' => ('https://' || NULL),
     *  'prize_code' => ($prize->cert->code || NULL),
     *  'prize_img' => ('https://' || NULL),
     *  'prize_name' => $prize->name,
     *  'prize_needInfo' => false,
     *  'desc' => '',
     *  'desc2' => ('Приз получен' || 'Приз ожидает выдачи' || 'Требует заполнения формы Email'),
     * ]
     *
     * return [
     *  'result' => true,
     *  'data' => $prizes
     * ]
     */
    public function actionGetPrizes()
    {
        $prizes = [];
        $profile = Profile::findOne(Yii::$app->user->id);
        foreach ($profile->prizes as $prize) {
            $prizes[] = [
                'prize_id' => $prize->id,
                'prize_link' => $prize->type == PrizeSpec::TYPE_COUPON ? Url::to([Prize::FILE_GUIDE, 't' => time()], 'https') : null,
//                'prize_code' => ($prize->cert->code || NULL),
                'prize_img' => Url::to([PrizeSpec::IMAGES[$prize->type], 't' => time()], 'https'),
                'prize_name' => $prize->data,
                'prize_needInfo' => false,
                'desc' => '',
//                'desc2' => $prize->category == Prize::CATEGORY_GUARANTEED ? 'Приз получен' : 'Приз ожидает выдачи',
            ];
        }
        return [
            'result' => true,
            'data' => $prizes
        ];
    }

    /**
     * $receipt = [
     *  'photos' => [['type'=>'qr', 'data'=>$receipt->qrString], ['type'=>'img', 'data'=>'https://']],
     *  'key' => $receipt->key,
     *  'date_create' => date('d.m.Y H:i', $receipt->date_create),
     *  'status' => [
     *      'type' => ('win' || 'wait' || 'bad' || 'good'),
     *      'text' => ($prize->name || 'На проверке' || 'Отклонён' || 'Принят'),
     *      'rejectReason'=> $receipt->rejectReason,
     *      'prize_id' => $prize->id,
     *      'prize_link' => ('https://' || NULL),
     *      'prize_code' => ($receipt->prize->cert->code || NULL),
     *      'prize_img'=> ('https://' || NULL),
     *      'prize_name' => $receipt->prize->name,
     *      'prize_needInfo' => false,
     *  ]
     * ]
     *
     * return [
     *  'result' => true,
     *  'data' => [
     *      'rows' => $receipts,
     *      'paging' => [
     *          'total' => $receiptCountPage,
     *          'current_page' => $page,
     *      ],
     *  ]
     * ]
 */
    public function actionGetReceipts()
    {
        $params = Yii::$app->request->get();

        $receipts = Receipt::find()->where(['profile_id' => \Yii::$app->user->id])->all();
        $data = [];
        /** @var Receipt $receipt */
        foreach ($receipts as $receipt) {
            $status = match ($receipt->status) {
                Receipt::STATUS_CHEKING => 'wait',
                Receipt::STATUS_APPROVED => 'good',
                Receipt::STATUS_REJECTED => 'bad',
            };
            $statusText = match ($status) {
                'wait' => 'На проверке',
                'good' => 'Принят',
                'bad' => 'Отклонён',
            };
            if (!empty($receipt->prizes)) {
                if (count($receipt->prizes) > 1) {
                    $prize = $receipt->prizes[count($receipt->prizes) - 1];
                } else {
                    $prize = $receipt->prizes[0] ?? null;
                }
                /** @var $prize Prize  */
                if ($prize->id) {
                    $status = [
                        'type' => 'win',
                        'text' => 'Выигравший',
                        'prize_id' => $prize->id,
                        'prize_link' => $prize->type == PrizeSpec::TYPE_COUPON ? Url::to([Prize::FILE_GUIDE, 't' => time()], 'https') : null,
//                        'prize_code' => ($receipt->prize->cert->code || NULL),
                        'prize_img'=> Url::to([PrizeSpec::IMAGES[$prize->type], 't' => time()], 'https'),
                        'prize_name' => PrizeSpec::TYPE_MAP[$prize->type] ?? null,
//                        'prize_needInfo' => false,
                    ];
                }
            } else {
                $status = [
                    'type' => $status,
                    'text' => $statusText,
                ];
                if ($receipt->status == Receipt::STATUS_REJECTED) {
                    $status['rejectReason'] = $receipt->reject_reason;
                }
            }
            $data[] = [
                'photos' => [['type' => 'qr', 'data' => $receipt->qr]],
                'key' => $receipt->id,
                'date_create' => date('d.m.Y H:i', strtotime($receipt->created_at)),
                'status' => $status,
            ];
        }

        $dataProvider = new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => [
                'pageSize' => $params['per-page'],
                'page' => $params['page'] - 1,
            ],
        ]);

        return [
            'result' => true,
            'data' => [
                'rows' => $dataProvider->getModels(),
                'paging' => [
                    'total' => $dataProvider->getCount(),
                    'current_page' => $params['page'],
                ],
            ]
        ];
    }
}
