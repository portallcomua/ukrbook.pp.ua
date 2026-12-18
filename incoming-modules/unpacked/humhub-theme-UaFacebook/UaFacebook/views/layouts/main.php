<?php
/**
 * Основний layout теми UaFacebook.
 * Шапка: маленький логотип зліва + пошук + іконки праворуч,
 * під шапкою — смуга українського прапора на всю ширину.
 * Далі — три колонки (ліве меню / стрічка / права колонка).
 *
 * @var string $content
 */
use humhub\widgets\TopMenu;
use humhub\widgets\TopMenuRightWidget;
use humhub\widgets\LayoutAddons;

$this->beginContent('@humhub/views/layouts/main.php');
?>
<header class="ua-header">
    <nav id="topbar-first" class="navbar">
        <div class="container-fluid d-flex align-items-center" style="gap:16px;height:56px;">
            <a class="ua-logo" href="<?= Yii::$app->homeUrl ?>">
                <img src="<?= $this->theme->getBaseUrl() ?>/images/logo.png" alt="Логотип спільноти">
            </a>
            <div class="ua-topbar-search flex-grow-1" style="max-width:320px;">
                <form action="<?= \yii\helpers\Url::to(['/search']) ?>" method="get">
                    <input type="text" name="keyword" placeholder="Пошук у спільноті">
                </form>
            </div>
            <div class="flex-grow-1"><?= TopMenu::widget() ?></div>
            <div class="ms-auto"><?= TopMenuRightWidget::widget() ?></div>
        </div>
    </nav>
    <?php if (Yii::$app->view->theme->variable('uaFlagBar', true)): ?>
        <div class="ua-flagbar" role="presentation" aria-hidden="true"></div>
    <?php endif; ?>
</header>

<div class="ua-layout">
    <aside class="ua-col-left"><?= $this->render('_sidebar-left') ?></aside>
    <main class="ua-col-center"><?= $content ?></main>
    <aside class="ua-col-right"><?= $this->render('_sidebar-right') ?></aside>
</div>

<?= LayoutAddons::widget() ?>
<?php $this->endContent(); ?>
