<?php

declare(strict_types=1);

namespace FormsIA\Tests\Unit;

use FormsIA\Modules\Shield\RateLimiter;
use FormsIA\Modules\Shield\ShieldFields;
use FormsIA\Modules\Shield\ShieldService;
use PHPUnit\Framework\TestCase;

final class ShieldServiceTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__forms_ia_test_options'] = [];
        $GLOBALS['__forms_ia_test_transients'] = [];
        $_SERVER['REMOTE_ADDR'] = '198.51.100.10';
        unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    public function testAcceptsValidHumanSubmission(): void
    {
        $service = new ShieldService();
        $oldTimestamp = time() - 8;
        $hash = substr(hash_hmac('sha256', (string) $oldTimestamp, wp_salt('nonce')), 0, 16);
        $validStamp = base64_encode($oldTimestamp . '|' . $hash);

        $result = $service->validate([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'Requesting an enterprise WordPress architecture audit.',
            ShieldFields::HONEYPOT_FIELD => '',
            ShieldFields::TIMETRAP_FIELD => $validStamp,
        ]);

        self::assertTrue($result['valid']);
        self::assertSame('', $result['reason']);
    }

    public function testBlocksHoneypotTriggeredSubmission(): void
    {
        $service = new ShieldService();

        $result = $service->validate([
            'name' => 'Spam Bot',
            ShieldFields::HONEYPOT_FIELD => 'filled-by-bot',
        ]);

        self::assertFalse($result['valid']);
        self::assertStringContainsString('Honeypot', $result['reason']);
    }

    public function testBlocksSubThresholdSubmissionSpeed(): void
    {
        $fields = new ShieldFields();
        $service = new ShieldService($fields);

        preg_match('/value="([^"]+)"/', $fields->timetrap_html(), $matches);
        $freshStamp = $matches[1] ?? '';
        self::assertNotSame('', $freshStamp);

        $result = $service->validate([
            'name' => 'Instant Bot',
            ShieldFields::TIMETRAP_FIELD => $freshStamp,
        ]);

        self::assertFalse($result['valid']);
        self::assertNotSame('', $result['reason']);
    }

    public function testBlocksPayloadsExceedingSixtyFourKilobytes(): void
    {
        $service = new ShieldService();

        $result = $service->validate([
            'message' => str_repeat('A', 70 * 1024),
        ]);

        self::assertFalse($result['valid']);
    }

    public function testEnforcesPerIpRateLimitWindow(): void
    {
        $limiter = new RateLimiter();
        $service = new ShieldService(new ShieldFields(), $limiter);

        for ($i = 0; $i < 10; $i++) {
            $res = $service->validate(['message' => 'Request #' . $i]);
            self::assertTrue($res['valid']);
        }

        $blocked = $service->validate(['message' => 'Request #11']);
        self::assertFalse($blocked['valid']);
    }
}
