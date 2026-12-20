<?php

/**
 * Settings, one table per section.
 *
 * @var \Hostplane\TurnstileForWhmcs\Admin\View $view
 * @var \Hostplane\TurnstileForWhmcs\Config\Settings $settings
 * @var array<string, array<string, string>> $sections
 * @var array<string, \Hostplane\TurnstileForWhmcs\Form\ProtectedForm> $forms
 */

use Hostplane\TurnstileForWhmcs\Admin\SettingsLayout;
use Hostplane\TurnstileForWhmcs\Config\Settings;

?>
<form method="post" action="<?= $view->url('settings') ?>" autocomplete="off">
    <?= $view->action('save_settings') ?>
    <?php foreach ($sections as $section => $controls) : ?>
        <h2><?= $view->t('section.' . $section) ?></h2>
        <?php if ($view->has('section.' . $section . '.help')) : ?>
            <p><?= $view->t('section.' . $section . '.help') ?></p>
        <?php endif; ?>
        <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
            <?php foreach ($controls as $key => $control) : ?>
                <?php $definition = Settings::DEFINITIONS[$key]; ?>
                <tr>
                    <td class="fieldlabel" width="25%"><label for="setting-<?= $key ?>"><?= $view->t('setting.' . $key . '.label') ?></label></td>
                    <td class="fieldarea">
                        <?php if ($control === SettingsLayout::TOGGLE) : ?>
                            <label class="checkbox-inline">
                                <input type="checkbox" id="setting-<?= $key ?>" name="<?= $key ?>" value="1"<?= $settings->bool($key) ? ' checked' : '' ?>>
                                <?= $view->t('setting.' . $key . '.help') ?>
                            </label>
                        <?php elseif ($control === SettingsLayout::SELECT) : ?>
                            <select id="setting-<?= $key ?>" name="<?= $key ?>" class="form-control select-inline">
                                <?php foreach ($definition['options'] ?? [] as $option) : ?>
                                    <option value="<?= $view->e($option) ?>"<?= $settings->string($key) === $option ? ' selected' : '' ?>>
                                        <?= $view->t('option.' . $key . '.' . $option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($control === SettingsLayout::FORMS) : ?>
                            <?php foreach ($forms as $form) : ?>
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="<?= $key ?>[]" value="<?= $view->e($form->id) ?>"<?= in_array($form->id, $settings->list($key), true) ? ' checked' : '' ?>>
                                    <?= $view->has('form.' . $form->id) ? $view->t('form.' . $form->id) : $view->e($form->id) ?>
                                </label>
                            <?php endforeach; ?>
                        <?php elseif ($control === SettingsLayout::TEXTAREA) : ?>
                            <textarea id="setting-<?= $key ?>" name="<?= $key ?>" rows="3" class="form-control input-500"><?= $view->e(implode("\n", $settings->list($key))) ?></textarea>
                        <?php elseif ($control === SettingsLayout::PASSWORD) : ?>
                            <input type="password" id="setting-<?= $key ?>" name="<?= $key ?>" value="" class="form-control input-400 input-inline" autocomplete="new-password"
                                   placeholder="<?= $settings->string($key) !== '' ? $view->t('settings.secret_stored') : '' ?>">
                        <?php elseif ($control === SettingsLayout::NUMBER) : ?>
                            <input type="number" id="setting-<?= $key ?>" name="<?= $key ?>" value="<?= $settings->int($key) ?>" class="form-control input-100 input-inline"
                                   min="<?= (int) ($definition['min'] ?? 0) ?>" max="<?= (int) ($definition['max'] ?? PHP_INT_MAX) ?>">
                        <?php else : ?>
                            <input type="text" id="setting-<?= $key ?>" name="<?= $key ?>" value="<?= $view->e($settings->string($key)) ?>" class="form-control input-400 input-inline">
                        <?php endif; ?>
                        <?php if ($control !== SettingsLayout::TOGGLE) : ?>
                            <p class="help-block"><?= $view->t('setting.' . $key . '.help') ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>
    <div class="btn-container">
        <button type="submit" class="btn btn-primary"><?= $view->t('button.save') ?></button>
    </div>
</form>
