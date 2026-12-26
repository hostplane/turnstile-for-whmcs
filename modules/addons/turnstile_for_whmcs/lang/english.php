<?php

/**
 * English texts of Turnstile for WHMCS.
 *
 * "visitor.*" are the notices a visitor can see; every other key belongs to the admin area.
 * Another language file needs only the keys it translates: missing keys fall back to this file.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

// Visitor notices
$_LANG['visitor.failed'] = 'The security check could not be completed. Please try again.';
$_LANG['visitor.throttled'] = 'Too many domain searches from your connection. Please wait a few minutes and try again.';

// Tabs
$_LANG['tab.overview'] = 'Overview';
$_LANG['tab.settings'] = 'Settings';
$_LANG['tab.forms'] = 'Forms';
$_LANG['tab.cloudflare'] = 'Cloudflare';
$_LANG['tab.diagnostics'] = 'Diagnostics';
$_LANG['tab.log'] = 'Log';

// Status labels
$_LANG['status.ok'] = 'OK';
$_LANG['status.info'] = 'Note';
$_LANG['status.warning'] = 'Warning';
$_LANG['status.error'] = 'Problem';
$_LANG['status.off'] = 'Off';

// Buttons
$_LANG['button.save'] = 'Save Changes';
$_LANG['button.delete'] = 'Delete';
$_LANG['button.add_form'] = 'Add Form';
$_LANG['button.connect'] = 'Connect';
$_LANG['button.disconnect'] = 'Disconnect';
$_LANG['button.apply'] = 'Apply';
$_LANG['button.use_widget'] = 'Use This Widget';
$_LANG['button.create_widget'] = 'Create Widget and Use It';
$_LANG['button.add_hostname'] = 'Add %s';
$_LANG['button.rotate_secret'] = 'Rotate Secret Key';
$_LANG['button.run_again'] = 'Run Again';
$_LANG['button.clear_log'] = 'Clear Log';

// Table columns
$_LANG['column.form'] = 'Form';
$_LANG['column.protection'] = 'Protection';
$_LANG['column.protect'] = 'Protect';
$_LANG['column.default_selector'] = 'Default selector';
$_LANG['column.custom_selector'] = 'Selector for your theme';
$_LANG['column.last_7_days'] = 'Last 7 days';
$_LANG['column.name'] = 'Name';
$_LANG['column.selector'] = 'CSS selector';
$_LANG['column.request'] = 'Request';
$_LANG['column.site_key'] = 'Site key';
$_LANG['column.hostnames'] = 'Host names';
$_LANG['column.mode'] = 'Mode';
$_LANG['column.status'] = 'Status';
$_LANG['column.check'] = 'Check';
$_LANG['column.finding'] = 'Finding';
$_LANG['column.time'] = 'Time (UTC)';
$_LANG['column.outcome'] = 'Outcome';
$_LANG['column.reason'] = 'Reason';
$_LANG['column.address'] = 'Address';
$_LANG['column.decision'] = 'Decision';

// Forms
$_LANG['form.login'] = 'Login';
$_LANG['form.login.help'] = 'Login page and the sign-in of existing customers during checkout.';
$_LANG['form.register'] = 'Registration';
$_LANG['form.register.help'] = 'Account registration page.';
$_LANG['form.password_reset'] = 'Password reset';
$_LANG['form.password_reset.help'] = 'Request for a password reset e-mail.';
$_LANG['form.checkout'] = 'Checkout';
$_LANG['form.checkout.help'] = 'Completion of an order in the shopping cart.';
$_LANG['form.contact'] = 'Contact';
$_LANG['form.contact.help'] = 'Contact form.';
$_LANG['form.ticket'] = 'Ticket submission';
$_LANG['form.ticket.help'] = 'New support ticket.';
$_LANG['form.domain_check'] = 'Domain search';
$_LANG['form.domain_check.help'] = 'Domain availability search and the domain step of a product order.';
$_LANG['form.domain_transfer'] = 'Domain transfer';
$_LANG['form.domain_transfer.help'] = 'Domain transfer eligibility check.';
$_LANG['form.whois'] = 'WHOIS lookup';

// Outcomes
$_LANG['outcome.passed'] = 'Passed';
$_LANG['outcome.passed.help'] = 'Submissions with a token Cloudflare confirmed.';
$_LANG['outcome.missing'] = 'No token';
$_LANG['outcome.missing.help'] = 'Submissions without a token, as scripts that post the form directly send them.';
$_LANG['outcome.failed'] = 'Rejected';
$_LANG['outcome.failed.help'] = 'Submissions with a token that Cloudflare rejected or that was issued for another site or form.';
$_LANG['outcome.unavailable'] = 'Unverified';
$_LANG['outcome.unavailable.help'] = 'Submissions that could not be verified because Cloudflare did not answer.';
$_LANG['outcome.throttled'] = 'Over limit';
$_LANG['outcome.throttled.help'] = 'Domain lookups refused because the visitor reached the lookup limit.';

// Overview
$_LANG['overview.setup.title'] = 'No form is protected yet.';
$_LANG['overview.setup.text'] = 'Enter the site key and the secret key of your widget under <a href="%s">Settings</a>, or connect your Cloudflare account under <a href="%s">Cloudflare</a> and let the module create the widget.';
$_LANG['overview.disabled'] = 'The protection is switched off in the settings. No form is protected.';
$_LANG['overview.active'] = 'The protection is active on %d forms.';
$_LANG['overview.findings'] = 'Needs Attention';
$_LANG['overview.all_checks'] = 'Run all checks, including the ones that contact Cloudflare';
$_LANG['overview.statistics'] = 'Statistics';
$_LANG['overview.period'] = '%d days';
$_LANG['overview.period.day'] = 'Today';
$_LANG['overview.statistics.note'] = 'Days are counted in UTC. The statistics require the event log to be enabled.';
$_LANG['overview.version'] = 'Turnstile for WHMCS %s &middot; <a href="https://github.com/hostplane/turnstile-for-whmcs" target="_blank" rel="noopener">Documentation and source</a>';

// Settings sections
$_LANG['section.general'] = 'General';
$_LANG['section.widget'] = 'Widget';
$_LANG['section.behaviour'] = 'Behaviour';
$_LANG['section.limits'] = 'Domain Lookup Limit';
$_LANG['section.limits.help'] = 'Every domain search and WHOIS lookup queries your registrar or a WHOIS server. The limit caps what one visitor can cause, whether or not the search form is protected.';
$_LANG['section.logging'] = 'Log and Statistics';
$_LANG['section.maintenance'] = 'Maintenance';
$_LANG['settings.secret_stored'] = 'Stored. Leave empty to keep it.';

// Settings
$_LANG['setting.enabled.label'] = 'Protection';
$_LANG['setting.enabled.help'] = 'Protect the selected forms. Untick to switch the module off without deactivating it.';
$_LANG['setting.site_key.label'] = 'Site key';
$_LANG['setting.site_key.help'] = 'Site key of the widget, from Cloudflare > Turnstile.';
$_LANG['setting.secret_key.label'] = 'Secret key';
$_LANG['setting.secret_key.help'] = 'Secret key of the widget. It is stored encrypted.';
$_LANG['setting.hostnames.label'] = 'Additional host names';
$_LANG['setting.hostnames.help'] = 'Host names a token may be issued for besides the host of the System URL, one per line. Needed only when the client area is reachable under more than one name.';
$_LANG['setting.verify_hostname.label'] = 'Host name check';
$_LANG['setting.verify_hostname.help'] = 'Accept a token only when it was solved on this site. Recommended: without it a token solved on any other site that uses your widget is accepted.';
$_LANG['setting.verify_action.label'] = 'Form check';
$_LANG['setting.verify_action.help'] = 'Accept a token only for the form it was solved on, so a token from the login form cannot be used to place an order.';

$_LANG['setting.widget_theme.label'] = 'Theme';
$_LANG['setting.widget_theme.help'] = 'Automatic matches the widget to the page: light on a light background, dark on a dark one.';
$_LANG['option.widget_theme.auto'] = 'Automatic';
$_LANG['option.widget_theme.light'] = 'Light';
$_LANG['option.widget_theme.dark'] = 'Dark';
$_LANG['setting.widget_size.label'] = 'Size';
$_LANG['setting.widget_size.help'] = 'Flexible fills the width of the form; compact suits narrow columns.';
$_LANG['option.widget_size.normal'] = 'Normal (300 px)';
$_LANG['option.widget_size.flexible'] = 'Flexible (full width)';
$_LANG['option.widget_size.compact'] = 'Compact (150 px)';
$_LANG['setting.widget_appearance.label'] = 'Appearance';
$_LANG['setting.widget_appearance.help'] = 'When the widget is visible on the forms a visitor fills in.';
$_LANG['option.widget_appearance.always'] = 'Always visible';
$_LANG['option.widget_appearance.interaction-only'] = 'Only when the visitor has to interact';
$_LANG['setting.background_appearance.label'] = 'Appearance on domain forms';
$_LANG['setting.background_appearance.help'] = 'The domain search runs inside the page; a widget that appears only when needed keeps it uncluttered.';
$_LANG['option.background_appearance.always'] = 'Always visible';
$_LANG['option.background_appearance.interaction-only'] = 'Only when the visitor has to interact';
$_LANG['setting.widget_language.label'] = 'Language';
$_LANG['setting.widget_language.help'] = 'Language of the widget.';
$_LANG['option.widget_language.client'] = 'Client area language';
$_LANG['option.widget_language.browser'] = 'Browser language';
$_LANG['setting.widget_alignment.label'] = 'Alignment';
$_LANG['setting.widget_alignment.help'] = 'Automatic centres the widget where the form centres its button.';
$_LANG['option.widget_alignment.auto'] = 'Automatic';
$_LANG['option.widget_alignment.start'] = 'Start';
$_LANG['option.widget_alignment.center'] = 'Centre';
$_LANG['option.widget_alignment.end'] = 'End';

$_LANG['setting.exempt_admins.label'] = 'Administrators';
$_LANG['setting.exempt_admins.help'] = 'Do not challenge browsers that are signed in to the admin area. To see the widget yourself, use a private window.';
$_LANG['setting.exempt_clients.label'] = 'Signed-in clients';
$_LANG['setting.exempt_clients.help'] = 'Do not challenge clients who are signed in.';
$_LANG['setting.ip_allowlist.label'] = 'Address allowlist';
$_LANG['setting.ip_allowlist.help'] = 'Addresses and CIDR ranges that are never challenged, one per line: monitoring, your office, API integrations that post forms.';
$_LANG['setting.fail_open_forms.label'] = 'Open during an outage';
$_LANG['setting.fail_open_forms.help'] = 'Forms that are let through while Cloudflare cannot be reached. Keep forms that create accounts, orders, tickets or e-mails closed.';
$_LANG['setting.verify_timeout.label'] = 'Verification timeout';
$_LANG['setting.verify_timeout.help'] = 'Seconds to wait for Cloudflare before a verification counts as unanswered.';
$_LANG['setting.send_remote_ip.label'] = 'Visitor address';
$_LANG['setting.send_remote_ip.help'] = 'Send the visitor\'s address to Cloudflare with the verification, which lets Cloudflare reject tokens solved elsewhere.';
$_LANG['setting.background_session_ttl.label'] = 'Domain form validity';
$_LANG['setting.background_session_ttl.help'] = 'Seconds a solved domain form stays valid in the visitor\'s session before the next search asks again.';

$_LANG['setting.lookup_limit.label'] = 'Lookups per visitor';
$_LANG['setting.lookup_limit.help'] = 'Domain lookups one visitor address may run per window; 0 for no limit. IPv6 visitors are counted per /64 network.';
$_LANG['setting.lookup_window.label'] = 'Window';
$_LANG['setting.lookup_window.help'] = 'Length of the window in seconds.';

$_LANG['setting.log_events.label'] = 'Event log';
$_LANG['setting.log_events.help'] = 'Count every check for the statistics and record the checks that did not pass.';
$_LANG['setting.log_store_ip.label'] = 'Visitor addresses';
$_LANG['setting.log_store_ip.help'] = 'Store the visitor\'s address with a recorded event.';
$_LANG['setting.log_activity.label'] = 'Activity log';
$_LANG['setting.log_activity.help'] = 'Also write recorded events to the WHMCS activity log.';
$_LANG['setting.log_hourly_cap.label'] = 'Events per hour';
$_LANG['setting.log_hourly_cap.help'] = 'Most events recorded per hour, so a flood of rejected requests cannot fill the log; 0 for no cap. The statistics keep counting.';
$_LANG['setting.log_retention_days.label'] = 'Retention';
$_LANG['setting.log_retention_days.help'] = 'Days events and statistics are kept. Older records are removed by the daily cron job.';

$_LANG['setting.purge_on_deactivate.label'] = 'Data on deactivation';
$_LANG['setting.purge_on_deactivate.help'] = 'Remove the settings, the log and the statistics when the module is deactivated.';

// Forms tab
$_LANG['forms.builtin'] = 'WHMCS Forms';
$_LANG['forms.builtin.help'] = 'The default selectors match the Six, Twenty-One and Nexus templates and the Standard Cart and Nexus Cart order forms. If your theme marks a form up differently, enter a CSS selector that finds it.';
$_LANG['forms.totals'] = '%d passed, %d refused';
$_LANG['forms.custom'] = 'Custom Forms';
$_LANG['forms.custom.help'] = 'Protect forms of other modules and custom pages. The widget is added to every form the selector finds. Give a request pattern to have the module verify the submission, or leave it empty and verify the token in your own code with <code>\Hostplane\TurnstileForWhmcs\Turnstile::verify()</code>.';
$_LANG['forms.custom.none'] = 'No custom forms.';
$_LANG['forms.custom.own_code'] = 'Verified in its own code';
$_LANG['forms.custom.name.help'] = 'Lower-case letters, digits, "-" and "_". The name appears in the log and is the widget action.';
$_LANG['forms.custom.selector.help'] = 'Finds the form element in the client area page.';
$_LANG['forms.custom.path.help'] = 'Path of the request that submits the form, relative to the WHMCS folder; "*" matches any characters. Only requests that are not GET are checked.';

// Cloudflare tab
$_LANG['cloudflare.connect'] = 'Connect a Cloudflare Account';
$_LANG['cloudflare.connect.help'] = 'With an API token the module creates the widget for this installation, keeps its host names and mode in step and rotates the secret key. The connection is optional: the module works with keys entered by hand.';
$_LANG['cloudflare.connect.step1'] = 'Open the <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" rel="noopener">API tokens of your Cloudflare profile</a> and create a custom token with the permission <strong>Account &gt; Turnstile &gt; Edit</strong>. It has to be a token of your user profile; Turnstile does not support account API tokens.';
$_LANG['cloudflare.connect.step2'] = 'Copy the <strong>Account ID</strong> from the account overview.';
$_LANG['cloudflare.connect.step3'] = 'Enter both below. The token is stored encrypted and is used only for the actions on this page.';
$_LANG['cloudflare.account_id'] = 'Account ID';
$_LANG['cloudflare.api_token'] = 'API token';
$_LANG['cloudflare.api_token.help'] = 'A token limited to Turnstile cannot read or change anything else in the account.';
$_LANG['cloudflare.widgets'] = 'Widgets';
$_LANG['cloudflare.widgets.help'] = 'Widgets of the account %s. This installation needs a widget that lists %s.';
$_LANG['cloudflare.widgets.none'] = 'The account has no widgets yet.';
$_LANG['cloudflare.in_use'] = 'In use';
$_LANG['cloudflare.modes.help'] = 'Managed lets Cloudflare decide whether a visitor has to tick a box. Non-interactive shows the widget without asking for interaction. Invisible shows nothing.';
$_LANG['cloudflare.rotate.help'] = 'Issues a new secret key and stores it. Cloudflare accepts the previous key for two more hours.';
$_LANG['cloudflare.create'] = 'Create a Widget';
$_LANG['cloudflare.create.help'] = 'Creates a widget for %s and the additional host names of the settings, and takes its keys into the settings.';
$_LANG['cloudflare.disconnect'] = 'Disconnect';
$_LANG['cloudflare.disconnect.help'] = 'Removes the stored account ID and API token. The widget keys stay in the settings and the protection keeps working.';
$_LANG['mode.managed'] = 'Managed';
$_LANG['mode.non-interactive'] = 'Non-interactive';
$_LANG['mode.invisible'] = 'Invisible';

// Diagnostics
$_LANG['diagnostics.help'] = 'The checks examine the configuration, contact Cloudflare and read the statistics of the last days.';
$_LANG['check.keys.title'] = 'Widget keys';
$_LANG['check.keys.ok'] = 'Site key and secret key are set and the protection is switched on.';
$_LANG['check.keys.missing'] = 'Site key or secret key is missing. Enter them under Settings, or connect Cloudflare and create a widget.';
$_LANG['check.keys.disabled'] = 'The keys are set, but the protection is switched off under Settings.';
$_LANG['check.test_keys.title'] = 'Test keys';
$_LANG['check.test_keys.in_use'] = 'The site key is one of Cloudflare\'s test keys, which let every visitor pass or fail regardless of who they are. Replace the keys before going live.';
$_LANG['check.secret.title'] = 'Secret key';
$_LANG['check.secret.ok'] = 'Cloudflare accepts the secret key and answers verifications.';
$_LANG['check.secret.rejected'] = 'Cloudflare does not accept the secret key, so every submission is refused. Copy the key again from Cloudflare > Turnstile, or use the Cloudflare tab.';
$_LANG['check.secret.unreachable'] = 'The server cannot reach challenges.cloudflare.com. Allow outgoing HTTPS to it in the server\'s firewall; until then only the forms open during an outage work.';
$_LANG['check.builtin_captcha.title'] = 'WHMCS CAPTCHA';
$_LANG['check.builtin_captcha.ok'] = 'The built-in CAPTCHA is off, so visitors are asked once.';
$_LANG['check.builtin_captcha.enabled'] = 'The built-in CAPTCHA is on and asks visitors a second time. Set General Settings > Security > CAPTCHA Form Protection to "Always Off".';
$_LANG['check.system_url.title'] = 'System URL';
$_LANG['check.system_url.ok'] = 'The System URL uses HTTPS.';
$_LANG['check.system_url.insecure'] = 'The System URL does not use HTTPS. Tokens and form data travel unencrypted; switch the installation to HTTPS.';
$_LANG['check.hostname.title'] = 'Host name check';
$_LANG['check.hostname.ok'] = 'Tokens are accepted for: %s.';
$_LANG['check.hostname.disabled'] = 'The host name check is off, so a token solved on another site that uses your widget is accepted. Switch it on under Settings unless you are testing with Cloudflare\'s test keys.';
$_LANG['check.visitor_address.title'] = 'Visitor address';
$_LANG['check.visitor_address.direct'] = 'Visitors connect directly; your address is seen as %s.';
$_LANG['check.visitor_address.proxied'] = 'WHMCS resolves the visitor address behind your proxy; your address is seen as %s.';
$_LANG['check.visitor_address.internal'] = 'WHMCS sees every visitor as %s, the address of a proxy in front of it. The lookup limit and the address allowlist then apply to all visitors at once. Add the proxy under General Settings > Security > Trusted Proxies and select its IP header.';
$_LANG['check.fail_open.title'] = 'Outage behaviour';
$_LANG['check.fail_open.ok'] = 'Forms that create accounts, orders, tickets or e-mails stay closed while Cloudflare cannot be reached.';
$_LANG['check.fail_open.risky'] = 'These forms are let through unverified while Cloudflare cannot be reached: %s. An outage would leave them open to automated submissions; keep only the login open.';
$_LANG['check.lookup_limit.title'] = 'Domain lookup limit';
$_LANG['check.lookup_limit.ok'] = 'A visitor can run %d domain lookups in %d seconds.';
$_LANG['check.lookup_limit.unlimited'] = 'Domain lookups are unlimited. A visitor who solves the widget once can query your registrar without bound; set a limit under Settings.';
$_LANG['check.logging.title'] = 'Event log';
$_LANG['check.logging.disabled'] = 'The event log is off: there are no statistics, and the check that detects forms without a widget cannot run.';
$_LANG['check.coverage.title'] = 'Widget on the form';
$_LANG['check.coverage.no_tokens'] = 'The form "%s" received %d submissions without a token and none with one in the last %d days. If real visitors are affected, the widget does not appear on the form: open it in a private window and, if the widget is missing, set a selector for your theme under Forms.';
$_LANG['check.cloudflare.title'] = 'Cloudflare widget';
$_LANG['check.cloudflare.ok'] = 'The widget "%s" lists this host name; mode: %s.';
$_LANG['check.cloudflare.not_connected'] = 'No Cloudflare account is connected. The connection is optional; with it this check also verifies the host names and mode of the widget.';
$_LANG['check.cloudflare.failed'] = 'The Cloudflare API refused the request: %s';
$_LANG['check.cloudflare.hostname_missing'] = 'The widget "%s" does not list %s, so Cloudflare shows visitors an error instead of the widget. Add the host name on the Cloudflare tab.';
$_LANG['check.cloudflare.widget_elsewhere'] = 'The site key in use does not belong to the connected account.';

// Log
$_LANG['log.help'] = 'Checks that did not pass, newest first. Passed checks are counted in the statistics only.';
$_LANG['log.disabled'] = 'The event log is switched off under Settings.';
$_LANG['log.empty'] = 'No events recorded.';
$_LANG['log.allowed'] = 'Let through';
$_LANG['log.refused'] = 'Refused';
$_LANG['log.page'] = 'Page %d of %d';
$_LANG['log.newer'] = 'Newer';
$_LANG['log.older'] = 'Older';

// Messages
$_LANG['flash.unknown_action'] = 'Unknown action.';
$_LANG['flash.settings_saved'] = 'The settings were saved.';
$_LANG['flash.invalid_ranges'] = 'These allowlist entries are not addresses or CIDR ranges and were left out: %s';
$_LANG['flash.forms_saved'] = 'The forms were saved.';
$_LANG['flash.custom_form_invalid'] = 'A custom form needs a name and a CSS selector.';
$_LANG['flash.custom_form_exists'] = 'A form named "%s" already exists.';
$_LANG['flash.custom_form_added'] = 'The form "%s" was added.';
$_LANG['flash.custom_form_deleted'] = 'The form "%s" was deleted.';
$_LANG['flash.log_cleared'] = 'The log was cleared.';
$_LANG['flash.cloudflare_error'] = 'Cloudflare: %s';
$_LANG['flash.cloudflare_credentials_invalid'] = 'Enter the 32-character account ID and an API token.';
$_LANG['flash.cloudflare_connected'] = 'The Cloudflare account is connected. Widgets in the account: %d.';
$_LANG['flash.cloudflare_disconnected'] = 'The Cloudflare account was disconnected.';
$_LANG['flash.cloudflare_widget_adopted'] = 'The keys of the widget "%s" were taken into the settings.';
$_LANG['flash.cloudflare_hostname_missing'] = 'The widget does not list %s yet. Add the host name in the widget list.';
$_LANG['flash.cloudflare_hostname_added'] = '%s was added to the widget "%s".';
$_LANG['flash.cloudflare_mode_set'] = 'The widget "%s" now runs in %s mode.';
$_LANG['flash.cloudflare_secret_rotated'] = 'A new secret key was issued and stored. Cloudflare accepts the previous key for two more hours.';
