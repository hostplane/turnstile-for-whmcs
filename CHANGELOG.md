# Changelog

Notable changes to this project. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-26

### Security

- The check could be bypassed on login, checkout sign-in, password reset and domain search by writing
  the address differently, for example with a doubled slash. WHMCS served such requests while the
  module did not recognise them. Updating is recommended.
- Sign-in, checkout and domain lookups through the store API of WHMCS 9, and the older `domainoptions`
  request of the cart, are now covered by the checks and the lookup limit.

### Fixed

- The login form was not open during a Cloudflare outage when the widget could not load in the
  browser, because the submission then carries no token. A form that is set to stay open now lets
  such a submission through as long as the server cannot reach Cloudflare either.
- When the widget cannot load, the visitor now sees a message. Before, a refused form came back
  without one and a domain search kept waiting for results.
- The Cloudflare tab pointed to account API tokens, which Turnstile does not support. It now links to
  the API tokens of the user profile.
- With the theme set to Automatic, visitors whose system is in dark mode saw a dark widget on light
  pages. The widget now matches the background of the page it stands on.
- The language and currency chooser of Twenty-One and Nexus no longer gets a widget of its own on the
  registration and contact pages.

### Changed

- Each release also carries the archive as `turnstile-for-whmcs.zip`, so the latest version has a
  fixed download address.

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
