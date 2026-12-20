<?php

/**
 * Overview: state of the protection, findings that need attention and the statistics.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var \Hostplane\TurnstileForWhmcs\Config\Settings $settings
 * @var string $version
 * @var int $days
 * @var list<int> $periods
 * @var array<string, array<string, int>> $totals
 * @var array<string, \Hostplane\TurnstileForWhmcs\Form\ProtectedForm> $forms
 * @var list<string> $protected
 * @var list<\Hostplane\TurnstileForWhmcs\Diagnostics\Check> $checks
 */

$outcomes = ['passed', 'missing', 'failed', 'unavailable', 'throttled'];
$rows = array_unique(array_merge(array_keys($forms), array_keys($totals)));
?>
<?php if (!$settings->hasKeys()) : ?>
    <div class="alert alert-warning">
        <strong><?= $view->t('overview.setup.title') ?></strong>
        <?= $view->html('overview.setup.text', $view->url('settings'), $view->url('cloudflare')) ?>
    </div>
<?php elseif (!$settings->bool('enabled')) : ?>
    <div class="alert alert-warning"><?= $view->t('overview.disabled') ?></div>
<?php else : ?>
    <div class="alert alert-success"><?= $view->t('overview.active', count($protected)) ?></div>
<?php endif; ?>

<?php if ($checks !== []) : ?>
    <h2><?= $view->t('overview.findings') ?></h2>
    <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
        <?php foreach ($checks as $check) : ?>
            <tr>
                <td width="90"><?= $view->status($check->status) ?></td>
                <td width="220"><strong><?= $view->t('check.' . $check->id . '.title') ?></strong></td>
                <td><?= $view->t('check.' . $check->id . '.' . $check->message, ...$check->arguments) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p><a href="<?= $view->url('diagnostics') ?>"><?= $view->t('overview.all_checks') ?></a></p>
<?php endif; ?>

<h2><?= $view->t('overview.statistics') ?></h2>
<p>
    <?php foreach ($periods as $period) : ?>
        <a class="btn btn-sm <?= $period === $days ? 'btn-primary' : 'btn-default' ?>" href="<?= $view->url('overview', ['days' => $period]) ?>">
            <?= $period === 1 ? $view->t('overview.period.day') : $view->t('overview.period', $period) ?>
        </a>
    <?php endforeach; ?>
</p>
<table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
    <tr>
        <th><?= $view->t('column.form') ?></th>
        <th><?= $view->t('column.protection') ?></th>
        <?php foreach ($outcomes as $outcome) : ?>
            <th title="<?= $view->t('outcome.' . $outcome . '.help') ?>"><?= $view->t('outcome.' . $outcome) ?></th>
        <?php endforeach; ?>
    </tr>
    <?php foreach ($rows as $id) : ?>
        <tr>
            <td><?= $view->has('form.' . $id) ? $view->t('form.' . $id) : $view->e($id) ?></td>
            <td><?= in_array($id, $protected, true) ? $view->status('ok') : '<span class="label label-default">' . $view->t('status.off') . '</span>' ?></td>
            <?php foreach ($outcomes as $outcome) : ?>
                <td><?= (int) ($totals[$id][$outcome] ?? 0) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted"><?= $view->t('overview.statistics.note') ?></p>
<p class="text-muted"><?= $view->html('overview.version', $version) ?></p>
