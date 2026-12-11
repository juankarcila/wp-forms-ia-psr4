<?php defined('ABSPATH') || exit; ?>

<tr>
    <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 24px; text-align: center; font-size: 12px; color: #64748b;">

        <?php if (!empty($origin_url)): ?>

            <div style="margin-bottom: 6px;">
                Enviado desde
                <a href="<?php echo esc_url($origin_url); ?>" style="color: #103E1C; text-decoration: underline; font-weight: 600;">
                    <?php echo esc_html($origin_url); ?>
                </a>
            </div>

        <?php endif; ?>

        <div style="font-size: 11px; color: #94a3b8;">
            Despachado automáticamente por Forms IA
            &bull;
            <?php echo esc_html($site_name); ?>
        </div>

    </td>
</tr>