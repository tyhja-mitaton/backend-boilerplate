<?php

namespace app\modules\reports\models\subparagraphs;

use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use yii\web\ServerErrorHttpException;
use yii\widgets\ActiveForm;

class NumberParticipantsRegisteredReceipt extends AbstractSubParagraph
{

    public static ?string $GROUP_ATTRIBUTE_IN_FORM = self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS;

    public static ?string $GROUP_ATTRIBUTE_IN_REPORT = self::TYPE_GROUP_REPORT_PARTICIPANTS;

    /**
     * @inheritDoc
     */
    public static function getLabelAttribute(): string|null
    {
        return 'КОЛИЧЕСТВО УЧАСТНИКОВ, ЗАРЕГИСТРИРОВАВШИХ N ЧЕКОВ';
    }

    /**
     * @inheritDoc
     */
    public function getLabelSubAttribute(string $subAttribute): string|null
    {
        return 'Кол-во участников зарегистрировавших ' . $subAttribute . ' чек';
    }

    /**
     * @inheritDoc
     */
    public static function getAttribute(): string
    {
        return 'number_participants_registered_receipt';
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
                $operator = '=';
                if (preg_match('/^(>=|<=|>|<)(\d+)$/', $part, $matches)) {
                    $operator = $matches[1];
                    $number = (int)$matches[2];
                } elseif (preg_match('/^\d+$/', $part)) {
                    $number = (int)$part;
                } else {
                    throw new ServerErrorHttpException("Некорректное значение: $part в строке $value");
                }
                $model = $this->getReportContent($startDateTime, $endDateTime, $part);
                if ($model) {
                    $query = Receipt::find()
                        ->select('profile_id')
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->groupBy('profile_id')->having('count(*)  ' . $operator . $number);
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
    public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed
    {
        return $form->field($report, self::getAttribute())->textInput(['placeholder' => '>3,<=10,5'])
            ->hint('Введите числа, разделенные запятыми, с опциональными операторами >, <, >=, <= перед числами (например, 1,>3,<=10,5)');
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(): array
    {
        return [
            [self::getAttribute(), 'string'],
            [
                self::getAttribute(),
                'match', 'pattern' => '/^(>=|<=|>|<)?\d+(,(>=|<=|>|<)?\d+)*$/',
                'message' => 'Введите числа, разделенные запятыми, с опциональными операторами >, <, >=, <= перед числами (например, >3,<=10,5)'
            ]
        ];
    }
}