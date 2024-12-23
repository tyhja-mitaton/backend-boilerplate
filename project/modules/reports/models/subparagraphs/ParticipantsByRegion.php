<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use yii\widgets\ActiveForm;

class ParticipantsByRegion extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'КОЛИЧЕСТВО УЧАСТНИКОВ ПО РЕГИОНАМ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return $this->getLabelReceiptParticipantsByRegion($subAttribute);
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        return $this->getRowReceiptParticipantByRegion($startDateTime, $endDateTime);
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        $this->receiptParticipantByRegion($startDateTime, $endDateTime);
    }

    /**
     * @inheritDoc
     */
    public static function getFieldForm(ActiveForm $form, ReportForm $report): \yii\widgets\ActiveField
    {
        return $form->field($report, self::getAttribute())->checkbox();
    }


    public static function getAttribute(): string
    {
        return 'participants_by_region';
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
}