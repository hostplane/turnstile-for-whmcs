<?php

/**
 * Diagnostics: every check with what was found and what to do about it.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var list<\Hostplane\TurnstileForWhmcs\Diagnostics\Check> $checks
 */

?>
<p><?= $view->t('diagnostics.help') ?></p>
<table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
    <tr>
        <th width="90"><?= $view->t('column.status') ?></th>
        <th width="220"><?= $view->t('column.check') ?></th>
        <th><?= $view->t('column.finding') ?></th>
    </tr>
    <?php foreach ($checks as $check) : ?>
        <tr>
            <td><?= $view->status($check->status) ?></td>
            <td><strong><?= $view->t('check.' . $check->id . '.title') ?></strong></td>
            <td><?= $view->t('check.' . $check->id . '.' . $check->message, ...$check->arguments) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<p><a class="btn btn-default" href="<?= $view->url('diagnostics') ?>"><?= $view->t('button.run_again') ?></a></p>
