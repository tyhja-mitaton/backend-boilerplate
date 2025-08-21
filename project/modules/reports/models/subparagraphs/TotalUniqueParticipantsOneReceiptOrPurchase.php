<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class TotalUniqueParticipantsOneReceiptOrPurchase extends AbstractSubParagraph
{

    public static ?string $groupAttributeInReport = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $groupAttributeInForm = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Кол-во участников, зарегистрировавшие чеки/заказы';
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
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        $model = $this->getReportContent($startDateTime, $endDateTime);
        if ($model) {
            $query = Profile::find()
                ->joinWith('receipts receipt')
                ->joinWith('purchases purchase')
                ->where('receipt.id IS NOT NULL')
                ->orWhere('purchase.id IS NOT NULL')
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->groupBy('profile.id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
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
    public static function getAttribute(): string
    {
        return 'total_unique_participants_1_receipt_or_purchase';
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