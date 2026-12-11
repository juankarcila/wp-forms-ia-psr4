<?php defined('ABSPATH') || exit; ?>

<tr>
    <td style="background-color: #103E1C; padding: 32px 26px 26px 26px; text-align: center;">

        <?php if (!empty($logo_url)): ?>
            <div style="background-color: #ffffff; display: inline-block; padding: 10px 20px; border-radius: 10px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">

                <img
                    src="<?php echo esc_url($logo_url); ?>"
                    alt="<?php echo esc_attr($site_name); ?>"
                    style="max-height: 48px; max-width: 200px; height: auto; display: block;"
                >

            </div>
        <?php endif; ?>

        <div style="font-size: 12.5px; font-weight: 700; color: #88C426; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 6px;">
            <?php echo esc_html($site_name); ?>
        </div>

        <h1 style="margin: 0; font-size: 22px; font-weight: 800; color: #ffffff; letter-spacing: 0.04em; text-transform: uppercase;">
            Nuevo Prospecto Comercial
        </h1>

        <p style="margin: 6px 0 0 0; font-size: 12.5px; color: #d1fae5;">
            <?php echo esc_html($lead['form_name'] ?: 'Formulario Web'); ?>
            &bull;
            <?php echo current_time('d/m/Y H:i'); ?>
        </p>

        <div style="margin-top: 14px;">

            <span style="display: inline-block; background-color: <?php echo esc_attr($badge_bg); ?>; color: #ffffff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; padding: 5px 14px; border-radius: 9999px;">
                <?php echo esc_html($badge_text); ?>
                <?php if (!empty($has_valid_ai)): ?>
                    &bull; Score: <?php echo (int) $score; ?>/100
                <?php endif; ?>
            </span>

        </div>

    </td>
</tr>