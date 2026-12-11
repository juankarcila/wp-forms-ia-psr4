<?php defined('ABSPATH') || exit; ?>

<?php
$base_url = admin_url(
    'admin.php?page=forms-ia-leads'
);

$filter_urls = [
    'all' => $base_url,

    'leads' => add_query_arg(
        'filter',
        'leads',
        $base_url
    ),

    'spam' => add_query_arg(
        'filter',
        'spam',
        $base_url
    ),
];
?>

<div class="forms-ia-leads-toolbar">

    <nav
        class="forms-ia-filter-tabs"
        aria-label="Filtros de leads"
    >

        <a
            class="<?php echo $filter === 'all' ? 'active' : ''; ?>"
            href="<?php echo esc_url($filter_urls['all']); ?>"
        >
            Todos

            <span>
                <?php echo (int) $metrics['total']; ?>
            </span>
        </a>

        <a
            class="<?php echo $filter === 'leads' ? 'active' : ''; ?>"
            href="<?php echo esc_url($filter_urls['leads']); ?>"
        >
            Cualificados

            <span>
                <?php echo (int) $metrics['qualified']; ?>
            </span>
        </a>

        <a
            class="<?php echo $filter === 'spam' ? 'active' : ''; ?>"
            href="<?php echo esc_url($filter_urls['spam']); ?>"
        >
            Spam

            <span>
                <?php echo (int) $metrics['spam']; ?>
            </span>
        </a>

    </nav>

    <form
        method="get"
        class="forms-ia-search-form"
    >

        <input
            type="hidden"
            name="page"
            value="forms-ia-leads"
        >

        <?php if ($filter !== 'all'): ?>

            <input
                type="hidden"
                name="filter"
                value="<?php echo esc_attr($filter); ?>"
            >

        <?php endif; ?>

        <input
            type="search"
            name="s"
            value="<?php echo esc_attr($search); ?>"
            placeholder="Buscar nombre, email, empresa, dominio o mensaje..."
        >

        <button
            type="submit"
            class="button button-secondary"
        >
            Buscar
        </button>

        <?php if ($search !== ''): ?>

            <a
                class="button"
                href="<?php echo esc_url(
                    $filter_urls[$filter]
                ); ?>"
            >
                Limpiar
            </a>

        <?php endif; ?>

    </form>

</div>