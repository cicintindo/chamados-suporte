'use strict';

/**
 * Confirmação para ações destrutivas.
 *
 * O atributo data-confirm evita handlers inline, que seriam bloqueados pela CSP
 * (script-src 'self').
 */
document.addEventListener('submit', function (event) {
    var form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    var message = form.getAttribute('data-confirm');

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
