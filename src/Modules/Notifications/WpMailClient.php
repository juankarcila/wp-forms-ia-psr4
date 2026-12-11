<?php

namespace FormsIA\Modules\Notifications;

defined('ABSPATH') || exit;

final class WpMailClient {

    public function send(
        array $recipients,
        string $subject,
        string $html,
        string $from_name,
        string $from_email,
        string $reply_to = '',
        string $reply_to_name = ''
    ): array {
        $sender_email = $from_email !== '' && is_email($from_email)
            ? $from_email
            : sanitize_email((string) get_option('admin_email', ''));

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . esc_html($from_name) . ' <' . $sender_email . '>',
        ];

        if ($reply_to !== '' && is_email($reply_to)) {
            $headers[] = 'Reply-To: ' . esc_html($reply_to_name) . ' <' . $reply_to . '>';
        }

        $mail_error = null;

        $failure_callback = static function ($wp_error) use (&$mail_error): void {
            if (is_wp_error($wp_error)) {
                $mail_error = $wp_error->get_error_message();
            }
        };

        add_action('wp_mail_failed', $failure_callback, 10, 1);

        $all_sent = true;

        foreach ($recipients as $recipient) {
            if (is_email($recipient) && !wp_mail($recipient, $subject, $html, $headers)) {
                $all_sent = false;
            }
        }

        remove_action('wp_mail_failed', $failure_callback, 10);

        return [
            'success' => $all_sent,
            'message' => $mail_error ?: ($all_sent ? '' : 'Fallo en transporte de wp_mail'),
        ];
    }

    public function send_system(array $recipients, string $subject, string $html): bool {
        return wp_mail(
            $recipients,
            $subject,
            $html,
            ['Content-Type: text/html; charset=UTF-8']
        );
    }
}