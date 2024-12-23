<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use yii\web\ServerErrorHttpException;
use yii\widgets\ActiveForm;

class SplitByProducts extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS;

    const SUB_TYPES = [
        'receipts' => 'Чеки',
        'products' => 'Продукты',
        'participants' => 'Участники',
    ];

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'CПЛИТ ПО ПРОДУКТАМ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        $part = str_replace(array_keys(self::SUB_TYPES), '', (string)$subAttribute);
        $type = str_replace($part, '', $subAttribute);
        $key = str_replace('_', '', $part);

        $name = isset(self::SUB_TYPES[$type]) ? '-' . self::SUB_TYPES[$type] : '';
        return (ReceiptPattern::GROUP_MAP[$key] ?? 'Не определенная группа') . $name;
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'split_by_products';
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $result = [];
        if (!empty($value)) {
            foreach ($value as $item) {
                foreach (self::SUB_TYPES as $type => $name) {
                    $subAttribute = $type . '_' . $item;
                    $model = $this->findReportContent($startDateTime, $endDateTime, $subAttribute);
                    $result[$subAttribute] = $model?->value;
                }
            }
        }
        return $result;
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        if (!empty($value)) {
            foreach ($value as $item) {
                foreach (self::SUB_TYPES as $type => $name) {
                    $subAttribute = $type . '_' . $item;
                    $model = $this->getReportContent($startDateTime, $endDateTime, $subAttribute);
                    if ($model) {
                        if ($type === 'receipts') {
                            $query = Receipt::find()
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item]);
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->count();
                        } elseif ($type === 'products') {
                            $query = ReceiptProduct::find()
                                ->alias('product')
                                ->leftJoin('receipt_pattern pattern', 'pattern.id = product.pattern_id')
                                ->leftJoin('receipt receipt', 'receipt.id = product.receipt_id')
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere(['pattern.group' => $item]);
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'receipt.profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->sum('product.quantity');
                        } elseif ($type === 'participants') {
                            $query = Receipt::find()
                                ->select(['receipt.profile_id'])
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item])
                                ->groupBy('receipt.profile_id');
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'receipt.profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->count();
                        } else {
                            throw new ServerErrorHttpException('Unknown type - ' . $type);
                        }
                        $this->saveValue($model, $value);
                    }
                }
            }
        }
    }

    /**
     * @inheritDoc
     */
    public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())->checkboxList(
            ReceiptPattern::GROUP_MAP,
            ['multiple' => true]
        );
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'default', 'value' => []],
            [self::getAttribute(), 'each', 'rule' => ['in', 'range' => array_keys(ReceiptPattern::GROUP_MAP)]]
        ];
    }
}