<?php defined('ABSPATH') || exit; ?>

<div class="forms-ia-table-card">

    <div class="forms-ia-table-scroll">

        <table class="forms-ia-leads-table">

            <thead>

                <tr>
                    <th>Fecha / Formulario</th>
                    <th>Contacto</th>
                    <th>Empresa</th>

                    <th class="forms-ia-center">
                        Score
                    </th>

                    <th>Clasificación</th>
                    <th>Consulta & Inteligencia</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($items)): ?>

                    <tr>
                        <td
                            colspan="6"
                            class="forms-ia-empty-state"
                        >
                            No se encontraron registros con los filtros actuales.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($items as $item): ?>

                        <?php require __DIR__ . '/lead-row.php'; ?>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <?php if ((int) $result['total_pages'] > 1): ?>

        <?php
        $pagination_args = [
            'page' => 'forms-ia-leads',
        ];

        if ($filter !== 'all') {
            $pagination_args['filter'] = $filter;
        }

        if ($search !== '') {
            $pagination_args['s'] = $search;
        }

        $pagination_base = add_query_arg(
            $pagination_args,
            admin_url('admin.php')
        );

        $current_page = (int) $result['page'];
        $total_pages = (int) $result['total_pages'];

        $start = (int) $result['offset'] + 1;

        $end = min(
            (int) $result['offset']
                + (int) $result['per_page'],
            (int) $result['filtered_total']
        );
        ?>

        <div class="forms-ia-pagination">

            <div>
                Mostrando
                <?php echo (int) $start; ?>–<?php echo (int) $end; ?>
                de
                <?php echo (int) $result['filtered_total']; ?>
                envíos
            </div>

            <nav
                class="forms-ia-pagination-links"
                aria-label="Paginación"
            >

                <?php if ($current_page > 1): ?>

                    <a
                        href="<?php echo esc_url(
                            add_query_arg(
                                'paged',
                                $current_page - 1,
                                $pagination_base
                            )
                        ); ?>"
                    >
                        &laquo; Anterior
                    </a>

                <?php endif; ?>

                <?php for ($page_number = 1; $page_number <= $total_pages; $page_number++): ?>

                    <?php if (
                        $page_number === 1
                        || $page_number === $total_pages
                        || (
                            $page_number >= $current_page - 2
                            && $page_number <= $current_page + 2
                        )
                    ): ?>

                        <a
                            class="<?php echo $page_number === $current_page ? 'current' : ''; ?>"
                            href="<?php echo esc_url(
                                add_query_arg(
                                    'paged',
                                    $page_number,
                                    $pagination_base
                                )
                            ); ?>"
                        >
                            <?php echo (int) $page_number; ?>
                        </a>

                    <?php elseif (
                        $page_number === $current_page - 3
                        || $page_number === $current_page + 3
                    ): ?>

                        <span>&hellip;</span>

                    <?php endif; ?>

                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>

                    <a
                        href="<?php echo esc_url(
                            add_query_arg(
                                'paged',
                                $current_page + 1,
                                $pagination_base
                            )
                        ); ?>"
                    >
                        Siguiente &raquo;
                    </a>

                <?php endif; ?>

            </nav>

        </div>

    <?php endif; ?>

</div>