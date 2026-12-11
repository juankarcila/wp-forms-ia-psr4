<?php

declare(strict_types=1);

namespace FormsIA\Tests\Unit;

use FormsIA\Modules\Enrichment\Scraping\HtmlContentExtractor;
use FormsIA\Modules\Leads\Services\LeadFieldMapper;
use PHPUnit\Framework\TestCase;

final class LeadFieldMapperTest extends TestCase
{
    public function testMapsGenericBilingualFieldsAndExcludesInternalShieldTokens(): void
    {
        $mapper = new LeadFieldMapper();
        $mapped = $mapper->from_generic([
            'first_name' => 'Elena',
            'last_name' => 'Vargas',
            'correo' => 'elena@acme-corp.example',
            'whatsapp' => '+1 555 0100',
            'empresa' => 'Acme Engineering',
            'mensaje' => 'Looking for performance optimization on WooCommerce.',
            '_wpnonce' => 'nonce123',
            'forms_ia_hp_verification' => '',
            'forms_ia_tt_stamp' => 'stamp123',
        ]);

        self::assertSame('Elena Vargas', $mapped['contact_name']);
        self::assertSame('elena@acme-corp.example', $mapped['contact_email']);
        self::assertSame('+1 555 0100', $mapped['contact_phone']);
        self::assertSame('Acme Engineering', $mapped['company_name']);
        self::assertSame('Looking for performance optimization on WooCommerce.', $mapped['raw_message']);
    }

    public function testMapsElementorFieldArrays(): void
    {
        $mapper = new LeadFieldMapper();
        $mapped = $mapper->from_elementor([
            'name' => ['value' => 'Marcus Chen'],
            'email' => ['value' => 'marcus@example.org'],
            'phone' => ['value' => '+1 555 0199'],
            'company' => ['value' => 'Northstar Systems'],
            'message' => ['value' => 'Need technical SEO and JSON-LD audit.'],
        ]);

        self::assertSame('Marcus Chen', $mapped['contact_name']);
        self::assertSame('marcus@example.org', $mapped['contact_email']);
        self::assertSame('Northstar Systems', $mapped['company_name']);
    }

    public function testExtractsCleanTextMetadataWithoutScriptsOrStyles(): void
    {
        $extractor = new HtmlContentExtractor();
        $html = <<<'HTML'
<!doctype html>
<html>
<head>
    <title>Acme Cloud Engineering</title>
    <meta name="description" content="Enterprise cloud infrastructure and WordPress engineering.">
    <style>body { color: red; }</style>
</head>
<body>
    <script>console.log("should be stripped");</script>
    <h1>High-Performance Web Architecture</h1>
    <p>We engineer sub-second web platforms.</p>
</body>
</html>
HTML;

        $context = $extractor->extract($html, 'https://example.com');

        self::assertStringContainsString('Acme Cloud Engineering', $context);
        self::assertStringContainsString('Enterprise cloud infrastructure and WordPress engineering.', $context);
        self::assertStringContainsString('High-Performance Web Architecture', $context);
        self::assertStringNotContainsString('console.log', $context);
        self::assertStringNotContainsString('color: red', $context);
    }
}
