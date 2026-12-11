<?php defined('ABSPATH') || exit; ?>

<div class="forms-ia-kpi-grid">

    <div class="forms-ia-kpi-card">

        <span class="forms-ia-kpi-label">
            Total Envíos
        </span>

        <strong>
            <?php echo (int) $metrics['total']; ?>
        </strong>

        <small>recibidos</small>

    </div>

    <div class="forms-ia-kpi-card forms-ia-kpi-positive">

        <span class="forms-ia-kpi-label">
            Leads Cualificados
        </span>

        <strong>
            <?php echo (int) $metrics['qualified']; ?>
        </strong>

        <small>oportunidades</small>

    </div>

    <div class="forms-ia-kpi-card forms-ia-kpi-danger">

        <span class="forms-ia-kpi-label">
            Spam Bloqueado
        </span>

        <strong>
            <?php echo (int) $metrics['spam']; ?>
        </strong>

        <small>descartados</small>

    </div>

    <div class="forms-ia-kpi-card forms-ia-kpi-ratio">

        <span class="forms-ia-kpi-label">
            Tasa de Cualificación
        </span>

        <strong>
            <?php echo (int) $metrics['qualified_ratio']; ?>%
        </strong>

        <small>del total</small>

    </div>

</div>