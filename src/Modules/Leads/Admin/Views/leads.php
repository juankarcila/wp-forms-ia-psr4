<?php defined('ABSPATH') || exit; ?>

<div class="forms-ia-admin-wrap forms-ia-leads-page">

    <div class="forms-ia-header">

        <div>
            <h1>Bandeja de Leads & Anti-Spam IA</h1>

            <p>
                Monitoreo, scoring semántico y enriquecimiento
                corporativo B2B.
            </p>
        </div>

        <div class="forms-ia-header-actions">

            <a
                class="button forms-ia-export-button"
                href="<?php echo esc_url($export_url); ?>"
            >
                Exportar CSV
            </a>

            <span class="forms-ia-pill">
                Live Monitor
            </span>

        </div>

    </div>

    <?php if ($notice === 'reanalyzed'): ?>

        <div class="forms-ia-notice forms-ia-notice-success">
            Lead reanalizado correctamente. Su score y enriquecimiento fueron actualizados.
        </div>

    <?php endif; ?>

    <?php require __DIR__ . '/Partials/metrics.php'; ?>
    <?php require __DIR__ . '/Partials/filters.php'; ?>
    <?php require __DIR__ . '/Partials/table.php'; ?>

</div>