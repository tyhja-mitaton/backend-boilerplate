<?php

namespace app\assets;

use yii\bootstrap4\BootstrapAsset;
use yii\web\AssetBundle;
use yii\web\View;
use yii\web\YiiAsset;
use yii\web\JqueryAsset;
use yii\widgets\MaskedInputAsset;
use yii\bootstrap4\BootstrapPluginAsset;

class AppAssetInit extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $jsOptions = [
        'position' => View::POS_HEAD,
    ];
    public $depends = [
        YiiAsset::class,
        JqueryAsset::class,
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
        MaskedInputAsset::class,
    ];
}
