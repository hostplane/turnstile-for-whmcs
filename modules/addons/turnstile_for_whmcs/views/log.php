<?php

/**
 * Log: the checks that did not pass, newest first.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var list<array{created_at: string, form: string, outcome: string, reason: string, allowed: bool, ip: string, path: string}> $events
 * @var int $page
 * @var int $pages
 * @var bool $enabled
 */

?>
<?php if (!$enabled) : ?>
    <div class="alert alert-info"><?= $view->t('log.disabled') ?></div>
<?php endif; ?>
<p><?= $view->t('log.help') ?></p>
<table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
    <tr>
        <th width="150"><?= $view->t('column.time') ?></th>
        <th><?= $view->t('column.form') ?></th>
        <th><?= $view->t('column.outcome') ?></th>
        <th><?= $view->t('column.reason') ?></th>
        <th><?= $view->t('column.request') ?></th>
        <th><?= $view->t('column.address') ?></th>
        <th><?= $view->t('column.decision') ?></th>
    </tr>
    <?php foreach ($events as $event) : ?>
        <tr>
            <td><?= $view->e($event['created_at']) ?></td>
            <td><?= $view->has('form.' . $event['form']) ? $view->t('form.' . $event['form']) : $view->e($event['form']) ?></td>
            <td><?= $view->has('outcome.' . $event['outcome']) ? $view->t('outcome.' . $event['outcome']) : $view->e($event['outcome']) ?></td>
            <td><?= $view->e($event['reason']) ?></td>
            <td><code><?= $view->e($event['path']) ?></code></td>
            <td><?= $view->e($event['ip']) ?></td>
            <td><?= $event['allowed'] ? $view->t('log.allowed') : $view->t('log.refused') ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($events === []) : ?>
        <tr><td colspan="7" class="text-center text-muted"><?= $view->t('log.empty') ?></td></tr>
    <?php endif; ?>
</table>
<?php if ($pages > 1) : ?>
    <ul class="pager">
        <?php if ($page > 1) : ?>
            <li class="previous"><a href="<?= $view->url('log', ['page' => $page - 1]) ?>">&laquo; <?= $view->t('log.newer') ?></a></li>
        <?php endif; ?>
        <li><?= $view->t('log.page', $page, $pages) ?></li>
        <?php if ($page < $pages) : ?>
            <li class="next"><a href="<?= $view->url('log', ['page' => $page + 1]) ?>"><?= $view->t('log.older') ?> &raquo;</a></li>
        <?php endif; ?>
    </ul>
<?php endif; ?>
<?php if ($events !== []) : ?>
    <form method="post" action="<?= $view->url('log') ?>">
        <?= $view->action('clear_log') ?>
        <button type="submit" class="btn btn-danger"><?= $view->t('button.clear_log') ?></button>
    </form>
<?php endif; ?>
