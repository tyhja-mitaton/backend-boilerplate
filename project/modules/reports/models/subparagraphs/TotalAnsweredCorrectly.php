<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\game\models\Game;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\widgets\ActiveForm;

class TotalAnsweredCorrectly extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_TEST_GAME;

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_TEST_GAME;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Количество участников игравшие в игру и ответили на вопрос правильно';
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
        return 'total_answered_correctly';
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
            $queryAll = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->groupBy(['profile_id']);
            $queryAnswer = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->andWhere(['is_correct_answer' => 0])
                ->groupBy(['profile_id']);
            if ($this->isNeedAddLimitCreateProfile()) {
                $queryAll->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                $queryAnswer->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $allProfiles = $queryAll->column();
            $incorrectAnswerProfiles = $queryAnswer->column();
            $value = count($allProfiles) - count($incorrectAnswerProfiles);
            $this->saveValue($model, $value);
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
            [self::getAttribute(), 'boolean',],
            [self::getAttribute(), 'default', 'value' => false]
        ];
    }
}