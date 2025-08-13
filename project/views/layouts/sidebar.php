<?php
/* @var $assetDir string */
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="/" class="brand-link">
        <img src="<?= $assetDir ?>/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3"
             style="opacity: .8">
        <span class="brand-text font-weight-light"><?= Yii::$app->name ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="<?= $assetDir ?>/img/avatar5.png" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" title="<?= date('Y-m-d H:i:s') ?>"
                   class="d-block"><?= Yii::$app->user->identity->first_name . ' ' . Yii::$app->user->identity->last_name ?></a>
            </div>
        </div>

        <!-- SidebarSearch Form -->
        <!-- href be escaped -->
        <!-- <div class="form-inline">
            <div class="input-group" data-widget="sidebar-search">
                <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
                <div class="input-group-append">
                    <button class="btn btn-sidebar">
                        <i class="fas fa-search fa-fw"></i>
                    </button>
                </div>
            </div>
        </div> -->

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <?php
            echo \hail812\adminlte\widgets\Menu::widget([
                'items' => [
                    ['label' => 'Промо', 'header' => true],
                    ['label' => 'Dashboard', 'icon' => 'tachometer-alt', 'url' => ['/site/index']],
                    ['label' => 'Участники', 'icon' => 'users', 'url' => ['/profiles/manage']],
                    ['label' => 'Чеки ', 'icon' => 'receipt', 'url' => ['/receipts/manage']],
                    ['label' => 'Призы', 'icon' => 'gift', 'url' => ['/prizes/manage']],
                    ['label' => 'Заказы', 'icon' => 'receipt', 'url' => ['/purchase/manage']],
                    ['label' => 'Отчёты', 'icon' => 'table', 'items' => [
                        ['label' => 'Шаблоны', 'icon' => 'download', 'url' => ['/reports/reports-template/index']],
                        ['label' => 'Сгенерировать Главный', 'icon' => 'download', 'url' => ['/users/manage/main-report']],
                        ['label' => 'Сгенерировать Регионы', 'icon' => 'download', 'url' => ['/users/manage/region-report']],
                        ['label' => 'Скачать Главный', 'icon' => 'download', 'url' => ['/users/manage/download-report']],
                        ['label' => 'Скачать Регионы', 'icon' => 'download', 'url' => ['/users/manage/download-report', 'reportName' => 'region_report']],
                    ]],
                    ['label' => 'ОС', 'icon' => 'comments', 'url' => ['/feedbacks/manage']],
                    ['label' => 'Телеграм-рассылка', 'icon' => 'paper-plane', 'url' => ['/mails/telegram-sending/index']],
                    ['label' => 'Система', 'header' => true],
                    ['label' => 'Логин', 'url' => ['site/login'], 'icon' => 'sign-in-alt', 'visible' => Yii::$app->user->isGuest],
                    ['label' => 'Пользователи', 'icon' => 'user', 'url' => ['/users/manage']],
                    ['label' => 'Письма', 'icon' => 'envelope', 'url' => ['/mails/manage']],
                    //['label' => 'Debug', 'icon' => 'bug', 'url' => ['/debug']],
                    ['label' => 'Параметры', 'icon' => 'wrench', 'url' => ['/params/manage']],
                    ['label' => 'Файлы', 'icon' => 'file', 'url' => ['/files/manage']],
                    ['label' => 'API Логи', 'icon' => 'circle', 'url' => ['/logs/manage']],
                ],
            ]);
            ?>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>