(function () {
    'use strict';

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const icon = button.querySelector('i');
        if (!input || !icon) return;

        button.addEventListener('click', function () {
            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(mostrar));
            button.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
            icon.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    const primeiroErro = document.querySelector('[data-field-invalid]');
    if (primeiroErro) {
        primeiroErro.focus();
    }
})();
