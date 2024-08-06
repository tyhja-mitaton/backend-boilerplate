<!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="ru">
<head>

    <script type="text/javascript">

        function showAlcohol(position) {
            Android.showAlcohol(position);
        }

        function showFur(position) {
            Android.showFur(position);
        }

        function showError(position) {
            Android.showError(position);
        }

        function showMedications(position) {
            Android.showMedications(position);
        }


        function showPaymentAgentDataInfo(id) {
            document.getElementById(id).style.display = document.getElementById(id).style.display == 'none' ? 'block' : 'none';
        }

    </script>
    <title>Чек операции</title>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">

    <style type="text/css">

        body {
            margin: 8px
        }

        table {
            min-width: 200px;
            border-collapse: collapse;
            font-family: 'Helvetica', Courier, monospace;
            font-size: 10px
        }

        ul {
            list-style-type: none;
            padding: 0 0 15px 0;
            margin: 0;
            border-bottom: 1px dashed #333
        }

        thead tr th {
            text-align: left;
            padding: 10px 5px
        }

        table tr td {
            padding: 0 5px
        }

        .summ {
            text-align: right
        }

        .fp {
            padding: 0;
        }

        .fp h4 {
            padding: 1em 0;
            margin-bottom: .5em;
            text-align: center;
            border-top: 1px dashed #333;
            border-bottom: 1px dashed #333;
        }

        .btop {
            padding: 0
        }

        .btop p {
            height: 1px;
            border-top: 1px dashed #333;
            padding: 0;
            margin: 1.5em 0 .5em 0
        }

        h1 {
            margin: 0
        }

        .payment_agent_data {
            vertical-align: middle;
            text-align: left;
            margin: 1px
        }

        .payment_agent_data_td {
            padding-top: 8px
        }
    </style>
</head>
<body>
<div>
    <table align="center" cellpadding="0" cellspacing="0">
        <caption>
            <ul>
                <li>КАССОВЫЙ ЧЕК</li>
                <?php
                $vers = [
                    2 => '1.05',
                    3 => '1.1',
                    4 => '1.2',
                ];
                ?>
                <li>«версия ФФД <?= @$vers[$result['fiscalDocumentFormatVer']] ?>»</li>
                <li><br/></li>

                <li><b>
                        Приход
                    </b></li>
            </ul>
        </caption>
        <thead>
        <tr>
            <th>№</th>
            <th>Название</th>
            <th class="summ">Цена</th>
            <th>Кол.</th>
            <th class="summ">Сумма</th>
        </tr>
        </thead>
        <tbody>

        <!-- Items -->
        <?php foreach ($result['items'] as $i => $item): ?>
            <tr>

                <td><?= $i + 1 ?></td>

                <td>
                    <span><?= @$item['name'] ?></span>
                </td>
                <td class="summ"><?= @$item['price'] / 100 ?></td>
                <td><?= @$item['quantity'] ?></td>
                <td class="summ"><?= @$item['sum'] / 100 ?></td>
            </tr>
            <tr>
                <td colspan="2">НДС <?= @[
                        '1' => '20%',
                        '2' => '10%',
                        '3' => '20/120',
                        '4' => '10/110',
                        '5' => '0%',
                        '6' => 'не облагается',
                    ][$item['nds']]; ?></td>
            </tr>
            <tr>
                <td colspan="2"><span><?= @[
                            1=>'Полный',
                            2=>'Частичный',
                            3=>'Авансный',
                            4=>'Полный',
                            5=>'Частичный',
                            6=>'Без оплатный',
                            7=>'Кредитный',
                        ][$item['paymentType']] ?> расчёт</span></td>
            </tr>
            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>
        <?php endforeach; ?>

        <!--  Total -->

        <tr>
            <td colspan="5" class="btop"><p></p></td>
        </tr>


        <tr style="height:30px">
            <td colspan="2"><h1>ИТОГО:</h1></td>
            <td colspan="3" class="summ"><h1><?= @$result['totalSum'] / 100 ?></h1></td>
        </tr>
        <tr>
            <td colspan="2">Наличные</td>
            <td colspan="3" class="summ"><?= @$result['cashTotalSum'] / 100 ?></td>
        </tr>
        <tr>
            <td colspan="2">Безналичные</td>
            <td colspan="3" class="summ"><?= @$result['ecashTotalSum'] / 100 ?></td>
        </tr>
        <tr>
            <td colspan="2">Сумма по чеку предоплатой</td>
            <td colspan="3" class="summ"><?= @$result['prepaidSum'] / 100 ?></td>
        </tr>
        <tr>
            <td colspan="2">Сумма по чеку постоплатой</td>
            <td colspan="3" class="summ"><?= @$result['creditSum'] / 100 ?></td>
        </tr>
        <tr>
            <td colspan="2">Сумма по чеку встречным предоставлением</td>
            <td colspan="3" class="summ"><?= @$result['provisionSum'] / 100 ?></td>
        </tr>

        <tr>
            <td colspan="2">НДС по ставке 20%</td>
            <td colspan="3" class="summ"><?= @$result['nds18'] / 100 ?></td>
        </tr>

        <tr>
            <td colspan="2">НДС по ставке 10%</td>
            <td colspan="3" class="summ"><?= @$result['nds10'] / 100 ?></td>
        </tr>


        <tr>
            <td colspan="5" class="btop"><p></p></td>
        </tr>

        <tr>
            <td colspan="5">ВИД НАЛОГООБЛОЖЕНИЯ:
                <?= @[
                    '1' => 'ОСН',
                    '2' => 'УСН доход',
                    '4' => 'УСН доход - Расход',
                    '8' => 'ЕНВД',
                    '16' => 'ЕСХН',
                    '32' => 'Патент',
                ][$result['appliedTaxationType']] ?>
            </td>
        </tr>
        <tr>
            <td colspan="5">РЕГ. НОМЕР ККТ: <?= @$result['kktRegId'] ?></td>
        </tr>

        <tr>
            <td colspan="5">ФН: №<?= @$result['fiscalDriveNumber'] ?></td>
        </tr>
        <tr>
            <td colspan="5">ФД: №<?= @$result['fiscalDocumentNumber'] ?></td>
        </tr>
        <tr>
            <td colspan="5">ФПД:#<?= @$result['fiscalSign'] ?></td>
        </tr>


        <tr>
            <td colspan="5" class="btop"><p></p></td>
        </tr>
        <tr>
            <td colspan="5">Пользователь: <?= @$result['user'] ?></td>
        <tr>

        <tr>
            <td colspan="5">Адрес расчета: <?= @$result['retailPlaceAddress'] ?>
            </td>
        <tr>


        <tr>
            <td colspan="5">Место расчета: <?= @$result['retailPlace'] ?></td>
        <tr>

        <tr>
            <td colspan="5">ИНН <?= @$result['userInn'] ?></td>
        <tr>

        <tr>
            <td colspan="5">Дата: <?= @date('d.m.Y H:i:s', strtotime($result['dateTime'])) ?></td>
        <tr>

        <tr>
            <td colspan="5">Чек № <?= @$result['requestNumber'] ?></td>
        <tr>

        <tr>
            <td colspan="5">Смена № <?= @$result['shiftNumber'] ?></td>
        <tr>

        <tr>
            <td colspan="5"><?= @$result['operator'] ?></td>
        <tr>


        <tr>
            <th colspan="5"
            </th>
            <div>
                <img img width="150" height="150"
                     src='https://image-charts.com/chart?chs=200x200&cht=qr&chl=<?= @urlencode($model->qr) ?>&choe=UTF-8'>
            </div>
        </tr>

        </tbody>
    </table>
</div>
</body>
