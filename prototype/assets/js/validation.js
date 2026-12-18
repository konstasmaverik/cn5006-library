/**
 * validation.js – client-side form validation.
 *
 * Every form with the attribute [data-validate] is checked before submit.
 * Rules are declared on the inputs, e.g.
 *     <input data-rules="required|min:3|max:30|username">
 * The same rules are enforced again on the server by includes/Validator.php.
 * Error messages come from window.I18N.val (printed by PHP in the footer).
 */
(function () {
    'use strict';

    const MSG = (window.I18N && window.I18N.val) || {};

    /**
     * Rule functions: return true when the value is valid.
     * "param" is the text after the colon (e.g. "3" in "min:3").
     */
    const RULES = {
        required: (v, p, el) => el.type === 'radio'
            ? !!el.form.querySelector('input[name="' + el.name + '"]:checked')
            : v.length > 0,
        email:    (v) => v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v),
        min:      (v, p) => v === '' || v.length >= Number(p),
        max:      (v, p) => v.length <= Number(p),
        username: (v) => v === '' || /^[A-Za-z0-9_.]+$/.test(v),
        password: (v) => v === '' || (/[A-Za-z]/.test(v) && /\d/.test(v)),
        match:    (v, p, el) => v === el.form.elements[p].value,
        code:     (v) => v === '' || /^[A-Z]{4}\d{4}$/.test(v)
    };

    /**
     * Build the translated message of a failed rule.
     *
     * @param {string} rule
     * @param {string} param
     * @returns {string}
     */
    function message(rule, param) {
        const text = MSG[rule] || 'Invalid value.';
        return text.replace('%d', param);
    }

    /**
     * Validate one field and show / clear its error message.
     *
     * @param {HTMLInputElement} el
     * @returns {boolean} true if valid
     */
    function validateField(el) {
        if (el.disabled) return true;
        const value = el.type === 'password' ? el.value : el.value.trim();
        const rules = (el.dataset.rules || '').split('|').filter(Boolean);
        let error = '';

        for (const def of rules) {
            const [name, param] = def.split(':');
            const fn = RULES[name];
            if (fn && !fn(value, param, el)) {
                error = message(name === 'match' ? 'match' : name, param);
                break;
            }
        }

        const box = document.getElementById(el.name + '-error');
        if (box) box.textContent = error;

        if (el.type !== 'radio') {
            el.classList.toggle('invalid', error !== '');
            el.classList.toggle('valid', error === '' && value !== '');
            el.setAttribute('aria-invalid', error ? 'true' : 'false');
        }
        return error === '';
    }

    /**
     * Attach live and on-submit validation to a form.
     *
     * @param {HTMLFormElement} form
     */
    function initForm(form) {
        const fields = Array.from(form.querySelectorAll('[data-rules]'));

        fields.forEach(function (el) {
            // Validate when leaving a field, then live while correcting it.
            el.addEventListener('blur', () => validateField(el));
            el.addEventListener('input', function () {
                if (el.classList.contains('invalid')) validateField(el);
                // Keep the confirmation field in sync with the password.
                const confirm = form.querySelector('[data-rules*="match:' + el.name + '"]');
                if (confirm && confirm.value) validateField(confirm);
            });
            if (el.type === 'radio') el.addEventListener('change', () => validateField(el));
        });

        // Registration codes are always upper case.
        form.querySelectorAll('.code-input').forEach(function (el) {
            el.addEventListener('input', () => { el.value = el.value.toUpperCase(); });
        });

        // After a server-side error, move the focus to the error summary
        // (or, if there is none, to the first wrong field).
        const summary = document.querySelector('.error-summary');
        const serverError = form.querySelector('[aria-invalid="true"]');
        if (summary) summary.focus();
        else if (serverError) serverError.focus();

        form.addEventListener('submit', function (event) {
            const seenRadio = new Set();
            let firstInvalid = null;

            fields.forEach(function (el) {
                if (el.type === 'radio') {
                    if (seenRadio.has(el.name)) return;
                    seenRadio.add(el.name);
                }
                if (!validateField(el) && !firstInvalid) firstInvalid = el;
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-validate]').forEach(initForm);
    });
})();
