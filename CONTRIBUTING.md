# Contributing

Bug reports and pull requests are welcome.

## Reporting a problem

Open an issue with the module version, the WHMCS and PHP versions, the client area theme and order
form template, and what the Diagnostics tab reports. If a form shows no widget, include the opening
`<form ...>` tag of that form from the page source.

## Development

The module itself has no dependencies; the tools do.

```sh
composer install
composer check   # coding standard, static analysis and tests
```

- PHP 8.1 is the lowest supported version; do not use newer syntax.
- Code follows PSR-12. Classes that touch WHMCS go through `Platform` or one of the store interfaces
  so the rest can be tested without WHMCS.
- A change in behaviour comes with a test, and a user-visible change with a line in `CHANGELOG.md`.
- Admin texts live in `lang/english.php` only. The other language files hold the texts a visitor sees;
  a new language needs just those.

To try a change in WHMCS, copy or symlink `modules/addons/turnstile_for_whmcs` into the installation
and use [Cloudflare's test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).
