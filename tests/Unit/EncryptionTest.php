<?php

declare(strict_types=1);

namespace FormsIA\Tests\Unit;

use FormsIA\Core\Security\Encryption;
use PHPUnit\Framework\TestCase;

final class EncryptionTest extends TestCase
{
    public function testEncryptsAndDecryptsUsingAuthenticatedAes256Gcm(): void
    {
        $encryption = new Encryption();
        $secret = 'sk-test-api-key-value-1234567890';

        $cipherA = $encryption->encrypt($secret);
        $cipherB = $encryption->encrypt($secret);

        self::assertStringStartsWith('enc_v1:', $cipherA);
        // Distinct random IV per call prevents deterministic ciphertext leakage
        self::assertNotSame($cipherA, $cipherB);
        self::assertSame($secret, $encryption->decrypt($cipherA));
        self::assertSame($secret, $encryption->decrypt($cipherB));
    }

    public function testRejectsTamperedCiphertextViaGcmAuthTag(): void
    {
        $encryption = new Encryption();
        $cipher = $encryption->encrypt('sensitive-webhook-token');

        $raw = base64_decode(substr($cipher, strlen('enc_v1:')), true);
        self::assertIsString($raw);

        // Flip a bit in the final byte of the ciphertext
        $tampered = substr($raw, 0, -1) . chr(ord($raw[strlen($raw) - 1]) ^ 0xFF);
        $tamperedEncoded = 'enc_v1:' . base64_encode($tampered);

        self::assertSame('', $encryption->decrypt($tamperedEncoded));
    }

    public function testHandlesEmptyAndLegacyPlaintextGracefully(): void
    {
        $encryption = new Encryption();

        self::assertSame('', $encryption->encrypt(''));
        self::assertSame('', $encryption->decrypt(''));
        self::assertSame('legacy-unprefixed-secret', $encryption->decrypt('legacy-unprefixed-secret'));
    }
}
