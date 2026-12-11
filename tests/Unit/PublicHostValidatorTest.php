<?php

declare(strict_types=1);

namespace FormsIA\Tests\Unit;

use FormsIA\Modules\Enrichment\Scraping\PublicHostValidator;
use PHPUnit\Framework\TestCase;

final class PublicHostValidatorTest extends TestCase
{
    private PublicHostValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PublicHostValidator();
    }

    public function testBlocksLoopbackPrivateAndCloudMetadataTargets(): void
    {
        $blockedTargets = [
            '',
            'localhost',
            'http://localhost:8080/admin',
            '127.0.0.1',
            '0.0.0.0',
            '::1',
            '10.0.0.5',
            '172.16.0.10',
            '192.168.1.1',
            '169.254.169.254',
            'http://169.254.169.254/latest/meta-data/',
            'metadata.google.internal',
            'kubernetes.default',
        ];

        foreach ($blockedTargets as $target) {
            self::assertFalse(
                $this->validator->is_safe($target),
                "Expected SSRF validator to block target: {$target}"
            );
        }
    }

    public function testAllowsPublicRoutableIpAddresses(): void
    {
        self::assertTrue($this->validator->is_safe('93.184.216.34'));
        self::assertTrue($this->validator->is_safe('https://1.1.1.1/health'));
    }
}
