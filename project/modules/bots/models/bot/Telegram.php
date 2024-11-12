<?php

namespace app\modules\bots\models\bot;

use app\components\graylog\GrayLogger;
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
use yii\helpers\Url;

/**
 * @property-read int $lastType
 * @property string $apiKey
 * @property Profile $profile
 */
class Telegram extends BotTelegram
{
    public ?Profile $profile = null;
    public string $apiKey;
    public bool $working;
    public \Longman\TelegramBot\Telegram $telegram;

    /** @var string */
    private $frontendUrl;

    /** @var string */
    private $miniAppUrl;

    /** @var string */
    private $templates = [];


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
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->miniAppUrl = Url::to(['/bots/telegram/mini-app'], 'https');

        $maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY]);
        $this->templates = [
            'docsLinkRules' => Url::to(['/docs/rules_magnit.pdf'], 'https'),
            'docsLinkUserAgreement' => Url::to(['/docs/user-agreement_magnit.pdf'], 'https'),
            'maxReceiptPerDay' => !empty($maxReceiptPerDay) ? $maxReceiptPerDay->value : '',
            'maxReceiptPerDayStr' => !empty($maxReceiptPerDay) ? \Yii::$app->i18n->format("{count, spellout,%spellout-cardinal-neuter-genitive}", ['count' => $maxReceiptPerDay->value], 'ru_RU') : ''
        ];

    }

    public static array $types = [
        'agree_other_welcome' => [
            'text' => 'Добрый день!
Приветствуем в акции «Delicados: Магнит для вечеринки!». 
До получения приза остался всего один шаг!   

Регистрируйте покупки чипсов Delicados и получайте гарантированный Digital подарок (лучшие игры для вечеринки: 
правила игр + карточки для распечатки). Участвуйте в еженедельных розыгрышах сертификатов Магнит и М.Видео.
   
Загружайте сюда чеки и воспользуйтесь шансом получить Главный приз — 500 000 рублей на вечеринку!',
        ],
        'agree_rules_welcome' => [
            'text' => 'Для участия в акции нужно согласиться с <a href="{{docsLinkRules}}">правилами акции</a> и дать <a href="{{docsLinkUserAgreement}}">согласие на обработку персональных данных</a>.',
            'buttons' => [
                [['text' => 'За покупками в Магнит', 'url' => 'https://magnit.ru/']],
                [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
                [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
                [['text' => 'Согласен с правилами и обработкой перс. данных', 'callback_data' => 'agreement']],
                [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
                [['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
            ],
        ],
        'max_receipts_per_day' => [
            'text' => 'Можно зарегистрировать не более {{maxReceiptPerDay}} ({{maxReceiptPerDayStr}}) чеков за сутки.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']],
            ],
        ],
        'faq_welcome' => [
            'text' => 'Пожалуйста, выберите тему вопроса💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']],
            ],
        ],
        'faq_question' => [
            'text' => 'Текст',
            'buttons' => [
                [
                    ['text' => 'Назад', 'callback_data' => 'faq_welcome'],
                    ['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']
                ],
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
                [['text' => 'Вернуться назад', 'callback_data' => 'my_receipts']],
            ],
        ],
        'my_prizes' => [
            'text' => 'Поздравляем, Вы стали обладателем {{typePrize}} приза 
{{prizeName}} 
В течение ближайших дней с Вами свяжутся Организаторы Акции для уточнения деталей получения приза.',
            'buttons' => [
                [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'callback_data', 'url' => '{{frontendUrl}}']],
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'my_prizes_empty' => [
            'text' => 'К сожалению, у Вас еще нет призов, но Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! Уверены, Вам обязательно повезет!💫',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_welcome' => [
            'text' => 'Мы любим решать задачки и с радостью вам поможем.  
Напишите здесь вопрос, и мы тут же начнем с ним работать.    
Если вы попали сюда случайно, можно вернуться на шаг назад или выйти в главное меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome'], ['text' => 'Назад', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_finish' => [
            'text' => 'Спасибо, что обратились! Мы обязательно ответим в течение 24 часов.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']],
            ],
        ],
        'main_menu' => [
            'text' => 'Рады, что вы с нами! 
Отправьте, пожалуйста, фото чека с покупкой, чтобы его зарегистрировать.   
        
Чтобы посмотреть статус уже загруженных чеков, жмите «Мои чеки». 
Если что-то идет не по плану, обратитесь в техническую поддержку.',
            'buttons' => [
                [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
                [['text' => 'Зарегистрировать чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
                [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
                [['text' => 'Призы', 'callback_data' => 'my_prizes']],
                [['text' => 'Мои чеки', 'callback_data' => 'my_receipts']],
                [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
                [['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
            ]
        ],
        'receipt_photo_welcome' => [
            'text' => 'Для участия в акции осталось совсем немного: просто загрузите фото чека.
               
На картинке должны быть видны адрес и ИНН магазина, дата и время совершения покупки, список покупок согласно правилам акции и QR-код.   

Уверены, у вас все получится!',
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
                [['text' => 'Загрузить ещё один чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
            ],
        ],
        'receipt_approved' => [
            'text' => 'Супер, чек проверен и принят! 
Это значит, что вы уже участвуете в акции.   
Чтобы увеличить шансы на получение приза , можно загрузить еще один чек. 
Уверены, вам обязательно повезет!',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_rejected' => [
            'text' => 'Упс, чек отклонен. 
Попробуйте проверить чек на соответствие требованиям.   

Чтобы увеличить шансы на получение  приза, можно загрузить еще один чек. 
Уверены, вам обязательно повезет!',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
                [['text' => 'Требования к чекам', 'callback_data' => 'receipt_requirement']],
                [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_requirement' => [
            'text' => 'Это скучно, но у нас есть правила, а точнее, требования к чеку. На нем обязательно должен быть QR-код.   
В чеке должна быть продукция под брендом Delicados, купленная в любых магазинах торговой сети «Магнит», на сайте magnit.ru и мобильном приложении «Мой Магнит»: 

NACHOS «НЕЖНЕЙШИЙ СЫР» 

NACHOS «ПИКАНТНАЯ САЛЬСА» С КУСОЧКАМИ ПЕРЦА ЧИЛИ
 
NACHOS «ЛОБСТЕР» С КУСОЧКАМИ ОЛИВОК
 
NACHOS ОРИГИНАЛЬНЫЕ NACHOS С КУСОЧКАМИ ОЛИВОК И ПАПРИКОЙ   

Покупка должна быть осуществлена в период проведения акции — с 1 октября по 24 ноября 2024 года.   
Проверьте, пожалуйста, условия, и ждем вас снова!',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'not_found' => [
            'text' => 'Кажется мне пора сделать паузу — не могу разобрать этот набор символов.   
Пожалуйста, воспользуйтесь кнопками для навигации внизу.',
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
            'text' => 'Добрый день! 
Добро пожаловать в наш чат-бот. 
Акция ещё не началась.   
Дата начала акции: 1 октября 2024 года.',
        ],
        'promo_finish' => [
            'text' => 'Добрый день! Спасибо, что заглянули, но период совершения покупки для участия в Акции завершился 24 ноября 2024 года.',
        ],
    ];

    public static $questions = [
        ["Кто является организатором Акции?", "Организатором Акции является - Общество с ограниченной ответственностью «ТМА Маркетинг Сервисез» (юр. адрес: 115035, г. Москва, вн. тер. г. муниципальный округ Замоскворечье, наб. Космодамианская, д. 52, стр. 5, ИНН 7707614424, ОГРН 1077746003829, КПП  770501001), (далее - Организатор Акции)."],
        ["Какие сроки проведения Акции?", "Общий срок проведения Акции с 01 октября по 27 декабря 2024 года включая выдачу призов.
Период совершения покупки - с 01 октября по 24 ноября 2024 года	
Период регистрации чеков – с 01 октября по 01 декабря 2024 года."],
        ["Где проводится Акция?", "Акция проводится в стационарных магазинах розничной продажи, осуществляющие торговую деятельность под обозначением «Магнит» (форматы: «Магнит у дома», «Магнит Экстра»; «Магнит Семейный», расположенных на территории Российской Федерации). Полный список магазинов торговой сети «Магнит» находится по адресу в сети Интернет <a href='https://magnit.ru/'>https://magnit.ru</a>"],
        ["Кто может принять участие в Акции?", "Участниками могут быть дееспособные совершеннолетние граждане Российской Федерации, постоянно зарегистрированные на территории Российской Федерации или граждане Российской Федерации, достигшие на момент участия 18-летнего возраста.
Участниками не могут быть сотрудники и представители Организатора, Оператора, аффилированные с Организатором лица, члены их семей, а также работники других юридических лиц и/или индивидуальных предпринимателей, причастных к организации и проведению Акции, и члены их семей."],
        ["Как принять участие в Акции?", "Для участия в акции необходимо:
1.	Посетить магазины розничной продажи, осуществляющие торговую деятельность под обозначением «Магнит» (форматы: «Магнит у дома», «Магнит Экстра»; «Магнит Семейный»), расположенных на территории Российской Федерации; 
2.	Купить промо-продукцию Delicados; 
3.	Зарегистрировать кассовый чек следующим способом: пройти процедуру регистрации на Сайте <a href='https://delicados-promo.ru/'>https://delicados-promo.ru</a> или в чат-боте в мессенджере Telegram @delicados_promo_bot и загрузить копию или фотографию чека, отвечающую техническим требованиям, указанным в Правилах Акции, нажав на кнопку - «Зарегистрировать чек» или ввести данные чека вручную, используя форму «Ручной ввод»."],
        ["Какие Призы можно выиграть?", "1.	Гарантированный приз – игры для вечеринки (PDF-материал с лучшими играми для вечеринки: правила игр + карточки для распечатки).  
2.	Еженедельные призы:
•	Электронный сертификат «Магнит» номиналом 1 000,00 (одна тысяча) рублей 00 копеек.
•	Электронный сертификат «Магнит» общим номиналом 2 000,00 (две тысячи) рублей 00 копеек 
•	Электронный сертификат «М.Видео» на покупку Портативной колонки номиналом 3 500,00 (три тысячи пятьсот) рублей 00 копеек 
•	Электронный сертификат «М.Видео» на покупку Пати-колонки номиналом 15 000,00 (пятнадцать тысяч) рублей 00 копеек, а также денежная часть приза в размере 8 077,00 (восемь тысяч семьдесят семь) рублей 00 копеек
3.	Ежемесячный приз - электронный сертификат «М.Видео» на покупку Домашнего кинотеатра номиналом 250 000,00 (двести пятьдесят тысяч) рублей 00 копеек, а также денежная часть приза в размере 134 615,00 (сто тридцать четыре тысячи шестьсот пятнадцать) рублей 00 копеек
4.	Специальные призы:
•	Бокс для вечеринки «Delicados» общей стоимостью 4 000,00 (четыре тысячи) рублей 00 копеек.
•	Годовой запас Delicados на сумму 13 631 (Тринадцать тысяч шестьсот тридцать один) рубль 25 (двадцать пять) копеек, а также денежная часть приза в размере в размере 7 340, 00 рублей (Семь тысяч триста сорок) рублей 00 копеек
5.	Главный приз - денежный приз на проведение вечеринки в размере 500 000,00 (пятьсот тысяч) рублей 00 копеек, а также дополнительная денежная часть приза в размере в размере 269 231,00  (Двести шестьдесят девять тысяч двести триста один) рубль 00 копеек в количестве 1 шт."],
        ["Нужно ли сохранять чек?", "Да, чек сохранять нужно до конца проведения Акции."],
        ["Сколько призов я могу получить?", "Один Участник может выиграть не более 3 (трех) Гарантированных призов, 1 (одного) Еженедельного приза или 1 (одного) Ежемесячного, 2 (двух) Специальных призов и 1 (одного) Главного приза в течение всего периода проведения Акции."],
        ["Сколько раз можно получить гарантированный приз?", "Один зарегистрированный участник акции может получить гарантированный приз не более 3х раз."],
        ["Сколько ждать гарантированный приз?", "Отправка гарантированного приза осуществляется в течение 5 рабочих дней с 01 октября 2024 года по 29 ноября 2024 года."],
        ["Как принять участие в Тест-игре?", "1.Купить акционный продукт, сохранив чек в период Акции
2. Пройти регистрацию на Сайте или в чат-боте в мессенджере Telegram @delicados_promo_bot.
3. Зарегистрировать чек.
4. Нажать на кнопку «Играть сейчас!» на Сайте.
5. Смахивать верные изображения, связанные с брендом Delicados.
6. При этом Участнику игры дается 34 (Тридцать четыре) пары карточек на весь период Игры.
7. Участник ответивший правильно на 30 вопросов становиться претендентом на розыгрыш Специального приза - годового запаса “Delicados”
8. Игра завершается автоматически, после прохождения всех карточек.
9. 1 пара карточек = один день игры."],
        ["Какие призы за участие в Тест-игре?", "Если Участник игры ответил верно на все 30 вопросов парных карточек, то он становится участником розыгрыша - годового запаса Delicados."],
        ["Как получить спец приз - «Бокс для вечеринки»?", "1. Купить определенный продукт Delicados: чипсы кукурузные «начос» со вкусом «Лобстер» с кусочками оливок и/или Delicados чипсы кукурузные «начос» со вкусом «Пикантная сальса» с кусочками перца чили халапеньо в период Акции.
2. Пройти регистрацию на Сайте или в чат-боте в мессенджере Telegram @delicados_promo_bot.
3. Зарегистрировать чек.
4. После регистрации чека вы попадаете в розыгрыш."],
        ["Кто платит налог с призов, стоимость которых превышает 4 000 рублей?", "При выдаче Приза Организатор Акции, исполняя обязанности налогового агента, исчисляет налог на доходы физических лиц и удерживает его из денежной части приза в соответствии с действующим налоговым законодательством Российской Федерации для перечисления его в бюджет соответствующего уровня."],
        ["Не нашел ответ на свой вопрос", "Написать вопрос в разделе сайта «Ответы на вопросы» на электронную почту:
support@delicados-promo.ru – по всем вопросам акции;
delicados-promo@tma-draft.com – только для взаимодействия с Победителями Акции по вручению Еженедельных, Ежемесячных, Специальных и Главных призов и обмена документами необходимыми для их получения, а также в случае возникновения вопросов по порядку получения, Еженедельных, Ежемесячных, Специальных и Главных призов и/или иной комбинации призов (по стоимости свыше 4 тыс. руб.), которую в течение всего периода проведения Акции  может получить Победитель."],
        ["Продукция участвующая в акции", "1. Delicados Чипсы кукурузные «начос» со вкусом сыра 
2. Delicados Чипсы кукурузные «начос» с кусочками оливок и паприкой
3. Delicados Чипсы кукурузные «начос» со вкусом «Пикантная сальса» с кусочками перца чили халапеньо
4. Delicados Чипсы кукурузные «начос» со вкусом «Лобстер» с кусочками оливок
5. Delicados Чипсы кукурузные «начос» оригинальные"],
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
            'text' => 'Здесь возможно увидеть все загруженные чеки и узнать их статус 💫
(на проверке, принят, отклонен).

Помните, что чем больше чеков загружено - тем выше ваши шансы получить приз!

На проверке: ' . $checking . '
Принято: ' . $approved . '
Отклонено: ' . $rejected . '

Причина отклонения по кнопке  👉  “Отклоненные чеки”',
            'buttons' => [
                [
                    ['text' => 'Вернуться в меню', 'callback_data' => 'main_menu'],
                    ['text' => 'Отклоненные чеки', 'callback_data' => 'reject_receipts']
                ],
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
                [['text' => 'Вернуться назад', 'callback_data' => 'my_receipts']],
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
        if (!empty($prizes)) {
            $return = '';
            $countPrizes = count($prizes);
            $currentPrizes = 0;
            foreach ($prizes as $prize) {  /** @var Prize $prize */
                $currentPrizes++;
                $this->templates['typePrize'] = Prize::CATEGORY_MAP_TELEGRAM_BOT[$prize->category];
                $this->templates['prizeName'] = Prize::TYPE_MAP_TELEGRAM_BOT[$prize->type];
                $buttons = [];
                if ($currentPrizes !== $countPrizes) {
                    $buttons = ['buttons' => []];
                }
                $return = $this->sendMessage('my_prizes', '', $buttons);
            }
            return $return;
        }

        return $this->sendMessage('my_prizes_empty');
    }

    public function getBodyMessageByType(string $type, string $text = '', $exBody = [])
    {
        if (!isset(self::$types[$type])) {
            return self::$types['not_found'];
        }
        $body = self::$types[$type];
        if (!empty($exBody)) {
            foreach (['text', 'buttons'] as $key) {
                if (ArrayHelper::keyExists($key, $exBody)) {
                    $body[$key] = $exBody[$key];
                }
            }
        }
        if (!empty($text)) {
            $body['text'] = $text;
        }
        if ($type === 'faq_welcome') {
            $i = 1;
            foreach (self::$questions as $question) {
                $body['buttons'][] = [['text' => $question[0], 'callback_data' => 'faq_question' . $i]];
                $i++;
            }
        }
        return $this->contentProcessing($body);
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    public function sendMessage($type, $text = '', $exBody = []): ServerResponse
    {
        $chat_id = $this->profile->telegram_id;
        if (!$chat_id) {
            return false;
        }

        $body = $this->getBodyMessageByType($type, $text, $exBody);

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

        } elseif ($type === 'agree_other_welcome') {
            $telegramResponse = $this->request('sendPhoto', [
                'chat_id' => $chat_id,
                "caption" => $body['text'],
                'photo' => Url::to(['/images/message.jpg', 't' => time()], 'https'),
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);
            $body2 = $this->getBodyMessageByType('agree_rules_welcome');
            $telegramResponse = $this->request('sendMessage', [
                'chat_id' => $chat_id,
                'text' => $body2['text'],
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body2) ? $body2['buttons'] : []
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

        $this->saveRequest($type, $body, $telegramResponse);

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
        $grayLoggerParams = ['function' => $function, 'data' => $data, 'response' => $response->getRawData()];
        if ($this->profile) {
            $grayLoggerParams['profile'] = $this->profile->id;
        }
        GrayLogger::api('Bot request in telegram', '', $grayLoggerParams, 'BotTelegramRequest');
        return $response;
    }

    /**
     * @param string $type
     * @param array $body
     * @param bool|ServerResponse $telegramResponse
     * @return void
     * @throws Exception
     */
    private function saveRequest(string $type, array $body, bool|ServerResponse $telegramResponse): void
    {
        $model = new self();
        $model->profile_id = $this->profile->id;
        $model->type = $type;
        $model->content = $body['text'];
        $model->chat_id = $this->profile->telegram_id;
        $model->buttons = isset($body['buttons']) ? Json::encode($body['buttons']) : null;
        if ($type === 'main_menu' && is_object($telegramResponse)) {
            $model->content = serialize($telegramResponse);
        }
        $model->message_id = $telegramResponse && $telegramResponse->isOk() ? $telegramResponse->getResult()->message_id : null;
        $model->inline_reset = isset($body['buttons']) && count($body['buttons']) > 0 ? 'no' : 'yes';
        $model->save(false);
    }

    /**
     * @param array $body
     * @return array
     * @throws \Exception
     */
    private function contentProcessing(array $body): array
    {
        if (isset($body['text'])) {
            $body['text'] = $this->replaceTemplate($body['text']);
        }

        if (isset($body['buttons'])) {
            foreach ($body['buttons'] as $key1 => $item1) {
                foreach ($item1 as $key2 => $item2) {
                    if (!is_array($item2)) {
                        $body['buttons'][$key1][$key2] = $this->replaceTemplate($item2);
                    } else {
                        foreach ($item2 as $key3 => $value) {
                            if (!is_array($value)) {
                                if (($replace = $this->replaceTemplate($value)) !== false) {
                                    $body['buttons'][$key1][$key2][$key3] = $replace;
                                } else {
                                    unset($body['buttons'][$key1][$key2]);
                                }
                            } else {
                                foreach ($value as $key4 => $value2) {
                                    if (!is_array($value2)) {
                                        if (($replace = $this->replaceTemplate($value2)) !== false) {
                                            $body['buttons'][$key1][$key2][$key3][$key4] = $replace;
                                        } else {
                                            unset($body['buttons'][$key1][$key2]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $body;
    }

    /**
     * @param string $text
     * @return false|string
     * @throws \Exception
     */
    private function replaceTemplate(string $text): false|string
    {
        if (stripos($text, '{{frontendUrl}}') !== false) {
            if (!empty($this->profile) && !empty($this->frontendUrl)) {
                $urlResult = filter_var($this->profile->email, FILTER_VALIDATE_EMAIL) && $this->profile->email_confirm === 'yes' ? 1 : 0;
                $fullFrontUrl = $this->frontendUrl?->value . '?result=' . $urlResult . '&auth_key=' . $this->profile->authKeyForFront();
                $text = str_replace('{{frontendUrl}}', $fullFrontUrl, $text);
            } else {
                return false;
            }
        }

        if (stripos($text, '{{miniAppUrl}}') !== false) {
            if (!empty($this->profile) && !empty($this->miniAppUrl)) {
                $miniAppUrl = $this->miniAppUrl . '?id=' . $this->profile->id;
                $text = str_replace('{{miniAppUrl}}', $miniAppUrl, $text);
            } else {
                return false;
            }
        }

        foreach ($this->templates as $template => $value) {
            if (stripos($text, '{{'. $template .'}}') !== false) {
                if (empty($value)) {
                    return false;
                }
                $text = str_replace('{{'. $template .'}}', $value, $text);
            }

        }

        return is_array($text) ? current($text) : $text;
    }
}
