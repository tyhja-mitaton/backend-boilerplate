<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\widgets\ActiveForm;

class ReasonRejectingCheck extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS;

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_RECEIPTS;

    /**
     * @inheritDoc
     */
    public function getLabelAttribute(): string|null
    {
        return 'ПРИЧИНЫ ОТКЛОНЕНИЯ ЧЕКОВ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return $subAttribute;
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'reason_rejecting_check';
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
                    $query = Receipt::find()
                        ->where(['reject_reason' => $item, 'status' => Receipt::STATUS_REJECTED])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->count());
                }
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())
            ->checkboxList($report->getRejectsList(), ['multiple' => true]);
    }
}