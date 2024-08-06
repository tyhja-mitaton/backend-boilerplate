<?php

use yii\helpers\Url;

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
</head>
<script>
    function setThemeClass() {
        document.body.className = window.Telegram.WebApp.colorScheme;
    }

    window.Telegram.WebApp.onEvent('themeChanged', setThemeClass);
    setThemeClass();
</script>
<style>
    body {
        --bg-color: var(--tg-theme-bg-color, #fff);
        font-family: sans-serif;
        background-color: var(--bg-color);
        color: var(--tg-theme-text-color, #5E3327);
        font-size: 14px;
        margin: 0;
        padding: 0;
        color-scheme: var(--tg-color-scheme);
    }

    .btn__list {
        padding: 0 20px;
        width: 100%;
    }

    .btn {
        background: rgba(0, 0, 0, 0.1);
        border-radius: 14px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 400;
        font-size: 16px;
        line-height: 24px;
        cursor: pointer;
    }

    .btn--first {
        margin-bottom: 10px;
    }

    body.dark .btn {
        background: rgba(255, 255, 255, 0.1);
        color: #FFFFFF;

    }
</style>
<body>

<div style="display: flex; align-items: center; justify-content: center; height: var(--tg-viewport-stable-height);">
    <div class="btn__list">
        <div id="upload-btn" class="btn btn--first">
            Загрузка файла
        </div>
        <div id="hand-btn" class="btn">
            Ручной ввод
        </div>
    </div>
</div>
</body>

<script>
    const uploadBtn = document.getElementById('upload-btn');
    const handBtn = document.getElementById('hand-btn');

    let id = 0;

    let submitting = false;

    function findGetParameter(parameterName) {
        let result = null,
            tmp = [];
        let items = window.location.search.substr(1).split("&");
        for (let index = 0; index < items.length; index++) {
            tmp = items[index].split("=");
            if (tmp[0] === parameterName) result = decodeURIComponent(tmp[1]);
        }
        return result;
    }

    let urlParams = window.location.search.substr(1);
    if (urlParams !== '' && urlParams !== undefined && urlParams !== null) {
        id = findGetParameter('id');
    }

    async function fingerprint() {
        const fpPromise = import('https://fpjscdn.net/v3/qL09yNb8ih8ZvKY7gLJN')
            .then(FingerprintJS => FingerprintJS.load({
                region: "eu"
            }));
        return fpPromise
            .then(fp => fp.get())
            .then(result => {
                return result.visitorId;
            });
    }

    async function sendData(data) {
        const formData = new FormData();
        formData.append("data", data);
        formData.append("id", id);
        //let finger = await fingerprint();
        /*if(finger){
            formData.append("finger", finger);
        }*/
        submitting = true;
        await fetch('<?= Url::to(['mini-app-request']) ?>', {
            method: 'POST',
            body: formData,
        })
            .then((response) => response.json())
            .then((data) => {
                tg.closeScanQrPopup();
                tg.close();
                submitting = false;
            })
            .catch((error) => {
                submitting = false;
            });
    }

    let tg = window.Telegram.WebApp;
    tg.ready();

    tg.showScanQrPopup({
        text: ''
    }, function (text) {
        if (!submitting) {
            sendData(text);
        }
        return true;
    });

    uploadBtn.addEventListener('click', function (e) {
        if (!submitting) {
            sendData('image');
        }

    });

    handBtn.addEventListener('click', function (e) {
        if (!submitting) {
            sendData('manual');
        }

    });

</script>
</html>
