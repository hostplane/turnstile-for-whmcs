<?php

/**
 * Cloudflare connection: manage the account's Turnstile widgets without leaving WHMCS.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var bool $connected
 * @var string $accountId
 * @var string $siteKey
 * @var string $hostname
 * @var list<string> $modes
 * @var list<\Hostplane\TurnstileForWhmcs\Cloudflare\Widget> $widgets
 * @var string $error
 */

?>
<?php if (!$connected) : ?>
    <h2><?= $view->t('cloudflare.connect') ?></h2>
    <p><?= $view->t('cloudflare.connect.help') ?></p>
    <ol>
        <li><?= $view->html('cloudflare.connect.step1') ?></li>
        <li><?= $view->html('cloudflare.connect.step2') ?></li>
        <li><?= $view->t('cloudflare.connect.step3') ?></li>
    </ol>
    <form method="post" action="<?= $view->url('cloudflare') ?>" autocomplete="off">
        <?= $view->action('cloudflare_connect') ?>
        <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
            <tr>
                <td class="fieldlabel" width="25%"><label for="cf-account-id"><?= $view->t('cloudflare.account_id') ?></label></td>
                <td class="fieldarea">
                    <input type="text" id="cf-account-id" name="cf_account_id" class="form-control input-400 input-inline" maxlength="32" required>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel"><label for="cf-api-token"><?= $view->t('cloudflare.api_token') ?></label></td>
                <td class="fieldarea">
                    <input type="password" id="cf-api-token" name="cf_api_token" class="form-control input-400 input-inline" autocomplete="new-password" required>
                    <p class="help-block"><?= $view->t('cloudflare.api_token.help') ?></p>
                </td>
            </tr>
        </table>
        <div class="btn-container">
            <button type="submit" class="btn btn-primary"><?= $view->t('button.connect') ?></button>
        </div>
    </form>
<?php else : ?>
    <?php if ($error !== '') : ?>
        <div class="alert alert-danger"><?= $view->t('flash.cloudflare_error', $error) ?></div>
    <?php endif; ?>

    <h2><?= $view->t('cloudflare.widgets') ?></h2>
    <p><?= $view->t('cloudflare.widgets.help', $accountId, $hostname) ?></p>
    <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
        <tr>
            <th><?= $view->t('column.name') ?></th>
            <th><?= $view->t('column.site_key') ?></th>
            <th><?= $view->t('column.hostnames') ?></th>
            <th><?= $view->t('column.mode') ?></th>
            <th></th>
        </tr>
        <?php foreach ($widgets as $widget) : ?>
            <?php $inUse = $widget->siteKey === $siteKey; ?>
            <tr>
                <td>
                    <strong><?= $view->e($widget->name) ?></strong>
                    <?= $inUse ? '<span class="label label-success">' . $view->t('cloudflare.in_use') . '</span>' : '' ?>
                </td>
                <td><code><?= $view->e($widget->siteKey) ?></code></td>
                <td>
                    <?= $view->e(implode(', ', $widget->domains)) ?>
                    <?php if (!$widget->covers($hostname)) : ?>
                        <form method="post" action="<?= $view->url('cloudflare') ?>" class="inline">
                            <?= $view->action('cloudflare_add_hostname') ?>
                            <input type="hidden" name="site_key" value="<?= $view->e($widget->siteKey) ?>">
                            <button type="submit" class="btn btn-default btn-xs"><?= $view->t('button.add_hostname', $hostname) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" action="<?= $view->url('cloudflare') ?>" class="form-inline">
                        <?= $view->action('cloudflare_set_mode') ?>
                        <input type="hidden" name="site_key" value="<?= $view->e($widget->siteKey) ?>">
                        <select name="mode" class="form-control input-sm">
                            <?php foreach ($modes as $mode) : ?>
                                <option value="<?= $view->e($mode) ?>"<?= $mode === $widget->mode ? ' selected' : '' ?>><?= $view->t('mode.' . $mode) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-default btn-sm"><?= $view->t('button.apply') ?></button>
                    </form>
                </td>
                <td>
                    <?php if ($inUse) : ?>
                        <form method="post" action="<?= $view->url('cloudflare') ?>">
                            <?= $view->action('cloudflare_rotate_secret') ?>
                            <button type="submit" class="btn btn-default btn-sm" title="<?= $view->t('cloudflare.rotate.help') ?>"><?= $view->t('button.rotate_secret') ?></button>
                        </form>
                    <?php else : ?>
                        <form method="post" action="<?= $view->url('cloudflare') ?>">
                            <?= $view->action('cloudflare_use_widget') ?>
                            <input type="hidden" name="site_key" value="<?= $view->e($widget->siteKey) ?>">
                            <button type="submit" class="btn btn-primary btn-sm"><?= $view->t('button.use_widget') ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($widgets === []) : ?>
            <tr><td colspan="5" class="text-center text-muted"><?= $view->t('cloudflare.widgets.none') ?></td></tr>
        <?php endif; ?>
    </table>
    <p class="text-muted"><?= $view->t('cloudflare.modes.help') ?></p>

    <h2><?= $view->t('cloudflare.create') ?></h2>
    <p><?= $view->t('cloudflare.create.help', $hostname) ?></p>
    <form method="post" action="<?= $view->url('cloudflare') ?>">
        <?= $view->action('cloudflare_create_widget') ?>
        <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
            <tr>
                <td class="fieldlabel" width="25%"><label for="cf-widget-name"><?= $view->t('column.name') ?></label></td>
                <td class="fieldarea"><input type="text" id="cf-widget-name" name="name" value="<?= $view->e($hostname) ?>" class="form-control input-400 input-inline" maxlength="254"></td>
            </tr>
            <tr>
                <td class="fieldlabel"><label for="cf-widget-mode"><?= $view->t('column.mode') ?></label></td>
                <td class="fieldarea">
                    <select id="cf-widget-mode" name="mode" class="form-control select-inline">
                        <?php foreach ($modes as $mode) : ?>
                            <option value="<?= $view->e($mode) ?>"><?= $view->t('mode.' . $mode) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        </table>
        <div class="btn-container">
            <button type="submit" class="btn btn-primary"><?= $view->t('button.create_widget') ?></button>
        </div>
    </form>

    <h2><?= $view->t('cloudflare.disconnect') ?></h2>
    <p><?= $view->t('cloudflare.disconnect.help') ?></p>
    <form method="post" action="<?= $view->url('cloudflare') ?>">
        <?= $view->action('cloudflare_disconnect') ?>
        <button type="submit" class="btn btn-danger"><?= $view->t('button.disconnect') ?></button>
    </form>
<?php endif; ?>
