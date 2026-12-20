/**
 * Turnstile for WHMCS: adds the widget to the protected client area forms.
 *
 * The module writes this script into the page footer and replaces the argument of the closure
 * with its settings (src/Widget/WidgetRenderer.php).
 *
 * A form is held back when it is submitted before its widget has produced a token, and its
 * submission is repeated once the token arrives. This also covers the background forms (domain
 * search), which scripts of the order form send without knowing about the widget.
 */
(function (config) {
    'use strict';

    var READY_CALLBACK = 'turnstileForWhmcsReady';
    var API_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=' + READY_CALLBACK;
    var BLOCK_CLASS = 'turnstile-for-whmcs';
    var FIELDS = 'input:not([type="hidden"]):not([type="submit"]), select, textarea';

    /** One entry per protected form found in the page. */
    var entries = [];

    config.forms.forEach(function (form) {
        if (form.background && config.backgroundVerified) {
            return;
        }
        form.selectors.forEach(function (selector) {
            var matches;
            try {
                matches = document.querySelectorAll(selector);
            } catch (error) {
                // A selector from the settings that the browser cannot parse matches nothing.
                return;
            }
            Array.prototype.forEach.call(matches, function (element) {
                var known = entries.some(function (entry) { return entry.element === element; });
                if (!known) {
                    entries.push({
                        element: element,
                        form: form,
                        widgetId: null,
                        broken: false,
                        held: false,
                        submitter: null
                    });
                }
            });
        });
    });

    var cartLogin = config.cartLogin ? {
        button: document.querySelector(config.cartLogin.button),
        widgetId: null,
        pending: false
    } : null;
    if (cartLogin && !cartLogin.button) {
        cartLogin = null;
    }
    if (!entries.length && !cartLogin) {
        return;
    }

    function pageTheme() {
        if (config.theme !== 'auto') {
            return config.theme;
        }
        // Themes with a colour mode switch store the choice on the root element.
        var root = document.documentElement;
        var mode = root.getAttribute('data-bs-theme') || root.getAttribute('data-theme');
        return mode === 'dark' || mode === 'light' ? mode : 'auto';
    }

    function entryOf(element) {
        for (var i = 0; i < entries.length; i++) {
            if (entries[i].element === element) {
                return entries[i];
            }
        }
        return null;
    }

    function tokenOf(entry) {
        return entry.widgetId !== null && window.turnstile ? window.turnstile.getResponse(entry.widgetId) || '' : '';
    }

    function alignmentClass(anchor) {
        if (config.alignment !== 'auto') {
            return config.alignment === 'start' ? '' : ' ' + BLOCK_CLASS + '--' + config.alignment;
        }
        var centred = anchor && [anchor, anchor.parentNode].some(function (node) {
            return window.getComputedStyle(node).textAlign === 'center';
        });
        return centred ? ' ' + BLOCK_CLASS + '--center' : '';
    }

    /**
     * Element the widget is placed above: the configured anchor, or the outermost container of the
     * submit button that holds no field of its own, which is the button row in the stock templates.
     */
    function anchorOf(entry) {
        var element = entry.element;
        if (entry.form.anchor) {
            return element.querySelector(entry.form.anchor);
        }
        var submit = element.querySelector('[type="submit"]');
        if (!submit || entry.form.background) {
            return null;
        }
        var anchor = submit;
        while (anchor.parentNode !== element && !anchor.parentNode.querySelector(FIELDS)) {
            anchor = anchor.parentNode;
        }
        return anchor;
    }

    /**
     * Has the server verify a background form for the session, so that the requests the order form
     * sends on its own pass without a token.
     */
    function verifySession(entry, token) {
        var request = new XMLHttpRequest();
        request.open('POST', window.location.pathname);
        request.onload = function () {
            // A script application that was opened with a search in the address has already run
            // it, and was refused. It does not try again by itself, so the page is loaded anew.
            var searched = /[?&]query=[^&]/.test(window.location.search);
            if (request.status === 200 && entry.element.tagName !== 'FORM' && searched) {
                window.location.reload();
            }
        };
        request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.send(encodeURIComponent(config.verifyField) + '=' + encodeURIComponent(entry.form.id)
            + '&' + encodeURIComponent(config.tokenField) + '=' + encodeURIComponent(token));
    }

    function showNotice(container) {
        var notice = document.createElement('div');
        notice.className = 'alert alert-danger ' + BLOCK_CLASS + '-notice';
        notice.setAttribute('role', 'alert');
        notice.textContent = config.notice;
        container.parentNode.insertBefore(notice, container);
    }

    /**
     * Sends a held form now that its token is there. The submission is repeated as an event, so
     * the page's own submit handlers, which were skipped while the form was held, run for it.
     */
    function resume(entry) {
        var element = entry.element;
        var submitter = entry.submitter || element.querySelector('[type="submit"]');
        entry.held = false;
        entry.submitter = null;
        if (submitter && !submitter.disabled) {
            submitter.click();
            return;
        }
        if (element.requestSubmit) {
            element.requestSubmit();
            return;
        }
        HTMLFormElement.prototype.submit.call(element);
    }

    function render(entry) {
        var anchor = anchorOf(entry);
        var container = document.createElement('div');
        container.className = BLOCK_CLASS
            + (entry.form.background ? ' ' + BLOCK_CLASS + '--background ' + BLOCK_CLASS + '--center' : alignmentClass(anchor));
        if (anchor) {
            anchor.parentNode.insertBefore(container, anchor);
        } else if (entry.element.tagName !== 'FORM') {
            // A script application owns the content of its root element.
            entry.element.parentNode.insertBefore(container, entry.element);
        } else {
            entry.element.appendChild(container);
        }
        if (config.failed && !entry.form.background) {
            showNotice(container);
        }
        entry.widgetId = window.turnstile.render(container, {
            sitekey: config.siteKey,
            action: entry.form.action,
            language: config.language,
            theme: pageTheme(),
            size: config.size,
            appearance: entry.form.background ? config.backgroundAppearance : config.appearance,
            'response-field-name': config.tokenField,
            callback: function (token) {
                entry.broken = false;
                if (entry.form.background) {
                    verifySession(entry, token);
                }
                if (entry.held) {
                    resume(entry);
                }
            },
            'error-callback': function () {
                // The form is no longer held: the server decides what happens without a token.
                entry.broken = true;
                if (entry.held) {
                    resume(entry);
                }
                return true;
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var entry = entryOf(event.target);
        if (!entry || entry.widgetId === null || entry.broken || tokenOf(entry)) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        entry.held = true;
        entry.submitter = event.submitter || null;
    }, true);

    /**
     * Checkout sign-in: the widget is placed above the button on its first press, the press is
     * repeated once the widget is solved, and the token travels with the request of the order form.
     */
    function renderCartLogin() {
        if (cartLogin.widgetId !== null || !window.turnstile) {
            return;
        }
        var row = cartLogin.button.parentNode;
        var container = document.createElement('div');
        container.className = BLOCK_CLASS + ' ' + BLOCK_CLASS + '--center';
        row.parentNode.insertBefore(container, row);
        cartLogin.widgetId = window.turnstile.render(container, {
            sitekey: config.siteKey,
            action: config.cartLogin.action,
            language: config.language,
            theme: pageTheme(),
            size: config.size,
            'response-field': false,
            callback: function () {
                if (cartLogin.pending) {
                    cartLogin.pending = false;
                    cartLogin.button.click();
                }
            }
        });
    }

    function isCartLoginRequest(url) {
        return /(\/|%2F)login(\/|%2F)cart/i.test(url || '');
    }

    if (cartLogin) {
        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target.closest || target.closest(config.cartLogin.button) !== cartLogin.button) {
                return;
            }
            if (cartLogin.widgetId !== null && window.turnstile.getResponse(cartLogin.widgetId)) {
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            cartLogin.pending = true;
            renderCartLogin();
        }, true);

        if (window.jQuery) {
            window.jQuery.ajaxPrefilter(function (options) {
                var hasStringBody = !options.data || typeof options.data === 'string';
                if (!isCartLoginRequest(options.url) || cartLogin.widgetId === null || !hasStringBody) {
                    return;
                }
                var token = window.turnstile.getResponse(cartLogin.widgetId) || '';
                options.data = (options.data ? options.data + '&' : '')
                    + encodeURIComponent(config.tokenField) + '=' + encodeURIComponent(token);
            });
            window.jQuery(document).ajaxComplete(function (event, xhr, options) {
                if (!isCartLoginRequest(options.url) || cartLogin.widgetId === null) {
                    return;
                }
                // Cloudflare accepts a token once; the next attempt needs a new one.
                window.turnstile.reset(cartLogin.widgetId);
                var message = document.querySelector(config.cartLogin.message);
                if (xhr.status === 403 && message) {
                    message.textContent = config.notice;
                    message.classList.remove('w-hidden');
                    message.style.display = '';
                }
            });
        }
    }

    window[READY_CALLBACK] = function () {
        entries.forEach(render);
        if (cartLogin && cartLogin.pending) {
            renderCartLogin();
        }
    };

    var script = document.createElement('script');
    script.src = API_URL;
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
})(/*CONFIG*/{});
