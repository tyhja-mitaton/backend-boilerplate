<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\profiles\models\Profile;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\widgets\ActiveForm;

class RegisteredViaWebsite extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Количество зарегистрированных участников через сайт';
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
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['reg_bot' => 'no'])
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
    public static function getFieldForm(ActiveForm $form, ReportForm $report): \yii\widgets\ActiveField
    {
        return $form->field($report, self::getAttribute())->checkbox();
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'registered_via_website';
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