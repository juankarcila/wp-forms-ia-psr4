<?php

namespace FormsIA\Core\Security;

use RuntimeException;

defined('ABSPATH') || exit;

final class Encryption {

    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'enc_v1:';
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;

    public function encrypt(string $value): string {
        if ($value === '') {
            return '';
        }

        try {
            $iv = random_bytes(self::IV_BYTES);
        } catch (\Exception $exception) {
            throw new RuntimeException('Unable to generate a secure encryption IV.', 0, $exception);
        }

        $tag = '';

        $encrypted = openssl_encrypt(
            $value,
            self::CIPHER,
            $this->key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_BYTES
        );

        if ($encrypted === false || strlen($tag) !== self::TAG_BYTES) {
            throw new RuntimeException('Unable to encrypt the sensitive setting.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $encrypted);
    }

    public function decrypt(string $value): string {
        if ($value === '') {
            return '';
        }

        if (strpos($value, self::PREFIX) !== 0) {
            return $value;
        }

        $payload = base64_decode(substr($value, strlen(self::PREFIX)), true);
        $minimum_length = self::IV_BYTES + self::TAG_BYTES + 1;

        if ($payload === false || strlen($payload) < $minimum_length) {
            return '';
        }

        $iv = substr($payload, 0, self::IV_BYTES);
        $tag = substr($payload, self::IV_BYTES, self::TAG_BYTES);
        $encrypted = substr($payload, self::IV_BYTES + self::TAG_BYTES);

        $decrypted = openssl_decrypt(
            $encrypted,
            self::CIPHER,
            $this->key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return $decrypted !== false ? $decrypted : '';
    }

    private function key(): string {
        return hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth'), true);
    }
}