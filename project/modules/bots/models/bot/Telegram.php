<?php

namespace app\modules\bots\models\bot;

use app\components\DeveloperTG;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\bots\models\BotTelegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Exception\TelegramException;
use Longman\TelegramBot\Request;
use Yii;
use yii\db\Exception;
use yii\helpers\Json;

/**
 * @property-read int $lastType
 * @property string $apiKey
 * @property Profile $profile
 */
class Telegram extends BotTelegram
{
    public Profile $profile;
    public string $apiKey;
    public bool $working;
    public \Longman\TelegramBot\Telegram $telegram;

    /**
     * @throws TelegramException
     */
    public function init(): void
    {
        parent::init();

        $telegramApiKey = Param::findOne(['param' => 'telegramApiKey']);
        if ($telegramApiKey && $telegramApiKey->value) {
            $this->apiKey = $telegramApiKey->value;
            $this->working = true;
            $this->telegram = new \Longman\TelegramBot\Telegram($this->apiKey);
            Request::initialize($this->telegram);
        } else {
            $this->working = false;
        }
    }

    public static array $types = [
        'agree_other_welcome' => [
            'text' => 'Добрый день! Спасибо за интерес к акции!
Поздравьте тех, кто научил важному!📚 С 12 августа по 06 октября 2024 года купите любой продукт бренда КОРКУНОВ®, загрузите сюда чек и участвуйте в розыгрыше  призов!💫
Уточните, Вам есть 18 лет?',
            'buttons' => [
                [['text' => 'Да', 'callback_data' => 'yes']],
                [['text' => 'Нет', 'callback_data' => 'no']],
            ],
        ],
        'agree_other_bad' => [
            'text' => 'В Акции могут принять участие дееспособные совершеннолетние граждане Российской Федерации, проживающие на территории Российской Федерации',
            'buttons' => [
                [['text' => 'Вернуться назад', 'callback_data' => '/start']],
            ],
        ],
        'agree_pd_welcome' => [
            'text' => 'Прежде чем начать, уточните, даете ли Вы согласие на получение рекламной рассылки (в т.ч. в виде смс, электронных писем и/или через социальные сети и мессенджеры)?',
            'buttons' => [
                [['text' => 'Да', 'callback_data' => 'yes']],
                [['text' => 'Нет', 'callback_data' => 'no']],
            ],
        ],
        'agree_rules_welcome' => [
            'text' => '🎁 Для того, чтобы получить возможность участвовать в акции и выиграть ценные призы необходимо согласиться с <a href="https://www.mars.com/privacy-policy-russian">Положением о конфиденциальности</a>, <a href="{{docsLink}}/rules.pdf">Правилами Акции</a>, <a href="{{docsLink}}/user-agreement.pdf">Пользовательским соглашением</a> и дать свое согласие на обработку персональных данных ООО «Марс» и другим компаниям, входящим в группу компаний Mars, Inc. в России.

❓ Остались вопросы? → «Частые вопросы»
👤 Необходима помощь специалиста? → «Обратиться в техническую поддержку»
🖥 Связать чат-бот с личным кабинетом на сайте →  «Перейти в личный кабинет на сайте»',
            'buttons' => [
                [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
                [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'yes']],
                [['text' => 'Ознакомлен и согласен', 'callback_data' => 'yes']],
                [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
            ],
        ],
        'faq_welcome' => [
            'text' => 'Пожалуйста, выберите тему вопроса💫',
            'buttons' => [
                [['text' => 'Другое', 'callback_data' => 'faq_question1']],
            ],
        ],
        'faq_question' => [
            'text' => 'Текст',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'my_receipts' => [
            'text' => 'Список чеков',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'my_reject_receipts' => [
            'text' => 'Список отклоненных чеков',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'my_prizes' => [
            'text' => 'Список призов',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_welcome' => [
            'text' => 'Пожалуйста, напишите свой вопрос 😊
Если Вы попали сюда случайно, можно вернуться на шаг назад или выйти, нажав «Вернуться в меню» 💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_finish' => [
            'text' => 'Ваш вопрос направлен оператору. Обратите внимание: срок ответа может занимать до 24 часов😊.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'main_menu' => [
            'text' => 'Спасибо, что Вы с нами! 📚

Для того, чтобы участвовать в акции,  необходимо загрузить фото чека с любым продуктом КОРКУНОВ® 😊
Напоминаем, период совершения покупок с 12 августа 2024 года по 6 октября 2024 года включительно!

Желаем удачи! 💫

🧾 Для просмотра статуса чеков  → «Мои чеки».
👤 Необходима помощь специалиста? → «Обратиться в техническую поддержку»
🖥  Связать чат-бот с личным кабинетом на сайте → «Перейти в личный кабинет на сайте»',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_photo_welcome' => [
            'text' => '📚 Пожалуйста, загрузите фото чека.
Напоминаем требования к чеку:
✅ Адрес и ИНН магазина
✅ Дата и время покупки (12 августа - 6 октября 2024 года)
✅ Акционная продукция (бренд КОРКУНОВ®)
✅ QR-код.
Подробные условия в правилах акции 💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_photo_bad' => [
            'text' => 'Что-то пошло не так😲
Давайте попробуем загрузить чек еще раз, формат загружаемого файла: jpeg, png, jpg, web, размер файла не должен превышать 10 Мб. 📚',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Попробовать ещё раз', 'callback_data' => 'register_receipt_photo']],
            ],
        ],
        'receipt_date_welcome' => [
            'text' => 'Введите дату покупки в формате дд.мм.гггг
(например: 10.08.2021)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_date_bad' => [
            'text' => 'К сожалению, дата была введена в неправильном формате.
Перепроверьте и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_time_welcome' => [
            'text' => 'Введите время покупки в формате --:-- (например: 15:45)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_time_bad' => [
            'text' => 'К сожалению, время была введена в неправильном формате.
Перепроверьте и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fd_welcome' => [
            'text' => 'Введите ФД (1-10 цифр в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fd_bad' => [
            'text' => 'К сожалению, не удалось распознать номер чека. Пожалуйста, проверьте формат (1-10 цифр), правильность написания и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fn_welcome' => [
            'text' => 'Введите ФН (16 цифр в начале или в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fn_bad' => [
            'text' => 'К сожалению, не удалось распознать номер фискального накопителя. Пожалуйста, проверьте формат (16 цифр), правильность написания ФН и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fp_welcome' => [
            'text' => 'Введите ФП или ФПД (8-10 цифр в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fp_bad' => [
            'text' => 'К сожалению, не удалось распознать номер фискального признака. Пожалуйста, проверьте формат (8-10), правильность написания ФП и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_sum_welcome' => [
            'text' => 'Введите сумму чека цифрами с копейками в формате __.__ (например 1568.00)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_sum_bad' => [
            'text' => 'Извините, формат суммы чека неверен. Перепроверьте (пример: 568.00) или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_finish' => [
            'text' => 'Отлично, Ваш чек уже отправлен на модерацию!📚
Скоро мы его проверим. В некоторых случаях процесс может занять до 72 часов, но обычно все происходит намного быстрее 😊
Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! 💫
Чтобы узнать статус своего чека, вернитесь в главное меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_approved' => [
            'text' => 'Ваш чек принят!💫
Это значит, что Вы уже участвуете в розыгрыше призов.
Вы можете загрузить еще один чек — так шансы на выигрыш вырастут!💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Требования к чекам', 'callback_data' => 'receipt_requirement']],
                [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_rejected' => [
            'text' => 'К сожалению, Ваш чек отклонен! 😔

Попробуйте проверить чек на соответствие требованиям, напоминаем:
✅ Адрес и ИНН магазина
✅ Дата и время покупки (12 августа - 6 октября 2024 года)
✅ Акционная продукция (бренд КОРКУНОВ®)
✅ QR-код.

Подробные условия в правилах акции 💫
Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! Уверены, Вам обязательно повезет!💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Требования к чекам', 'callback_data' => 'receipt_requirement']],
                [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_requirement' => [
            'text' => 'Напоминаем требования к чеку:
✅ Адрес и ИНН магазина
✅ Дата и время покупки (12 августа - 6 октября 2024 года)
✅ Акционная продукция (бренд КОРКУНОВ®)
✅ QR-код.
Подробные условия в правилах акции 💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'not_found' => [
            'text' => 'К сожалению, мы не смогли разобрать набранные символы😔.
Пожалуйста, воспользуйтесь кнопками для навигации внизу',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_answer' => [
            'text' => 'Ответ',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'success_connect' => [
            'text' => 'Вы успешно связали учётную запись на сайте и в Telegram-боте.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'promo_not_start' => [
            'text' => 'Здравствуйте! Акция еще не началась!',
        ],
        'promo_finish' => [
            'text' => 'Спасибо за интерес к акции!📚
К сожалению, Акция завершилась 06 октября 2024 года.
Будем рады видеть Вас среди участников Акции  бренда КОРКУНОВ® «Чудеса в ваших руках» с 01 ноября 2024 года💫
Призы будут отправлены победителям Акции до 10 ноября 2024 года включительно 🎁',
        ],
    ];

    public static $questions = [
        ["Кто является организатором акции?", "Организатором акции является ООО \"ТМА Маркетинг Сервисез\"."],
        ["Где проводится акция?", "Акция проводится на территории Российской Федерации в сети Интернет посредством Сайта Акции и чат-бота Акции"],
        ["Какой общий срок проведения акции?", "С 12.08.2024 по 10.11.2024 (включительно), включая период выдачи призов победителям"],
        ["Какой срок регистрации чеков?", "С 12.08.2024 по 06.10.2024 (включительно)."],
        ["Как зарегистрировать чек?", "В период с 12.08.2024 по 06.10.2024 необходимо совершить нижеперечисленные действия: 
- приобрести продукцию из ассортимента бренда КОРКУНОВ® ;
- зарегистрироваться в качестве участника Акции на Сайте Акции или в чат-боте Акции
- отсканировать QR-код;
- успешно пройти проверку чека
Подробнее в правилах акции."],
        ["Какие призы возможно выиграть в акции?", "Призовой фонд акции составляют следующие призы: 
Еженедельные: 
• Сертификат Giftery Card номиналом 4 000 руб.
• Виртуальная подарочная карта на покупку электроники и бытовой техники номиналом 15 000 руб.
Главный приз:
• Денежный приз номиналом 500 000 руб.
Полная информация о количестве призов и периодах розыгрышей указана в правилах акции."],
        ["Сколько призов я могу получить?", "Один участник за весь срок проведения акции может получить не более:
• 1 (Одного) Еженедельного приза за весь период проведения Акции; 
• 1(Одного) Главного приза за весь период проведения Акции;"],
        ["Где я могу посмотреть выигранные мною призы?", "Статус возможно отслеживать в личном кабинете на сайте Акции и в Ассистенте Акции в разделе \"Мои призы\""],
        ["Как узнать, стал ли я обладателем приза?", "Информация будет доступна на сайте акции в разделе «Победители»"],
        ["Я выиграл приз, какую информацию мне нужно сообщить организатору акции для получения приза?", "Еженедельный приз \"Сертификат Giftery Card номиналом 4 000 руб.\" не требует предоставления данных для его получения.
Для получения Еженедельного приза \"Виртуальная подарочная карта на покупку электроники и бытовой техники номиналом 15 000 руб.\" и Главного приза, стоимость которых превышает 4 000 рублей, победитель обязан предоставить следующую информацию/документы:
• ФИО, 
• Номер мобильного телефона, 
• Адрес электронной почты, 
• Адрес доставки приза, 
• Сканированную копию паспорта гражданина Российской Федерации (основной разворот и страница с постоянной регистрацией),
• Номер ИНН
• Расписка о получении приза;
• Шаблон для получения денежного перевода (действительно для Главного приза)."],
        ["Я передал организатору все данные о себе. Когда и как мне пришлют приз?", "Еженедельные призы вручаются путем отправки на электронную почту Победителя.
Главный приз вручается посредством перевода на расчетный счет Победителя"],
        ["Я могу вместо приза получить деньги?", "Призы не могут быть востребованы участниками повторно, денежная компенсация не выдается."],
        ["Платит ли налог за приз победитель?", "Нет, Организатор, при выдаче Главных призов Участникам, в соответствии с положениями Налогового Кодекса РФ выступает в отношении них налоговым агентом и исполняет обязанность по правильному и своевременному исчислению, удержанию из доходов в виде Призов, вручаемых Победителям, налога на доходы физического лиц (НДФЛ) и перечислению его в бюджет.
"],
    ];

    public function getLastType()
    {
        $message = self::find()->andWhere('`type` IS NOT NULL')->andWhere([
            'profile_id' => $this->profile->id,
        ])->orderBy('`id` DESC')->offset(1)->limit(1)->one();

        if (!$message) {
            return -1;
        }

        return $message->type;
    }

    public const URL = '';

    /**
     * @throws Exception
     */
    public function sendReceiptsMessage(): ServerResponse
    {
        $checking = Receipt::find()->where(['status' => Receipt::STATUS_CHEKING, 'profile_id' => $this->profile->id])->count();
        $approved = Receipt::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $this->profile->id])->count();
        $rejected = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $this->profile->id])->count();

        $body = [
            'text' => 'Здесь возможно увидеть загруженные чеки и узнать их статус 💫
(на проверке, принят, отклонен).

На проверке: ' . $checking . '
Принято: ' . $approved . '
Отклонено: ' . $rejected . '

Причина отклонения по кнопке  👉  “Отклоненные чеки”',
            'buttons' => [
                [['text' => 'Отклоненные чеки', 'callback_data' => 'reject_receipts']],
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ];
        return $this->sendMessage('my_receipts', '', $body);
    }

    /**
     * @throws Exception
     */
    public function sendRejectReceiptsMessage(): ServerResponse
    {
        $rejecteds = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $this->profile->id])->all();
        $text = '';
        if (count($rejecteds)) {
            foreach ($rejecteds as $rejected) {
                $date = date('d.m.Y', strtotime($rejected->created_at));
                $text .= "{$date} - {$rejected->reject_reason}\n";
            }
        } else {
            $text = 'Нет отклоненных чеков';
        }
        $body = [
            'text' => $text,
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ];

        return $this->sendMessage('my_reject_receipts', '', $body);
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    public function sendPrizesMessage(): ServerResponse
    {
        $prizes = Prize::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $this->profile->id])->all();
        if (count($prizes)) {
            $return = '';
            foreach ($prizes as $prize) {
                if ($prize->type === 3) {
                    $text = "Поздравляем, Ваш приз " . (Prize::TYPE_MAP[$prize->type]) . "!💫
Для получения приза свяжите чат-бот с личным кабинетом на сайте 👉 «Перейти в личный кабинет на сайте»";
                } else {
                    $text = "Поздравляем, Ваш приз " . (Prize::TYPE_MAP[$prize->type]) . "!💫
Свяжите чат-бот с личным кабинетом на сайте 👉 «Перейти в личный кабинет на сайте»
После ожидайте запрос документов с почты korkunov@tma-draft.com";
                }
                $frontendUrl = Param::findOne(['param' => 'frontendUrl']);
                $urlResult = filter_var($this->profile->email, FILTER_VALIDATE_EMAIL) && $this->profile->email_confirm === 'yes' ? 1 : 0;
                $body = [
                    'text' => $text,
                    'buttons' => [
                        [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'callback_data', 'url' => ($frontendUrl?->value . '/?result=' . $urlResult . '&auth_key=' . $this->profile->authKeyForFront())]],
                        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                    ],
                ];
                $return = $this->sendMessage('my_prizes', '', $body);
            }
            return $return;
        }
        $body = [
            'text' => 'К сожалению, у Вас еще нет призов, но Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! Уверены, Вам обязательно повезет!💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ];

        return $this->sendMessage('my_receipts', '', $body);
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    public function sendMessage($type, $text = '', $exBody = []): ServerResponse
    {
        $miniAppUrl = Yii::$app->urlManager->createAbsoluteUrl(['bots/telegram/mini-app'], 'https');
        $body = self::$types[$type];
        if (!empty($exBody)) {
            foreach (['text', 'buttons'] as $key) {
                if (ArrayHelper::keyExists($key, $exBody)) {
                    $body[$key] = $exBody[$key];
                }
            }
        }

        $chat_id = $this->profile->telegram_id;
        if ($text) {
            $body['text'] = $text;
        }
        if (!$chat_id) {
            return false;
        }

        $docsLink = 'https://' . Yii::$app->request->getHostName() . '/docs';
        $body['text'] = str_replace('{{docsLink}}', $docsLink, $body['text']);
        if ($type === 'faq_welcome') {
            $i = 1;
            $body['buttons'] = [];
            foreach (self::$questions as $question) {
                $body['buttons'][] = [['text' => $question[0], 'callback_data' => 'faq_question' . $i]];
                $i++;
            }
        }
        if ($type === 'receipt_finish' && ArrayHelper::keyExists('buttons', $body)) {
            $body['buttons'] = [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                //[['text' => 'Загрузить ещё один чек', 'web_app' => ['url' => self::URL . 'tg/index.html?id=' . $user->id],]],// 'callback_data' => 'register_receipt'
            ];
        }

        if ($type === 'faq_question' && ArrayHelper::keyExists('buttons', $body)) {
            $body['buttons'] = [
                [['text' => 'Назад', 'callback_data' => 'faq_welcome']],
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ];
        }
        if (ArrayHelper::isIn($type, ['main_menu', 'email_finish']) && ArrayHelper::keyExists('buttons', $body)) {
            $body['buttons'] = [
                //[['text' => 'Правила акции', 'url' => 'https://natures-table-bot.theonly.ru/backend/uploads/rules.pdf']],
                [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],//
                [['text' => 'Сканирование чека', 'web_app' => ['url' => $miniAppUrl . '?id=' . $this->profile->id]]],
                [['text' => 'Загрузить фото чека', 'callback_data' => 'register_receipt_photo']],//
                [['text' => 'Мои чеки', 'callback_data' => 'my_receipts']],
                [['text' => 'Мои призы', 'callback_data' => 'my_prizes']],
                [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
            ];
        }
        if (ArrayHelper::isIn($type, ['agree_rules_welcome']) && ArrayHelper::keyExists('buttons', $body)) {
            $frontendUrl = Param::findOne(['param' => 'frontendUrl']);
            $urlResult = filter_var($this->profile->email, FILTER_VALIDATE_EMAIL) && $this->profile->email_confirm === 'yes' ? 1 : 0;
            $body['buttons'] = [
                [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
                [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'callback_data', 'url' => ($frontendUrl?->value . '/?result=' . $urlResult . '&auth_key=' . $this->profile?->authKeyForFront())]],
                [['text' => 'Ознакомлен и согласен', 'callback_data' => 'yes']],
                [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
            ];
        }
        if (ArrayHelper::keyExists('type', $body) && $body['type'] === 'photo') {
            $telegramResponse = $this->request('sendPhoto', [
                'chat_id' => $chat_id,
                "caption" => $body['text'],
                'photo' => 'images/' . $body['photo'] . "?t=" . time(),
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);

        } else {
            $telegramResponse = $this->request('sendMessage', [
                'chat_id' => $chat_id,
                "text" => $body['text'],
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);
        }

        $model = new self();
        $model->profile_id = $this->profile->id;
        $model->type = $type;
        $model->content = $body['text'];
        $model->chat_id = $this->profile->telegram_id;
        $model->buttons = ArrayHelper::keyExists('buttons', $body) ? Json::encode($body['buttons']) : [];
        if ($type === 'main_menu') {
            $model->content = serialize($telegramResponse);
        }
        $model->message_id = $telegramResponse && $telegramResponse->isOk() ? $telegramResponse->getResult()->message_id : null;
        $model->inline_reset = ArrayHelper::keyExists('buttons', $body) && count($body['buttons']) > 0 ? 'no' : 'yes';
        $model->save(false);
        return $telegramResponse;
    }

    public function request($function, $data): ServerResponse|bool
    {
        if (!$this->working) {
            return false;
        }
        /* @var $response ServerResponse */
        $response = Request::$function($data);
        if ($response->getErrorCode()) {
            //(new DeveloperTG())->sendMessage();
            Yii::error(['TelegramRequest:' . $function . "\n" . Json::encode($data) . "\n" . Json::encode($response->getRawData())]);
        }
        return $response;
    }
}
