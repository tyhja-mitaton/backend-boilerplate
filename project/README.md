##  Поднимаем инстанс
>Инициализацию проекта и управление контейнерами лучше делать от своего домашнего пользователя, чтобы не было в дальнейшем проблем с правами.  

Для того чтобы была возможность собрать контейнеры необходимо установить следующие пакеты: `docker` и `docker-compose`, а так же после установки запустить докер сервис.<br>

Для того чтобы была возможность работы с докером из под своего пользователя, нужно добаить его в группу "docker" (в некоторых дистрибутивах она может называться по другому)
1. Клонировать текущий репозиторий и перейти в его корень
2. Копируем переходим в папку project и .env-dist c именем .env `cp .env-dist .env`
4. Билдим докер-образы `docker-compose build`
5. Запуск `docker-compose up -d`


####Зайти в консоль crm  
`docker exec -ti jaguar2-php /bin/bash`


Usage
-----

Once the extension is installed, simply use it in your code by  :

### Use `\yiier\graylog\Log::info`

```php
<?php
\yiier\graylog\Log::info(
    'Test short message',
    'Test full message'
);


\yiier\graylog\Log::info(
    'Test short message',
    'Test full message', 
    [
        'additional1' => 'abc',
        'additional2' => 'def',
    ],
    'graylog'
);
```

### Use `Yii::info`

```php
<?php
// short_message will contain string representation of ['test1' => 123, 'test2' => 456],
// no full_message will be sent
Yii::info([
    'test1' => 123,
    'test2' => 456,
]);

// short_message will contain 'Test short message',
// two additional fields will be sent,
// full_message will contain all other stuff without 'short' and 'additional':
// string representation of ['test1' => 123, 'test2' => 456]
Yii::info([
    'test1' => 123,
    'test2' => 456,
    'short' => 'Test short message',
    'additional' => [
        'additional1' => 'abc',
        'additional2' => 'def',
    ],
]);
 
// short_message will contain 'Test short message',
// two additional fields will be sent,
// full_message will contain 'Test full message', all other stuff will be lost
Yii::info([
    'test1' => 123,
    'test2' => 456,
    'short' => 'Test short message',
    'full' => 'Test full message',
    'additional' => [
        'additional1' => 'abc',
        'additional2' => 'def',
    ],
]);