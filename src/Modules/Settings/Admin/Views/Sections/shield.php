<?php defined('ABSPATH') || exit; ?>

<section class="forms-ia-settings-section">

    <div class="forms-ia-section-info">

        <h2>Cloudflare Turnstile</h2>

        <p>
            Protección perimetral invisible para detener automatizaciones
            antes de almacenar el lead.
        </p>

    </div>

    <div class="forms-ia-section-card forms-ia-grid-2">

        <div class="forms-ia-field">

            <label for="forms_ia_turnstile_site_key">
                Site Key (Pública)
            </label>

            <input
                type="text"
                id="forms_ia_turnstile_site_key"
                name="forms_ia_turnstile_site_key"
                value="<?php echo esc_attr(
                    $values['turnstile_site_key']
                ); ?>"
                placeholder="0x4AAAAAA..."
            >

            <p>
                Clave pública insertada en el widget del frontend.
            </p>

        </div>

        <div class="forms-ia-field">

            <label for="forms_ia_turnstile_secret_key">
                Secret Key (Privada)
            </label>

            <input
                type="password"
                id="forms_ia_turnstile_secret_key"
                name="forms_ia_turnstile_secret_key"
                value="<?php echo esc_attr(
                    $values['turnstile_secret_key']
                ); ?>"
                placeholder="0x4AAAAAA..."
            >

            <p>
                Clave privada de validación server-side almacenada cifrada.
            </p>

        </div>

    </div>

</section>