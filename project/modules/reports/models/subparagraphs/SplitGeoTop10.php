<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\widgets\ActiveForm;

class SplitGeoTop10 extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_GEO;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'Cплит по гео (топ 10) (чеки)';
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
        return 'split_geo_top_10';
    }

    /**
     * @inheritDoc
     */
    public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null
    {
        $result = [];
        foreach ($this->getGeoTop10ByReceipts() as $geo) {
            $city = $geo['city'];
            $modelAmount = $this->findReportContent($startDateTime, $endDateTime, 'amt-' . $city);
            $modelPercent = $this->findReportContent($startDateTime, $endDateTime, 'pct-' . $city);
            $value = null;
            if ($modelAmount && $modelPercent) {
                $value = $modelAmount->value . '(' . $modelPercent->value . '%)';
            }
            $result[$city] = $value;
        }
        return $result;
    }

    /**
     * @inheritDoc
     */
    public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void
    {
        foreach ($this->getGeoTop10ByReceipts() as $geo) {
            $city = $geo['city'];
            $modelAmount = $this->getReportContent($startDateTime, $endDateTime, 'amt-' . $city);
            $modelPercent = $this->getReportContent($startDateTime, $endDateTime, 'pct-' . $city);
            if ($modelAmount || $modelPercent) {
                $queryCity = Receipt::find()
                    ->where(['status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                    ->andWhere(['city' => $city]);
                $queryTotal = Receipt::find()
                    ->where(['status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
                if ($this->isNeedAddLimitCreateProfile()) {
                    $queryCity->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    $queryTotal->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                }
                $countForCity = $queryCity->count();
                if ($modelAmount) {
                    $this->saveValue($modelAmount, $countForCity);
                }
                if ($modelPercent) {
                    $totalCount = $queryTotal->count();
                    $percentValue = $totalCount == 0 ? 0 : round($countForCity / $totalCount * 100);
                    $this->saveValue($modelPercent, $percentValue);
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

    private function getGeoTop10ByReceipts(): array
    {
        return Receipt::find()
            ->select(['city', 'count(id) as count'])
            ->andWhere(['status' => Receipt::STATUS_APPROVED])
            ->groupBy('city')
            ->orderBy('count desc')
            ->limit(10)
            ->asArray()
            ->all();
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