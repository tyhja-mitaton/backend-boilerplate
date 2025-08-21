<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\purchase\models\Purchase;
use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class TotalPurchasesChecking extends AbstractSubParagraph
{

    public static ?string $groupAttributeInReport = self::TYPE_GROUP_REPORT_RECEIPTS;

    public static ?string $groupAttributeInForm = self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Количество всего заказов (на проверке)';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return  'total_purchases_checking';
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $model = $this->findReportContent($startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        $model = $this->getReportContent($startDateTime, $endDateTime);
        if ($model) {
            $query = Purchase::find()
                ->where(['is_valid' => null])
                ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
        }
    }

    /**
     * @inheritDoc
     */
    public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())->checkbox();
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'boolean'],
            [self::getAttribute(), 'default', 'value' => false]
        ];
    }
}