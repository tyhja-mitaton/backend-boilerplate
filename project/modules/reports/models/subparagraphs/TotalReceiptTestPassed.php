<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class TotalReceiptTestPassed extends AbstractSubParagraph
{
    public static ?string $groupAttributeInReport = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $groupAttributeInForm = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Количество пользователей которые прошли тест и зарегистрировали чек';
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'total_receipt_test_passed';
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'default', 'value' => false],
            [self::getAttribute(), 'boolean'],
        ];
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
            $query = Receipt::find()->joinWith('profile')
                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                ->andWhere(['profile.is_test_passed' => 1])
                ->groupBy('profile_id')->having('count(*) >= 1');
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
}