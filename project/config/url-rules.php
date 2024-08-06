<?php

return [
    '' => 'site/index',
    'file/<name:[\w.-]+>'=>'files/manage/download',
    'activate/<hash:[\w]{32}>'=>'site/activate',
    'site/activate/<hash:[\w]{32}>'=>'site/activate',
    '<controller:[\w-]+>/<action:[\w-]+>' => '<controller>/<action>',
    '<controller:[\w-]+>/<action:[\w-]+>/<id:\d+>' => '<controller>/<action>',
    '<module:[\w-]+>/<controller:[\w-]+>/<action:[\w-]+>' => '<module>/<controller>/<action>',
    '<module:[\w-]+>/<controller:[\w-]+>/<action:[\w-]+>/<id:\d+>' => '<module>/<controller>/<action>',
    '<module:[\w-]+>/<controller:[\w-]+>/editable/<field:[\w-]+>' => '<module>/<controller>/editable',
    'receipts/api/widgets/receipts'=>'receipts/api/widget-receipt',

];
