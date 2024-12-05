<?php

namespace app\modules\reports\models;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\Prize;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use yii\helpers\Html;

class ReportForm extends \yii\base\Model
{

    /** Участники акции по регионам
     * @var bool
     */
    public $participants_by_region = false;

    /** Чеки по регионам
     * @var bool
     */
    public $receipt_by_region = false;

    /** ВСЕГО Уникальные участники всей акции (один раз зарегистрировал валидный чек)
     * @var bool
     */
    public $total_unique_participants_1_receipt = false;

    /** ВСЕГО Уникальные участники всей акции
     * @var bool
     */
    public $total_unique_participants = false;

    /** Зарегистрированных участников через сайт
     * @var bool
     */
    public $registered_via_website = false;

    /** Зарегистрированных участников через бот
     * @var bool
     */
    public $registered_via_bot = false;

    /** Всего чеков (принятые+отклонённые)
     * @var bool
     */
    public $total_receipts = false;

    /** Всего чеков (принятые)
     * @var bool
     */
    public $total_receipts_approved = false;

    /** Всего чеков (отклонённые)
     * @var bool
     */
    public $total_receipts_rejected = false;

    /** Кол-во участников сыгравших в игру
     * @var bool
     */
    public $total_played_game = false;

    /** Кол-во участников, которые правильно ответили на вопрос
     * @var bool
     */
    public $total_answered_correctly = false;

    /** РАЗЫГРАНО ПРИЗОВ. Массив призов
     * @var int[]
     */
    public $prizes_given_award = [];

    /**  CПЛИТ ПО ПРОДУКТАМ. Массив продуктов
     * @var array
     */
    public $split_by_products = [];

    /** СПЛИТ ПО ГЕО (топ 10)
     * @var bool
     */
    public $split_geo_top_10 = false;

    /** КОЛИЧЕСТВО ПРОДУКЦИИ В ЧЕКЕ
     * @var string|null
     */
    public $number_products_in_receipts = null;

    /** Количество чеков зарегистрированных участниками
     * @var null
     */
    public $number_participants_registered_receipt = null;

    public $reason_rejecting_check = [];

    public $periods = [];


    public function rules()
    {
        return [
            [
                [
                    'participants_by_region',
                    'receipt_by_region',
                    'total_unique_participants_1_receipt',
                    'total_unique_participants',
                    'registered_via_website',
                    'registered_via_bot',
                    'total_receipts',
                    'total_receipts_approved',
                    'total_receipts_rejected',
                    'total_played_game',
                    'total_answered_correctly',
                    'split_geo_top_10',
                ],
                'boolean',
            ],
            [
                [
                    'participants_by_region',
                    'receipt_by_region',
                    'total_unique_participants_1_receipt',
                    'total_unique_participants',
                    'registered_via_website',
                    'registered_via_bot',
                    'total_receipts',
                    'total_receipts_approved',
                    'total_receipts_rejected',
                    'total_played_game',
                    'total_answered_correctly',
                    'split_geo_top_10',
                ],
                'default',
                'value' => false,
            ],
            [['number_products_in_receipts', 'number_participants_registered_receipt'], 'string'],
            [
                ['number_products_in_receipts'],
                'match', 'pattern' => '/^\d+(,\d+)*$/',
                'message' => 'Введите числа, разделенные запятыми (например, 1,3,6)'
            ],
            [
                ['number_participants_registered_receipt'],
                'match', 'pattern' => '/^(>=|<=|>|<)?\d+(,(>=|<=|>|<)?\d+)*$/',
                'message' => 'Введите числа, разделенные запятыми, с опциональными операторами >, <, >=, <= перед числами (например, >3,<=10,5)'
            ],
            [['periods'], 'validatePeriods'],
            ['periods', 'default', 'value' => []],
            [['prizes_given_award'], 'each', 'rule' => ['in', 'range' => array_keys(Prize::TYPE_MAP)]],
            [['split_by_products'], 'each', 'rule' => ['in', 'range' => array_keys(ReceiptPattern::GROUP_MAP)]],
            [['reason_rejecting_check'], 'each', 'rule' => ['in', 'range' => $this->getRejectsList()]],
        ];
    }

    public function attributeLabels()
    {
        return [
            'participants_by_region' => 'Количество участников по регионам',
            'receipt_by_region' => 'Количество чеков по регионам',
            'total_unique_participants_1_receipt' => 'Количество уникальных участников (один раз зарегистрировал валидный чек)',
            'total_unique_participants' => 'Количество уникальных участники',
            'registered_via_website' => 'Количество зарегистрированных участников через сайт',
            'registered_via_bot' => 'Количество зарегистрированных участников через бот',
            'total_receipts' => 'Количество всего чеков (принятые+отклонённые)',
            'total_receipts_approved' => 'Количество всего чеков (принятые)',
            'total_receipts_rejected' => 'Количество всего чеков (отклонённые)',
            'total_played_game' => 'Количество участников играющих в игру',
            'total_answered_correctly' => 'Количество участников игравшие в игру и ответили на вопрос правильно',
            'prizes_given_award' => 'Количество разыгранных призов',
            'split_by_products' => 'Cплит по продуктам',
            'split_geo_top_10' => 'Cплит по гео (топ 10) (чеки)',
            'number_products_in_receipts' => 'Количество продукции в чеке',
            'reason_rejecting_check' => 'Причины отклонения чеков',
            'number_participants_registered_receipt' => 'Количество участников, зарегистрировавших N чеков',
        ];
    }

    /**
     * @return string[]
     */
    public function getRejectsList(): array
    {
        $rejectList = Receipt::find()->select(['reject_reason'])
            ->andWhere(['status' => Receipt::STATUS_REJECTED])
            ->groupBy('reject_reason')->asArray()->all();

        return ArrayHelper::map($rejectList, 'reject_reason', 'reject_reason');
    }

    /**
     * @return string
     */
    public function getArrayAttributes(): array
    {
        return [
            'participants_by_region' => $this->participants_by_region,
            'receipt_by_region' => $this->receipt_by_region,
            'total_unique_participants_1_receipt' => $this->total_unique_participants_1_receipt,
            'total_unique_participants' => $this->total_unique_participants,
            'registered_via_website' => $this->registered_via_website,
            'registered_via_bot' => $this->registered_via_bot,
            'total_receipts' => $this->total_receipts,
            'total_receipts_approved' => $this->total_receipts_approved,
            'total_receipts_rejected' => $this->total_receipts_rejected,
            'total_played_game' => $this->total_played_game,
            'total_answered_correctly' => $this->total_answered_correctly,
            'prizes_given_award' => $this->prizes_given_award,
            'split_by_products' => $this->split_by_products,
            'split_geo_top_10' => $this->split_geo_top_10,
            'number_products_in_receipts' => $this->number_products_in_receipts,
            'number_participants_registered_receipt' => $this->number_participants_registered_receipt,
            'reason_rejecting_check' => $this->reason_rejecting_check,
        ];
    }

    /**
     * @return array
     */
    public function getNotEmptyAttributes(): array
    {
        $attributes = ['periods' => $this->periods];
        foreach ($this->getArrayAttributes() as $key => $value) {
            if (!empty($value) && $value != '0') {
                $attributes[$key] = $value;
            }
        }
        return $attributes;
    }


    /**
     * @return string
     */
    public function showNotEmpty(): string
    {
        $content = '';
        foreach ($this->getArrayAttributes() as $key => $value) {
            if (!empty($value) && $value != '0') {
                $content .= '-' . ($this->attributeLabels()[$key] ?? $key) . ':<br>';
                if (is_array($value)) {
                    if ($key === 'prizes_given_award') {
                        foreach ($value as $prize) {
                            $content .= '---' . (Prize::TYPE_MAP[$prize] ?? $prize) . '<br>';
                        }
                    } elseif ($key === 'split_by_products') {
                        foreach ($value as $product) {
                            $content .= '---' . (ReceiptPattern::GROUP_MAP[$product] ?? $product) . '<br>';
                        }
                    } elseif ($key === 'reason_rejecting_check') {
                        foreach ($value as $reject) {
                            $content .= '---' . $reject . '<br>';
                        }
                    } else {
                        foreach ($value as $item) {
                            $content .= '---' . Html::encode($item) . '<br>';
                        }
                    }
                } elseif (in_array($key, $this->getBooleanAttributes())) {
                    $content .= '---ДА<br>';
                } else {
                    $content .= '---' . Html::encode($value) . '<br>';
                }
            }
        }
        return $content;
    }

    /**
     * @return string[]
     */
    private function getBooleanAttributes(): array
    {
        return [
            'participants_by_region',
            'receipt_by_region',
            'total_unique_participants_1_receipt',
            'total_unique_participants',
            'registered_via_website',
            'registered_via_bot',
            'total_receipts',
            'total_receipts_approved',
            'total_receipts_rejected',
            'total_played_game',
            'total_answered_correctly',
            'split_geo_top_10',
        ];
    }

    public function validatePeriods()
    {
        if (!empty($this->periods)) {
            foreach ($this->periods as $period) {
                if (!isset($period['start']) || !isset($period['end'])) {
                    $this->addError('periods', 'Период должен содержать начало и конец');
                } else {
                    if (empty($period['start']) || empty($period['end'])) {
                        $this->addError('periods', 'Период должен содержать начало и конец');
                    } else {
                        if (strtotime($period['start']) > strtotime($period['end'])) {
                            $this->addError('periods', 'Начало периода должно быть меньше конца');
                        }
                        if (strtotime($period['start']) == strtotime($period['end'])) {
                            $this->addError('periods', 'Начало периода не может быть равно концу');
                        }
                    }
                }
                //TODO Добавить проверку на уникальность периодов. чтоб нельзя было добавить одинаковые периоды
            }
        }
    }
}