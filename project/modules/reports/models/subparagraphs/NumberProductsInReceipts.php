<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\widgets\ActiveForm;

class NumberProductsInReceipts extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS;

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_RECEIPTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'КОЛИЧЕСТВО ПРОДУКЦИИ В ЧЕКЕ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return $subAttribute . 'шт.';
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'number_products_in_receipts';
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $result = [];
        if (!empty($value)) {
            $numbers = array_map('intval', explode(',', $value));
            foreach ($numbers as $number) {
                $model = $this->findReportContent($startDateTime, $endDateTime, $number);
                $result[$number] = $model?->value;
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
            $numbers = array_map('intval', explode(',', $value));
            foreach ($numbers as $number) {
                $model = $this->getReportContent($startDateTime, $endDateTime, $number);
                if ($model) {
                    $query = Receipt::find()
                        ->alias('r')
                        ->andWhere(['between', 'r.created_at', $startDateTime, $endDateTime])
                        ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                        ->andWhere('(SELECT SUM(product.quantity) FROM receipt_product product WHERE product.receipt_id = r.id AND product.pattern_id IS NOT NULL GROUP BY product.receipt_id) = ' . $number);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'r.profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->count());
                }
            }
        }
    }

    /**
     * @inheritDoc
     */
    public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())->textInput(['placeholder' => '1,3,6'])
            ->hint('Введите числа, разделенные запятыми (например, 1,3,6)');
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [
                self::getAttribute(),
                'match', 'pattern' => '/^\d+(,\d+)*$/',
                'message' => 'Введите числа, разделенные запятыми (например, 1,3,6)'
            ],
            [self::getAttribute(), 'string'],
        ];
    }
}