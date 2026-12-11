(function() {
    'use strict';

    function initTurnstileWidgets() {
        if (typeof turnstile === 'undefined' || typeof formsIATurnstileData === 'undefined') {
            return;
        }

        var forms = document.querySelectorAll('form.elementor-form, form.jet-form, form.jet-engine-form');

        forms.forEach(function(form) {
            if (form.querySelector('.forms-ia-turnstile-container')) {
                return;
            }

            var container = document.createElement('div');
            container.className = 'forms-ia-turnstile-container';
            container.style.margin = '14px 0';

            var submitButton = form.querySelector(
                'button[type="submit"], input[type="submit"], .elementor-button[type="submit"]'
            );

            if (submitButton && submitButton.parentNode) {
                submitButton.parentNode.insertBefore(container, submitButton);
            } else {
                form.appendChild(container);
            }

            try {
                turnstile.render(container, {
                    sitekey: formsIATurnstileData.siteKey,
                    theme: 'auto'
                });
            } catch (error) {
                console.warn('[Forms IA] Error al renderizar Cloudflare Turnstile:', error);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTurnstileWidgets);
    } else {
        initTurnstileWidgets();
    }
})();