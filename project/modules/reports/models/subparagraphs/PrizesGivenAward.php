<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeSpec;
use app\modules\reports\models\ReportForm;
use yii\widgets\ActiveForm;

class PrizesGivenAward extends AbstractSubParagraph
{

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'КОЛИЧЕСТВО РАЗЫГРАННЫХ ПРИЗОВ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return PrizeSpec::TYPE_MAP[$subAttribute] ?? 'Не определенный приз';
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'prizes_given_award';
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $result = [];
        if (!empty($value)) {
            foreach ($value as $item) {
                $model = $this->findReportContent($startDateTime, $endDateTime, $item);
                $result[$item] = $model?->value;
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
                $model = $this->getReportContent($startDateTime, $endDateTime, $item);
                if ($model) {
                    $value = Prize::find()
                        ->where(['status' => Prize::STATUS_APPROVED])
                        ->andWhere(['type' => $item])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->count();
                    $this->saveValue($model, $value);
                }
            }
        }
    }

    /**
     * @inheritDoc
     */
    public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())
            ->checkboxList(PrizeSpec::TYPE_MAP, ['multiple' => true]);
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'each', 'rule' => ['in', 'range' => array_keys(PrizeSpec::TYPE_MAP)]],
        ];
    }
}