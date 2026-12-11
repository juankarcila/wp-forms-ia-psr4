<?php defined('ABSPATH') || exit; ?>

<?php if ($has_genuine_message): ?>

    <div style="margin-bottom: 24px;">

        <div style="font-size: 11.5px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 8px;">
            Mensaje del Contacto
        </div>

        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #103E1C; border-radius: 8px; padding: 16px 18px; font-size: 13.5px; color: #334155; line-height: 1.6;">
            <?php echo nl2br(esc_html($raw_message)); ?>
        </div>

    </div>

<?php endif; ?>