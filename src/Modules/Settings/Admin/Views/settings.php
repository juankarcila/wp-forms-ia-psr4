<?php defined('ABSPATH') || exit; ?>

<div class="forms-ia-admin-wrap">

    <div class="forms-ia-header">

        <div>
            <h1>Forms IA</h1>
            <p>Anti-Spam Shield & Lead Intelligence</p>
        </div>

        <span class="forms-ia-pill">
            Sistema activo
        </span>

    </div>

    <?php if ($message === 'resend_success'): ?>

        <div class="forms-ia-notice forms-ia-notice-success">
            El correo de prueba fue enviado correctamente mediante Resend.
        </div>

    <?php elseif ($message === 'resend_error'): ?>

        <div class="forms-ia-notice forms-ia-notice-error">

            <strong>Error en Resend:</strong>

            <?php echo esc_html(
                $error
                    ?: 'Verifique la API Key y el dominio remitente.'
            ); ?>

        </div>

    <?php endif; ?>

    <form method="post" action="options.php">

        <?php settings_fields(
            \FormsIA\Modules\Settings\Admin\SettingsRegistry::GROUP
        ); ?>

        <?php require __DIR__ . '/Sections/shield.php'; ?>
        <?php require __DIR__ . '/Sections/ai.php'; ?>
        <?php require __DIR__ . '/Sections/notifications.php'; ?>
        <?php require __DIR__ . '/Sections/email-template.php'; ?>

        <div class="forms-ia-settings-footer">

            <?php
            submit_button(
                'Guardar Cambios de Configuración',
                'primary forms-ia-save-button',
                'submit',
                false
            );
            ?>

        </div>

    </form>

</div>