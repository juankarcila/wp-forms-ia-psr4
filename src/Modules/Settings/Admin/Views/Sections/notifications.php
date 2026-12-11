<?php defined('ABSPATH') || exit; ?>

<section class="forms-ia-settings-section">

    <div class="forms-ia-section-info">

        <h2>Resend & Entrega de Notificaciones</h2>

        <p>
            Configure el transporte principal, destinatarios comerciales,
            alertas técnicas y webhook.
        </p>

    </div>

    <div class="forms-ia-section-card">

        <div class="forms-ia-field">

            <label for="forms_ia_resend_api_key">
                Resend API Key
            </label>

            <input
                type="password"
                id="forms_ia_resend_api_key"
                name="forms_ia_resend_api_key"
                value="<?php echo esc_attr(
                    $values['resend_api_key']
                ); ?>"
                placeholder="re_123456789_..."
            >

            <p>
                Clave privada de Resend almacenada cifrada.
            </p>

        </div>

        <div class="forms-ia-grid-2">

            <div class="forms-ia-field">

                <label for="forms_ia_resend_from_email">
                    Remitente (From Email)
                </label>

                <input
                    type="email"
                    id="forms_ia_resend_from_email"
                    name="forms_ia_resend_from_email"
                    value="<?php echo esc_attr(
                        $values['resend_from_email']
                    ); ?>"
                    placeholder="onboarding@resend.dev"
                >

                <p>
                    Debe pertenecer a un dominio autorizado en Resend.
                </p>

            </div>

            <div class="forms-ia-field">

                <label for="forms_ia_resend_from_name">
                    Nombre del Remitente
                </label>

                <input
                    type="text"
                    id="forms_ia_resend_from_name"
                    name="forms_ia_resend_from_name"
                    value="<?php echo esc_attr(
                        $values['resend_from_name']
                    ); ?>"
                >

            </div>

        </div>

        <div class="forms-ia-grid-2">

            <div class="forms-ia-field">

                <label for="forms_ia_notification_emails">
                    Destinatarios Comerciales
                </label>

                <input
                    type="text"
                    id="forms_ia_notification_emails"
                    name="forms_ia_notification_emails"
                    value="<?php echo esc_attr(
                        $values['notification_emails']
                    ); ?>"
                >

                <p>Separe múltiples correos por coma.</p>

            </div>

            <div class="forms-ia-field">

                <label for="forms_ia_alert_emails">
                    Correos de Alerta Técnica
                </label>

                <input
                    type="text"
                    id="forms_ia_alert_emails"
                    name="forms_ia_alert_emails"
                    value="<?php echo esc_attr(
                        $values['alert_emails']
                    ); ?>"
                    placeholder="dev@dominio.com, ops@dominio.com"
                >

                <p>
                    Si está vacío, se utiliza el email administrador
                    como fallback.
                </p>

            </div>

        </div>

        <div class="forms-ia-field">

            <label for="forms_ia_webhook_url">
                Webhook CRM (Opcional)
            </label>

            <input
                type="url"
                id="forms_ia_webhook_url"
                name="forms_ia_webhook_url"
                value="<?php echo esc_attr(
                    $values['webhook_url']
                ); ?>"
                placeholder="https://..."
            >

        </div>

        <?php if ($values['resend_api_key'] !== ''): ?>

            <div class="forms-ia-diagnostic">

                <div>

                    <strong>
                        Diagnóstico de Conexión
                    </strong>

                    <p>
                        Envía un lead enriquecido de prueba usando
                        directamente Resend.
                    </p>

                </div>

                <a
                    class="button button-secondary"
                    href="<?php echo esc_url(
                        $test_resend_url
                    ); ?>"
                >
                    Enviar Test de Resend
                </a>

            </div>

        <?php endif; ?>

    </div>

</section>