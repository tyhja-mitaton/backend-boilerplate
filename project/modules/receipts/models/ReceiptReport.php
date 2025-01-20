<?php

namespace app\modules\receipts\models;

use app\components\interfaces\ReceiptRegionInterface;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\Search;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @property string $pedigree_sum
 */
class ReceiptReport extends Receipt
{
    use Search;

    public function attributeLabels(): array
    {
        $attributeLabels = parent::attributeLabels();
        foreach (ReceiptPattern::GROUP_MAP as $group) {
            $group = strtolower($group);
            $attributeLabels[$group . '_sum'] = 'Сумма товаров ' . ucfirst($group) . ' в чеке';
            $attributeLabels[$group . '_count'] = 'Количество товаров ' . ucfirst($group) . ' в чеке';
        }
        return $attributeLabels;
    }

    public static function entityFields(): array
    {
        $fields = [
            "id" => [
                "title" => "ID",
                "type" => "integer",
                "format" => "int64",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            "buy_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'profile_id' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'email' => 'like'
                    ],
                    "show" => function ($model, $export = true) {
                        /* @var $model self */
                        return Html::a($model->profile?->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile_id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            'product_names' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = true) {
                    /* @var $model self */
                    $result = '';
                    foreach ($model->products as $product) {
                        /* @var $product ReceiptProduct */
                        $isPattern = (bool)$product->pattern;
                        $patternLink = $isPattern ? '<br>Птн:' . Html::a('(' . $product->pattern->id . ' ' . $product->pattern->groupName . ') ' . $product->pattern->name, Url::toRoute(['/receipts/pattern/view', 'id' => $product->pattern->id]), ['data-pjax' => 0]) : (!$export ? ' <span class="small_btn cr_up_iframe_show btn btn-default btn-sm" data-url="' . Url::to(['//receipts/pattern/create', 'iframe' => 'yes', 'name' => $product->name, 'p_like' => $product->name]) . '">Добавить паттерн</span>' : '');
                        $result .= Html::tag('small', $product->name . ' ' . (string)$product->gtin . ' | к:' . $product->quantity . 'шт. ц:' . round(($product->price) / 100, 2) . '₽ с:' . round(($product->sum) / 100, 2) . '₽' . $patternLink, ['style' => 'white-space: nowrap;' . ($isPattern ? 'color:' . ($product->black == 'yes' ? 'red' : 'green') : '')]) . Html::tag('br');
                    }
                    return Html::tag('div', $result, ['style' => 'max-height: 100px;overflow-y: scroll;padding: 0px;']);
                }
            ],
            'status' => [
                "type" => "array",
                "format" => "select",
                "items" => self::STATUS_MAP,
                "editable" => true
            ],
            'status_at' => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'reject_reason' => [
                "type" => "array",
                "format" => "select",
                "items" => self::REJECT_REASON_MAP,
                "editable" => true
            ],
            'region' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = true) {
                    /* @var $model self */
                    if ($model->region) {
                        return $model->region . ' ' . (ArrayHelper::keyExists($model->region, ReceiptRegionInterface::REGION_MAP) ? ReceiptRegionInterface::REGION_MAP[$model->region] : '');
                    }
                    return $model->region;
                },
                "creatable" => false,
                "updatable" => false
            ],
            'promotional_sum' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = true) {
                    /* @var $model self */
                    $sum = ReceiptProduct::find()
                        ->select('SUM(`sum`)')
                        ->joinWith('pattern pattern')
                        ->where(['not', ['pattern.group' => null]])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($sum) ? '0' : round(($sum) / 100, 2)) . ' ₽';
                },
                "creatable" => false,
                "updatable" => false
            ],
            'promotional_count' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = true) {
                    /* @var $model self */
                    $quantity = ReceiptProduct::find()
                        ->select('SUM(`quantity`)')
                        ->joinWith('pattern pattern')
                        ->where(['not', ['pattern.group' => null]])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($quantity) ? '0' : $quantity) . ' шт.';
                },
                "creatable" => false,
                "updatable" => false
            ],
        ];
        foreach (ReceiptPattern::GROUP_MAP as $groupId => $groupName) {
            $groupName = strtolower($groupName);
            $fields[$groupName . "_sum"] = [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) use ($groupId) {
                    /* @var $model self */
                    $sum = ReceiptProduct::find()
                        ->select('SUM(`sum`)')
                        ->joinWith('pattern pattern')
                        ->where(['pattern.group' => $groupId])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($sum) ? '0' : round(($sum) / 100, 2)) . ' ₽';
                },
            ];
            $fields[$groupName . "_count"] = [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) use ($groupId) {
                    /* @var $model self */
                    $quantity = ReceiptProduct::find()
                        ->select('SUM(`quantity`)')
                        ->joinWith('pattern pattern')
                        ->where(['pattern.group' => $groupId])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($quantity) ? '0' : $quantity) . ' шт.';
                },
            ];
        }
        $fields = ArrayHelper::merge($fields, [
            'tin' => [
                "type" => "integer",
                "creatable" => false,
                "updatable" => false
            ],
            'store' => [
                "type" => "string",
            ],
            'frod' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'frod_desc' => [
                "type" => "string",
            ],
            "updated_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ]);

        return $fields;
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param null[] $limits
     * @param bool $count
     * @param null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws Exception
     */
    public function search(array $params, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        return self::genSearch($this, $params, $limits, $count, $relations);
    }
}