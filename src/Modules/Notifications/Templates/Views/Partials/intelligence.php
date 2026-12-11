<?php defined('ABSPATH') || exit; ?>

<div style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%); border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 10px; padding: 20px; margin-bottom: 12px;">

    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">

        <span style="font-weight: 800; font-size: 12px; color: #14532d; text-transform: uppercase; letter-spacing: 0.06em;">
            Inteligencia de Leads (Forms IA — <?php echo esc_html($site_name); ?>)
        </span>

        <span style="font-size: 11px; font-weight: 700; color: #15803d; background: #dcfce7; padding: 3px 9px; border-radius: 6px;">
            Score: <?php echo (int) $score; ?>/100
        </span>

    </div>

    <div style="font-size: 13px; color: #1e293b; margin-bottom: 12px; line-height: 1.55;">

        <strong>Perfil Corporativo:</strong>
        <?php echo esc_html($ai_result['company_profile'] ?? 'Perfil no disponible.'); ?>

        <?php if (!empty($ai_result['industry'])): ?>

            <span style="color: #16a34a; font-weight: 600;">
                &bull;
                <?php echo esc_html($ai_result['industry']); ?>
            </span>

        <?php endif; ?>

    </div>

    <div style="background-color: #ffffff; border: 1px solid #86efac; border-radius: 8px; padding: 14px 16px;">

        <div style="font-weight: 800; font-size: 11.5px; color: #166534; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.04em;">
            Oportunidad Comercial Detectada
        </div>

        <div style="font-size: 13px; color: #14532d; line-height: 1.5; font-weight: 500;">
            <?php echo esc_html(
                $ai_result['business_opportunity']
                ?? 'Revisar la solicitud con el contacto para evaluar requerimiento de estadía o reserva.'
            ); ?>
        </div>

    </div>

</div>