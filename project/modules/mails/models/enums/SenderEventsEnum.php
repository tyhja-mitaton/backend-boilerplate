<?php

namespace app\modules\mails\models\enums;

use app\components\traits\EnumHelper;
use app\components\traits\EnumToArray;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;

enum SenderEventsEnum: int
{
    use EnumToArray;
    use EnumHelper;

    case SENDER_EVENT_ALL = 1;
    case SENDER_EVENT_INACTIVE_TODAY = 2;
    case SENDER_EVENT_INACTIVE_THREE_DAYS = 3;
    case SENDER_EVENT_CUSTOM = 4;

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::SENDER_EVENT_ALL => 'Рассылка всем участникам',
            self::SENDER_EVENT_INACTIVE_TODAY => 'Рассылка участникам которые зарегистрировались, но не отправили чек',
            self::SENDER_EVENT_INACTIVE_THREE_DAYS => 'Рассылка участникам, бездействующим в течении трёх дней',
            self::SENDER_EVENT_CUSTOM => 'Выбор участников для рассылки вручную',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SENDER_EVENT_ALL => 'primary',
            self::SENDER_EVENT_INACTIVE_TODAY => 'warning',
            self::SENDER_EVENT_INACTIVE_THREE_DAYS => 'danger',
            self::SENDER_EVENT_CUSTOM => 'secondary',
        };
    }

    public function profileIds($ids = []): array
    {
        $threeDaysLeft = (new \DateTime(date('Y-m-d 00:00:00')))->modify('-3 days')->format('Y-m-d 00:00:00');
        return match ($this) {
            self::SENDER_EVENT_ALL => Profile::find()->select(['id'])->column(),
            self::SENDER_EVENT_INACTIVE_TODAY => Profile::find()
                ->select(['id'])
                ->where(['status' => Profile::STATUS_ACTIVE])
                ->andWhere(['NOT IN', 'id', Receipt::find()->select(['profile_id'])->column()])
                ->column(),
            self::SENDER_EVENT_INACTIVE_THREE_DAYS => Profile::find()
                ->select(['id'])
                ->where(['status' => Profile::STATUS_ACTIVE])
                ->andWhere(['NOT IN', 'id', Receipt::find()->select(['profile_id'])->andWhere(['>=', 'created_at', $threeDaysLeft])->column()])
                ->column(),
            self::SENDER_EVENT_CUSTOM => $ids,
        };
    }
}
