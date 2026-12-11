<?php defined('ABSPATH') || exit; ?>

<div style="margin-bottom: 24px;">

    <div style="font-size: 11.5px; font-weight: 800; color: #103E1C; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px;">
        Información del Contacto
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; border-collapse: collapse;">

        <tr>
            <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; width: 34%; font-size: 12.5px; font-weight: 700; color: #64748b;">
                Nombre Completo
            </td>

            <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; font-weight: 700; color: #0f172a;">
                <?php echo esc_html($lead['contact_name'] ?: 'No indicado'); ?>
            </td>
        </tr>

        <?php if (!empty($lead['contact_phone'])): ?>

            <tr>
                <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; font-weight: 700; color: #64748b;">
                    Teléfono / WhatsApp
                </td>

                <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #0f172a;">

                    <a href="tel:<?php echo esc_attr($raw_phone); ?>" style="color: #103E1C; font-weight: 700; text-decoration: none; margin-right: 12px;">
                        <?php echo esc_html($raw_phone); ?>
                    </a>

                    <?php if (!empty($clean_phone)): ?>

                        <a href="https://wa.me/<?php echo esc_attr($clean_phone); ?>" target="_blank" style="display: inline-block; background-color: #10b981; color: #ffffff; font-size: 10.5px; font-weight: 700; padding: 3px 9px; border-radius: 4px; text-decoration: none;">
                            Abrir WhatsApp
                        </a>

                    <?php endif; ?>

                </td>
            </tr>

        <?php endif; ?>

        <?php if (!empty($lead['contact_email'])): ?>

            <tr>
                <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; font-weight: 700; color: #64748b;">
                    Correo Electrónico
                </td>

                <td style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">

                    <a href="mailto:<?php echo esc_attr($lead['contact_email']); ?>" style="color: #103E1C; font-weight: 700; text-decoration: none;">
                        <?php echo esc_html($lead['contact_email']); ?>
                    </a>

                </td>
            </tr>

        <?php endif; ?>

        <?php if (!empty($lead['company_name'])): ?>

            <tr>
                <td style="padding: 12px 16px; <?php echo $is_corporate ? 'border-bottom: 1px solid #f1f5f9;' : ''; ?> font-size: 12.5px; font-weight: 700; color: #64748b;">
                    Empresa Declarada
                </td>

                <td style="padding: 12px 16px; <?php echo $is_corporate ? 'border-bottom: 1px solid #f1f5f9;' : ''; ?> font-size: 13.5px; font-weight: 600; color: #1e293b;">
                    <?php echo esc_html($lead['company_name']); ?>
                </td>
            </tr>

        <?php endif; ?>

        <?php if ($is_corporate): ?>

            <tr>
                <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; color: #64748b;">
                    Dominio Web
                </td>

                <td style="padding: 12px 16px; font-size: 13px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #0f172a;">

                    <span style="background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-size: 12px;">
                        @<?php echo esc_html($domain); ?>
                    </span>

                </td>
            </tr>

        <?php endif; ?>

    </table>

</div>