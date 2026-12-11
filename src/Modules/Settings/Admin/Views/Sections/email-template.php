<?php defined('ABSPATH') || exit; ?>

<section class="forms-ia-settings-section">

    <div class="forms-ia-section-info">

        <h2>Plantilla de Correo & Macros</h2>

        <p>
            Personalice asunto, logotipo y HTML. Si el HTML queda vacío
            se utiliza la plantilla corporativa nativa.
        </p>

    </div>

    <div class="forms-ia-section-card">

        <div class="forms-ia-grid-2">

            <div class="forms-ia-field">

                <label for="forms_ia_email_logo_url">
                    URL del Logotipo Corporativo
                </label>

                <input
                    type="url"
                    id="forms_ia_email_logo_url"
                    name="forms_ia_email_logo_url"
                    value="<?php echo esc_attr(
                        $values['email_logo_url']
                    ); ?>"
                    placeholder="https://tudominio.com/logo.png"
                >

                <p>
                    Si está vacío, Forms IA intenta utilizar
                    el logo configurado en WordPress.
                </p>

            </div>

            <div class="forms-ia-field">

                <label for="forms_ia_email_subject">
                    Asunto Personalizado
                </label>

                <input
                    type="text"
                    id="forms_ia_email_subject"
                    name="forms_ia_email_subject"
                    value="<?php echo esc_attr(
                        $values['email_subject']
                    ); ?>"
                    placeholder="Nuevo Contacto: %field_name% (%score%)"
                >

                <p>
                    Vacío para utilizar el asunto automático con score.
                </p>

            </div>

        </div>

        <div class="forms-ia-field">

            <label for="forms_ia_custom_email_template">
                Estructura HTML Personalizada (Opcional)
            </label>

            <textarea
                id="forms_ia_custom_email_template"
                name="forms_ia_custom_email_template"
                rows="10"
                class="forms-ia-code"
                placeholder="Deje vacío para utilizar la plantilla corporativa nativa."
            ><?php echo esc_textarea(
                $values['custom_email_template']
            ); ?></textarea>

            <p>
                <strong>Macros:</strong>
                <code>%field_name%</code>,
                <code>%field_email%</code>,
                <code>%field_phone%</code>,
                <code>%field_company%</code>,
                <code>%field_clave%</code>,
                <code>%post_url%</code>,
                <code>%post_id%</code>,
                <code>%date%</code>,
                <code>%time%</code>,
                <code>%form_name%</code>,
                <code>%site_name%</code>,
                <code>%logo%</code>,
                <code>%ai_score%</code>,
                <code>%ai_profile%</code>,
                <code>%ai_opportunity%</code>,
                <code>%ai_industry%</code>.
            </p>

        </div>

    </div>

</section>