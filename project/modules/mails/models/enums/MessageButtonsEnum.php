<?php

namespace app\modules\mails\models\enums;

use app\components\traits\EnumHelper;
use app\components\traits\EnumToArray;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;

enum MessageButtonsEnum: int
{
    use EnumToArray;
    use EnumHelper;

    case ADD_RECEIPT = 1;
    case BACK_TO_MAIN_MENU = 2;

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::ADD_RECEIPT => 'Зарегистрировать чек',
            self::BACK_TO_MAIN_MENU => 'Вернуться в меню',
        };
    }

    public function button()
    {
        return match ($this) {
            self::ADD_RECEIPT => [['text' => $this->label(), 'web_app' => ['url' => '{{miniAppUrl}}']]],
            self::BACK_TO_MAIN_MENU => [['text' => $this->label(), 'callback_data' => 'main_menu']],
        };
    }
}
