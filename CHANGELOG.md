# Changelog

Notable changes to this project. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-20

First release.

- Turnstile on the login, registration, password reset, checkout, contact, ticket, domain search and
  domain transfer forms of the client area, verified on the server before WHMCS handles the request.
- Custom forms by CSS selector, and a PHP entry point for modules that verify a form of their own.
- Host name and action checks on every token; a token cannot be replayed from another site or form.
- Request limit per visitor on domain lookups.
- Cloudflare connection: list, create and adopt widgets, add the host name, change the widget mode
  and rotate the secret key from the admin area.
- Diagnostics with recommendations, statistics per form and an event log with retention.
- Visitor messages in English, German, Turkish, French, Spanish, Italian, Dutch and Portuguese.
