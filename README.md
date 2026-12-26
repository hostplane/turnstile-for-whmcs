# Turnstile for WHMCS

[Cloudflare Turnstile](https://www.cloudflare.com/application-services/products/turnstile/) for the
WHMCS client area. The module adds the widget to the forms bots go after and checks every submission
on the server before WHMCS handles it. It installs as an addon module; no template or core file is
edited.

- Protects login, registration, password reset, checkout, contact, ticket, domain search and domain
  transfer, plus any form you add by CSS selector.
- Works with the stock Twenty-One, Nexus and Six themes and the Standard Cart and Nexus Cart order
  forms. Custom themes are covered as long as they keep the stock form markup; if one does not, the
  selector of that form can be changed in the admin area.
- Checks the host name and the form each token was issued for, so a token solved on another site or
  another form is refused.
- Limits how many domain lookups one visitor can run.
- Connects to your Cloudflare account to create the widget, add the host name and rotate the secret
  key without leaving WHMCS.
- Diagnostics that explain what is wrong and what to do about it, statistics per form and an event log.

## Requirements

- WHMCS 8.6 or later (tested on 8.13.8 and 9.1.3)
- PHP 8.1 or later with the cURL extension
- A Cloudflare account; Turnstile is free

The site does not have to be proxied through Cloudflare, and the module does not depend on a
particular web server or hosting panel.

## Installation

1. Download the [latest archive](https://github.com/hostplane/turnstile-for-whmcs/releases/latest/download/turnstile-for-whmcs.zip)
   and extract it into the WHMCS directory. The module ends up in `modules/addons/turnstile_for_whmcs`.
2. In the admin area open **System Settings > Addon Modules**, activate **Turnstile for WHMCS** and
   give your administrator role access to it.
3. Open **Addons > Turnstile for WHMCS**.
4. Either paste the site key and secret key of a widget under **Settings**, or connect your account
   under **Cloudflare** and let the module create the widget.
5. Switch **Protection** on and look at **Diagnostics**.

If the CAPTCHA built into WHMCS is enabled, turn it off (**System Settings > General Settings >
Security**); otherwise visitors are asked twice.

To try the module without a Cloudflare account, use
[Cloudflare's test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).
Diagnostics reports when test keys are in use, so they are not forgotten in production.

### Updating

Replace the module directory with the new version. Settings and the log are kept.

## How it works

The widget is added in the browser: a small script finds the protected forms on the page and renders
Turnstile above their submit button. The check happens on the server. The module's hook file is
loaded on every client area request before WHMCS acts on it, so a submission without a valid token is
turned away before a login is attempted, an account is created or an order is placed. The visitor
returns to the form with a message; AJAX requests receive a JSON error.

Domain search and transfer are handled differently because WHMCS runs them as a series of background
requests. The visitor solves one challenge and the session stays verified for a configurable time.

## Settings

| Section | What it controls |
| --- | --- |
| General | Widget keys, additional host names, host name and form checks |
| Widget | Theme, size, appearance mode, language and alignment |
| Behaviour | Who is not challenged (administrators, signed-in clients, an address allowlist), which forms stay open while Cloudflare cannot be reached, verification timeout |
| Domain Lookup Limit | Lookups per visitor and the length of the window |
| Log and Statistics | Event log, whether visitor addresses are stored, retention |
| Maintenance | Whether deactivating the module removes its data |

Every setting has a short explanation next to it in the admin area. The secret key and the Cloudflare
API token are stored encrypted with the WHMCS encryption key and are never printed back.

### When Cloudflare cannot be reached

By default only the login form stays open during an outage, so clients can still sign in. The forms
that create something (registration, checkout, contact, ticket) stay closed, because an outage is
exactly when a bot would get through. This can be changed per form.

## Cloudflare connection

The connection is optional. With it the **Cloudflare** tab lists the widgets of your account and can

- create a widget for the WHMCS host name and take over its keys,
- use an existing widget,
- add the WHMCS host name to a widget that lacks it,
- switch a widget between managed, non-interactive and invisible mode,
- rotate the secret key and store the new one.

Create a token under [API tokens](https://dash.cloudflare.com/profile/api-tokens) of your Cloudflare
profile with the permission **Account > Turnstile > Edit**, and copy the account ID from the
dashboard. Turnstile does not support account API tokens. The token is used only for these actions;
form verification needs just the widget keys.

## Custom forms

A form of another module or a custom page is added under **Forms** with a name and a CSS selector.

If the form posts to a page WHMCS serves, also enter the request path; the module then refuses
submissions without a valid token by itself.

If your own code handles the submission, leave the path empty and verify there:

```php
require_once ROOTDIR . '/modules/addons/turnstile_for_whmcs/bootstrap.php';

use Hostplane\TurnstileForWhmcs\Turnstile;

if (!Turnstile::verify('callback-request')) {
    // Refuse the submission.
}
```

`Turnstile::verify()` returns `true` when the form is not protected or the module is switched off, so
the calling code does not need to know the module's state.

## Texts and languages

The messages a visitor sees are available in English, German, Turkish, French, Spanish, Italian,
Dutch and Portuguese and follow the language of the client area. To change one, add it to your
language override file, for example `lang/overrides/english.php`:

```php
$_LANG['turnstileForWhmcs.failed'] = 'Please confirm that you are human and try again.';
```

The keys are listed in `modules/addons/turnstile_for_whmcs/lang/english.php` under "Client area".

## Troubleshooting

Start with the **Diagnostics** tab; it checks the keys, the host name, the visitor address WHMCS
sees, the Cloudflare widget and whether each protected form actually receives tokens.

**A form shows no widget.** The theme's markup differs from the stock template. Look up the form in
the page source and enter a selector that matches it under **Forms**.

**The widget does not load and the form shows a message.** A `Content-Security-Policy` header of the
site may block it. Allow `https://challenges.cloudflare.com` in `script-src` and `frame-src`.

**Every submission is refused with a host name error.** The widget in Cloudflare does not list the
host name of your WHMCS, or WHMCS is reached under a second host name. Add it to the widget (the
Cloudflare tab can do that) and to **Additional host names**.

**All visitors share one address in the log.** WHMCS sits behind a proxy it does not trust. Add the
proxy under **System Settings > General Settings > Security > Trusted Proxies**. Until then the
lookup limit applies to all visitors together.

**Locked out of the client area.** Administrators signed in to the admin area are not challenged by
default. Protection can also be switched off under **Settings** at any time.

## Privacy

Verification sends the token and, unless switched off, the visitor's IP address to Cloudflare. The
event log stores the form, the outcome and the request path; storing the visitor's address is
optional, and entries are deleted after the retention period. The widget script is loaded from
`challenges.cloudflare.com` only on pages that contain a protected form. Once a visitor has solved
the challenge of a domain form, the cookie `turnstile_for_whmcs` keeps that result for the configured
time; it holds an expiry time and a signature, nothing about the visitor.

## Development

```sh
composer install
composer check
```

See [CONTRIBUTING.md](CONTRIBUTING.md). Security issues: [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE). Maintained by [Hostplane](https://www.hostplane.com).

Cloudflare and Turnstile are trademarks of Cloudflare, Inc. WHMCS is a trademark of WHMCS Limited.
This project is not affiliated with either company.
