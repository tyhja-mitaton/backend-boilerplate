<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\profiles\models\Profile;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class PetcoinsByProfile extends AbstractSubParagraph
{
    public static ?string $groupAttributeInReport = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $groupAttributeInForm = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'КОЛИЧЕСТВО ПЕТКОИНОВ';
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'petcoinsByProfile';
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
        return "Telegram ID: $subAttribute";
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $result = [];
        if (!empty($value)) {
            $parts = explode(',', $value);
            foreach ($parts as $part) {
                $model = $this->findReportContent($startDateTime, $endDateTime, $part);
                $result[$part] = $model?->value;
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
            $parts = explode(',', $value);
            foreach ($parts as $part) {
                $model = $this->getReportContent($startDateTime, $endDateTime, $part);
                if ($model) {
                    $query = Profile::find()->where(['telegram_id' => $part])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->sum('petcoin_count'));
                }
            }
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