<?php defined('ABSPATH') || exit; ?>

<?php if (!empty($extra_fields)): ?>

    <div style="margin-bottom: 24px;">

        <div style="font-size: 11.5px; font-weight: 800; color: #15803d; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px;">
            Detalles de la Solicitud
        </div>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; border-collapse: collapse;">

            <?php foreach ($extra_fields as $field): ?>

                <tr>
                    <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; width: 42%; font-size: 12.5px; font-weight: 700; color: #475569;">
                        <?php echo esc_html($field['label']); ?>
                    </td>

                    <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; font-weight: 600; color: #0f172a;">
                        <?php echo esc_html($field['value']); ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </table>

    </div>

<?php endif; ?>