<?php

/**
 * Protected forms: the built-in forms with their switches and selectors, and the custom forms.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var \Hostplane\TurnstileForWhmcs\Config\Settings $settings
 * @var array<string, \Hostplane\TurnstileForWhmcs\Form\ProtectedForm> $builtIn
 * @var array<string, \Hostplane\TurnstileForWhmcs\Form\ProtectedForm> $forms
 * @var array<string, string> $overrides
 * @var array<string, array<string, int>> $totals
 */

$enabled = $settings->list('forms');
$custom = array_filter($forms, static fn ($form): bool => $form->custom);
?>
<h2><?= $view->t('forms.builtin') ?></h2>
<p><?= $view->t('forms.builtin.help') ?></p>
<form method="post" action="<?= $view->url('forms') ?>">
    <?= $view->action('save_forms') ?>
    <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
        <tr>
            <th width="60"><?= $view->t('column.protect') ?></th>
            <th><?= $view->t('column.form') ?></th>
            <th><?= $view->t('column.default_selector') ?></th>
            <th><?= $view->t('column.custom_selector') ?></th>
            <th width="120"><?= $view->t('column.last_7_days') ?></th>
        </tr>
        <?php foreach ($builtIn as $id => $form) : ?>
            <tr>
                <td class="text-center">
                    <input type="checkbox" name="forms[]" value="<?= $view->e($id) ?>"<?= in_array($id, $enabled, true) ? ' checked' : '' ?>>
                </td>
                <td>
                    <strong><?= $view->t('form.' . $id) ?></strong><br>
                    <span class="text-muted"><?= $view->t('form.' . $id . '.help') ?></span>
                </td>
                <td><code><?= $view->e(implode(', ', $form->selectors)) ?></code></td>
                <td><input type="text" name="selector[<?= $view->e($id) ?>]" value="<?= $view->e((string) ($overrides[$id] ?? '')) ?>" class="form-control"></td>
                <td>
                    <?= $view->t('forms.totals', (int) ($totals[$id]['passed'] ?? 0), (int) ($totals[$id]['missing'] ?? 0) + (int) ($totals[$id]['failed'] ?? 0)) ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <div class="btn-container">
        <button type="submit" class="btn btn-primary"><?= $view->t('button.save') ?></button>
    </div>
</form>

<h2><?= $view->t('forms.custom') ?></h2>
<p><?= $view->html('forms.custom.help') ?></p>
<table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
    <tr>
        <th><?= $view->t('column.name') ?></th>
        <th><?= $view->t('column.selector') ?></th>
        <th><?= $view->t('column.request') ?></th>
        <th width="100"></th>
    </tr>
    <?php foreach ($custom as $form) : ?>
        <tr>
            <td><code><?= $view->e($form->id) ?></code></td>
            <td><code><?= $view->e($form->selectors[0]) ?></code></td>
            <td><?= $form->path !== '' ? '<code>' . $view->e($form->path) . '</code>' : $view->t('forms.custom.own_code') ?></td>
            <td>
                <form method="post" action="<?= $view->url('forms') ?>">
                    <?= $view->action('delete_custom_form') ?>
                    <input type="hidden" name="id" value="<?= $view->e($form->id) ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><?= $view->t('button.delete') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if ($custom === []) : ?>
        <tr><td colspan="4" class="text-center text-muted"><?= $view->t('forms.custom.none') ?></td></tr>
    <?php endif; ?>
</table>

<form method="post" action="<?= $view->url('forms') ?>">
    <?= $view->action('add_custom_form') ?>
    <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
        <tr>
            <td class="fieldlabel" width="25%"><label for="custom-id"><?= $view->t('column.name') ?></label></td>
            <td class="fieldarea">
                <input type="text" id="custom-id" name="id" class="form-control input-250 input-inline" maxlength="32" required>
                <p class="help-block"><?= $view->t('forms.custom.name.help') ?></p>
            </td>
        </tr>
        <tr>
            <td class="fieldlabel"><label for="custom-selector"><?= $view->t('column.selector') ?></label></td>
            <td class="fieldarea">
                <input type="text" id="custom-selector" name="selector" class="form-control input-400 input-inline" placeholder="form#my-form" required>
                <p class="help-block"><?= $view->t('forms.custom.selector.help') ?></p>
            </td>
        </tr>
        <tr>
            <td class="fieldlabel"><label for="custom-path"><?= $view->t('column.request') ?></label></td>
            <td class="fieldarea">
                <input type="text" id="custom-path" name="path" class="form-control input-400 input-inline" placeholder="/index.php?m=my_module*">
                <p class="help-block"><?= $view->t('forms.custom.path.help') ?></p>
            </td>
        </tr>
    </table>
    <div class="btn-container">
        <button type="submit" class="btn btn-default"><?= $view->t('button.add_form') ?></button>
    </div>
</form>
