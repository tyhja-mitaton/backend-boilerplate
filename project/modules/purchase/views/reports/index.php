<?php

/** @var yii\web\View $this */
/** @var string $dir */
/** @var array $files */


echo '<h1>Отчеты</h1>';

echo \yii\helpers\Html::a('Сгенерировать', '/quest/reports/generate-report', ['class' => 'btn btn-success']) . '<br>';
foreach ($files as $file) {
    echo \yii\helpers\Html::a($file, '/uploads/quest_reports/' . $file, ['target' => '_blank']) . '<br>';
}
