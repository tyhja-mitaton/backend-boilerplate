<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\bots\models\BotTelegram;
use app\modules\profiles\models\Profile;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class ParticipantsStartBot extends AbstractSubParagraph
{

    public static ?string $groupAttributeInReport = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    public static ?string $groupAttributeInForm = self::TYPE_GROUP_FORM_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Кол-во участников, которые перешли в чат-бот';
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
    public static function getAttribute(): string
    {
        return 'participants_start_bot';
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        $model = $this->getReportContent($startDateTime, $endDateTime);
        if ($model) {
            $query = Profile::find()
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime]);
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
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'boolean'],
            [self::getAttribute(), 'default', 'value' => false]
        ];
    }
}