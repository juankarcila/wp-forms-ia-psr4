<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Contacto — <?php echo esc_html($site_name); ?></title>
</head>

<body style="margin: 0; padding: 28px 12px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.5; -webkit-font-smoothing: antialiased;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 620px; margin: 0 auto; background-color: #ffffff; border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 6px 24px rgba(16, 62, 28, 0.08);">

        <?php require __DIR__ . '/Partials/header.php'; ?>

        <tr>
            <td style="padding: 28px 24px 20px 24px;">

                <?php require __DIR__ . '/Partials/contact.php'; ?>

                <?php require __DIR__ . '/Partials/request-details.php'; ?>

                <?php require __DIR__ . '/Partials/message.php'; ?>

                <?php
                if (!empty($has_valid_ai)) {
                    require __DIR__ . '/Partials/intelligence.php';
                }
                ?>

            </td>
        </tr>

        <?php require __DIR__ . '/Partials/footer.php'; ?>

    </table>

</body>
</html>