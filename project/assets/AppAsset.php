<?php
/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\View;

/**
 * Main application asset bundle.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class AppAsset extends AssetBundle
{
    public $version = 0;
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        //'css/bootstrap-theme.min.css',
        'css/bootstrap-switch.min.css',
        'css/bootstrap-editable.css',
        'css/jquery.fancybox.min.css',
        'css/bootstrap-tagsinput.css',
        'css/imgareaselect-animated.css',
        'css/bootstrap-colorpicker.min.css',
        'css/bootstrap-select.min.css',
        'css/select2.min.css',
        'css/jquery.json-viewer.css',
        'css/site.css',
    ];
    public $js = [
        'js/jquery.cookie.js',
        'js/jquery-ui.min.js',
        'js/bootstrap-switch.min.js',
        'js/bootstrap-editable.min.js',
        'js/moment.min.js',
        'js/moment-ru.js',
        'js/jquery.fancybox.min.js',
        'js/bootstrap-tagsinput.min.js',
        'js/jquery.imgareaselect.min.js',
        'js/bootstrap-colorpicker.min.js',
        'js/bootstrap-select.min.js',
        'js/select2.min.js',
        'js/jquery.json-viewer.js',
        'js/main.js',
    ];

    public function init():void
    {
        parent::init();
        if ($this->version !== 0) {
            $css = $this->css;
            $js = $this->js;
            foreach ($css as $key => $val) {
                $this->css[$key] = $val . '?v=' . $this->version;
            }
            foreach ($js as $key => $val) {
                $this->js[$key] = $val . '?v=' . $this->version;
            }
        }
    }
}
