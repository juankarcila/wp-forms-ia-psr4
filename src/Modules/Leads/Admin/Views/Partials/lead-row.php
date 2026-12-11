<?php defined('ABSPATH') || exit; ?>

<?php
$score = (int) $item['score'];
$ai_data = $item['ai_data'];
$is_spam = !empty($item['is_spam']);

$score_class = $score >= 70
    ? 'high'
    : ($score >= 40 ? 'medium' : 'low');
?>

<tr>

    <td class="forms-ia-meta-cell">

        <strong>
            <?php echo esc_html(
                mysql2date(
                    'd/m/Y H:i',
                    (string) $item['created_at']
                )
            ); ?>
        </strong>

        <span>
            <?php echo esc_html(
                $item['form_name']
                    ?: 'Formulario Web'
            ); ?>
        </span>

    </td>

    <td>

        <strong class="forms-ia-contact-name">
            <?php echo esc_html(
                $item['contact_name']
                    ?: 'Sin nombre'
            ); ?>
        </strong>

        <?php if (!empty($item['contact_email'])): ?>

            <a
                class="forms-ia-contact-link"
                href="mailto:<?php echo esc_attr(
                    $item['contact_email']
                ); ?>"
            >
                <?php echo esc_html(
                    $item['contact_email']
                ); ?>
            </a>

        <?php endif; ?>

        <?php if (!empty($item['contact_phone'])): ?>

            <span class="forms-ia-contact-phone">
                <?php echo esc_html(
                    $item['contact_phone']
                ); ?>
            </span>

        <?php endif; ?>

    </td>

    <td>

        <?php if (!empty($item['company_domain'])): ?>

            <span class="forms-ia-domain-tag">
                <?php echo esc_html(
                    $item['company_domain']
                ); ?>
            </span>

            <?php if (!empty($item['company_name'])): ?>

                <span class="forms-ia-company-name">
                    <?php echo esc_html(
                        $item['company_name']
                    ); ?>
                </span>

            <?php endif; ?>

        <?php else: ?>

            <span class="forms-ia-muted">
                Freemail
            </span>

        <?php endif; ?>

    </td>

    <td class="forms-ia-center">

        <span
            class="forms-ia-score forms-ia-score-<?php echo esc_attr(
                $score_class
            ); ?>"
        >
            <?php echo (int) $score; ?>/100
        </span>

    </td>

    <td>

        <?php if ($is_spam): ?>

            <span class="forms-ia-status forms-ia-status-spam">
                Spam
            </span>

            <?php if (!empty($item['spam_reason'])): ?>

                <span class="forms-ia-status-note">
                    <?php echo esc_html(
                        $item['spam_reason']
                    ); ?>
                </span>

            <?php endif; ?>

        <?php else: ?>

            <span class="forms-ia-status forms-ia-status-qualified">
                Cualificado
            </span>

            <span class="forms-ia-status-note">
                <?php echo esc_html(
                    $item['enrichment_status'] ?? ''
                ); ?>
            </span>

        <?php endif; ?>

        <a
            class="forms-ia-reanalyze"
            href="<?php echo esc_url(
                $item['reanalyze_url']
            ); ?>"
            title="Reanalizar con IA y scraping"
        >
            Reanalizar
        </a>

    </td>

    <td class="forms-ia-intelligence-cell">

        <?php if (!empty($item['raw_message'])): ?>

            <div class="forms-ia-query-preview">

                <strong>Consulta:</strong>

                <em>
                    “<?php echo esc_html(
                        wp_trim_words(
                            $item['raw_message'],
                            28
                        )
                    ); ?>”
                </em>

            </div>

        <?php endif; ?>

        <?php if (!empty($ai_data['company_profile'])): ?>

            <div class="forms-ia-intel-box forms-ia-intel-profile">

                <strong>
                    Actividad Corporativa

                    <?php if (!empty($ai_data['industry'])): ?>

                        <small>
                            (<?php echo esc_html(
                                $ai_data['industry']
                            ); ?>)
                        </small>

                    <?php endif; ?>

                </strong>

                <span>
                    <?php echo esc_html(
                        $ai_data['company_profile']
                    ); ?>
                </span>

            </div>

        <?php endif; ?>

        <?php if (!empty($ai_data['business_opportunity'])): ?>

            <div class="forms-ia-intel-box forms-ia-intel-opportunity">

                <strong>
                    Oportunidad de Venta
                </strong>

                <span>
                    <?php echo esc_html(
                        $ai_data['business_opportunity']
                    ); ?>
                </span>

            </div>

        <?php endif; ?>

    </td>

</tr>