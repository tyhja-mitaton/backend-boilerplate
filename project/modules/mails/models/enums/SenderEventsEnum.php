<?php

namespace app\modules\mails\models\enums;

use app\components\traits\EnumToArray;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;

enum SenderEventsEnum: int
{
    use EnumToArray;

    case SENDER_EVENT_INACTIVE_TODAY = 1;
    case SENDER_EVENT_INACTIVE_THREE_DAYS = 2;
    case SENDER_EVENT_CUSTOM = 3;

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::SENDER_EVENT_INACTIVE_TODAY => 'Рассылка участникам, вошедшим в бот сегодня, но не отправившим чек',
            self::SENDER_EVENT_INACTIVE_THREE_DAYS => 'Рассылка участникам, бездействующим в течении трёх дней',
            self::SENDER_EVENT_CUSTOM => 'Выбор участников для рассылки вручную',
        };
    }

    public function profileIds($ids = []): array
    {
        $threeDaysLeft = (new \DateTime(date('Y-m-d 00:00:00')))->modify('-3 days')->format('Y-m-d 00:00:00');
        return match ($this) {
            self::SENDER_EVENT_INACTIVE_TODAY => Profile::find()
                ->select(['id'])
                ->where(['status' => Profile::STATUS_ACTIVE])
                ->andWhere(['>=', 'created_at', date('Y-m-d 00:00:00')])
                ->andWhere(['NOT IN', 'id', Receipt::find()->select(['profile_id'])->column()])
                ->column(),
            self::SENDER_EVENT_INACTIVE_THREE_DAYS => Profile::find()
                ->select(['id'])
                ->where(['status' => Profile::STATUS_ACTIVE])
                ->andWhere(['>=', 'created_at', $threeDaysLeft])
                ->andWhere(['NOT IN', 'id', Receipt::find()->select(['profile_id'])->andWhere(['>=', 'created_at', $threeDaysLeft])->column()])
                ->column(),
            self::SENDER_EVENT_CUSTOM => $ids,
        };
    }
}
