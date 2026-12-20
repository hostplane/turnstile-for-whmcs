<?php

/**
 * Frame of the module's admin page: messages, tabs and the active tab's content.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var list<string> $tabs
 * @var string $activeTab
 * @var list<array{type: string, message: string}> $messages
 * @var string $content
 */

$alertClasses = ['success' => 'alert-success', 'warning' => 'alert-warning', 'error' => 'alert-danger'];
?>
<div class="turnstile-for-whmcs-admin">
    <?php foreach ($messages as $message) : ?>
        <div class="alert <?= $alertClasses[$message['type']] ?? 'alert-info' ?>" role="alert"><?= $view->e($message['message']) ?></div>
    <?php endforeach; ?>

    <ul class="nav nav-tabs admin-tabs" role="tablist">
        <?php foreach ($tabs as $tab) : ?>
            <li<?= $tab === $activeTab ? ' class="active"' : '' ?>>
                <a href="<?= $view->url($tab) ?>"><?= $view->t('tab.' . $tab) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="tab-content admin-tabs">
        <div class="tab-pane active">
            <?= $content ?>
        </div>
    </div>
</div>
