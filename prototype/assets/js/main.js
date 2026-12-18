/**
 * main.js – small UI behaviours shared by all pages:
 *  - hamburger menu on mobile
 *  - show / hide password buttons
 */
(function () {
    'use strict';

    /**
     * Toggle the mobile navigation panel.
     */
    function initNavToggle() {
        const toggle = document.querySelector('.nav-toggle');
        const nav = document.getElementById('site-nav');
        if (!toggle || !nav) return;

        function close() {
            nav.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });

        // Escape closes the menu and returns focus to the button.
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('open')) {
                close();
                toggle.focus();
            }
        });

        // Close the panel after choosing an in-page link.
        nav.querySelectorAll('a[href*="#"]').forEach(function (link) {
            link.addEventListener('click', close);
        });
    }

    /**
     * Buttons with class "pw-toggle" switch their target input between
     * type="password" and type="text".
     */
    function initPasswordToggles() {
        const labels = (window.I18N && window.I18N.pw) || { show: 'Show', hide: 'Hide' };

        document.querySelectorAll('.pw-toggle').forEach(function (btn) {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            btn.setAttribute('aria-pressed', 'false');
            btn.addEventListener('click', function () {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? labels.hide : labels.show;
                btn.setAttribute('aria-pressed', String(show));
            });
        });
    }

    /**
     * Blocks with [data-show-when="selectId"] are visible only while the
     * select has one of the values in data-show-values. Hidden inputs are
     * disabled, so they are neither validated nor submitted.
     */
    function initConditionalFields() {
        document.querySelectorAll('[data-show-when]').forEach(function (box) {
            const select = document.getElementById(box.dataset.showWhen);
            if (!select) return;
            const values = box.dataset.showValues.split(',');
            function update() {
                const show = values.includes(select.value);
                box.hidden = !show;
                box.querySelectorAll('input').forEach((el) => { el.disabled = !show; });
            }
            select.addEventListener('change', update);
            update();
        });
    }

    /** Forms with data-confirm ask before they are sent (e.g. delete). */
    function initConfirms() {
        // Listening on the document also covers content refreshed by sync.js.
        document.addEventListener('submit', function (event) {
            const message = event.target.dataset.confirm;
            if (message && !window.confirm(message)) event.preventDefault();
        });
    }

    /**
     * Home page: refreshing starts at the top. Section links still scroll to
     * their section, but leave no "#name" in the address to jump back to.
     */
    function initHomeStartsAtTop() {
        if (!document.body.classList.contains('home')) return;
        history.scrollRestoration = 'manual';

        const cleanAddress = () => history.replaceState(history.state, '', location.pathname + location.search);
        const entry = performance.getEntriesByType('navigation')[0];

        if (entry && entry.type === 'reload') {
            if (location.hash) cleanAddress();
            window.addEventListener('load', () => window.scrollTo({ top: 0, behavior: 'instant' }));
        } else if (location.hash) {
            // Arriving from another page: show the section first, then tidy up.
            window.addEventListener('load', cleanAddress);
        }

        document.querySelectorAll('a[href^="#"]:not(.skip-link)').forEach(function (link) {
            link.addEventListener('click', function (event) {
                const target = document.getElementById(link.hash.slice(1));
                if (!target) return;
                event.preventDefault();
                // Move keyboard focus too, as a normal in-page link would.
                target.setAttribute('tabindex', '-1');
                target.focus({ preventScroll: true });
                target.scrollIntoView();
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initHomeStartsAtTop();
        initConditionalFields();
        initConfirms();
        initNavToggle();
        initPasswordToggles();
    });
})();
