# WP Forms IA (PSR-4)

[![CI](https://github.com/juankarcila/wp-forms-ia-psr4/actions/workflows/ci.yml/badge.svg)](https://github.com/juankarcila/wp-forms-ia-psr4/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.2-777BB4?style=flat)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-blue?style=flat)](LICENSE)

Modular WordPress plugin architected in strict OOP PHP 8.2+ (PSR-4) combining frictionless zero-CAPTCHA anti-spam defense, authenticated AES-256-GCM secret storage, SSRF-hardened corporate domain enrichment, non-blocking asynchronous background queues, AI lead scoring, and a dedicated indexed SQL telemetry table inside WP-Admin.

## Key Engineering Features

- **Zero-CAPTCHA Multi-Layer Shield (`Modules\Shield`):**
  - 64 KB payload cap to prevent memory/serialization abuse.
  - Per-IP sliding-window rate limiter (`RateLimiter`) aware of `CF-Connecting-IP` and `X-Forwarded-For`.
  - Off-screen accessible honeypot field (`ShieldFields::HONEYPOT_FIELD`).
  - Cryptographically signed HMAC-SHA256 minimum human dwell-time trap (`ShieldFields::TIMETRAP_FIELD`, rejecting sub-3s automated posts).
  - Optional invisible Cloudflare Turnstile adapter when configured.
- **Authenticated Secret Encryption at Rest (`Core\Security\Encryption`):**
  - Encrypts API keys (OpenAI, Resend, Turnstile) in `wp_options` using `aes-256-gcm` with 12-byte cryptographic random IVs, 16-byte authentication tags, and `wp_salt()`-derived keys.
- **SSRF-Protected B2B Enrichment (`Modules\Enrichment\Scraping`):**
  - `PublicHostValidator` blocks loopback (`127.0.0.0/8`, `::1`), RFC1918 private ranges (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), link-local cloud metadata IPs (`169.254.169.254`), `metadata.google.internal`, and `kubernetes.default` before issuing outbound HTTP requests.
  - `DomainInspector` distinguishes corporate domains from 25+ public freemail providers.
- **Non-Blocking Asynchronous Pipeline (`BackgroundQueue`):**
  - Persists leads immediately into the dedicated indexed table `wp_forms_ia_leads` (`dbDelta` schema) and dispatches AI classification + domain scraping asynchronously via WP-Cron with shutdown deduplication (`wp_clear_scheduled_hook`).
- **Multi-Form Adapter Layer (`Integrations`):**
  - Clean integration adapters for Generic HTML/AJAX forms, Elementor Pro Forms, and JetEngine Forms, plus a public helper API (`src/PublicApi/functions.php`).
- **Multi-Channel Notifications (`Modules\Notifications`):**
  - Supports Resend REST API, native `wp_mail`, and JSON webhooks with branded HTML templates and macro resolution.

## System Architecture

```mermaid
flowchart TD
    Form["Web Form Submission (Native / Elementor / JetEngine)"] --> Shield["ShieldService (64KB Cap, RateLimiter, Honeypot, HMAC Time-Trap)"]
    Shield -- "Blocked" --> Drop["Reject & Log Spam Reason"]
    Shield -- "Valid" --> Mapper["LeadFieldMapper (Normalize EN/ES Payloads)"]
    Mapper --> DB["LeadRepository -> wp_forms_ia_leads (Indexed SQL Table)"]
    DB --> Queue["BackgroundQueue (WP-Cron + Shutdown Deduplication)"]
    Queue --> SSRF["DomainInspector + PublicHostValidator (SSRF Defense)"]
    SSRF --> Scraper["WebScraper + HtmlContentExtractor"]
    Scraper --> AI["PromptBuilder + OpenAiClient (Strict JSON Lead Score 0-100)"]
    AI --> Update["Update SQL Telemetry & Enrichment Status"]
    Update --> Notify["NotificationService (Resend API / wp_mail / Webhook)"]
    Settings["WP-Admin Settings"] --> Enc["Encryption (AES-256-GCM at Rest)"]
    Enc --> AI
    Enc --> Notify
```

## Directory Structure

```text
src/
├── Admin/                  # WP-Admin menu, asset enqueueing, lifecycle manager
├── Core/
│   ├── Activation/         # Plugin activation/deactivation routines
│   ├── Database/Schema.php # Indexed dbDelta schema (wp_forms_ia_leads)
│   ├── Http/               # Resilient HTTP client wrapper
│   └── Security/           # AES-256-GCM authenticated encryption
├── Integrations/           # Elementor, JetEngine, and Generic form adapters
├── Modules/
│   ├── Enrichment/         # Async queue, SSRF-safe scraper, OpenAI scoring & usage limiter
│   ├── Leads/              # Repository, field mapper, WP-Admin leads telemetry & CSV export
│   ├── Notifications/      # Resend, wp_mail, webhooks, modular email templates
│   ├── Settings/           # Encrypted settings registry & admin views
│   └── Shield/             # Rate limiter, honeypot, HMAC time-trap, optional Turnstile
└── PublicApi/              # Theme/plugin developer helper functions
```

## Local Development & Test Suite

Requirements: PHP 8.2+ with `ext-openssl`, `ext-json`, and Composer.

```bash
composer install
composer lint
composer test
```

The PHPUnit suite executes with lightweight WordPress stubs (`tests/bootstrap.php`) to verify AES-256-GCM encryption and tamper detection, SSRF host blocking, anti-spam shield rules, rate limiting, bilingual lead mapping, and HTML metadata extraction without requiring a live MySQL instance.

## Author

**Juan Camilo Arcila** — Senior WordPress, PHP 8 & Web Performance Engineer  
[studiodigital.co](https://studiodigital.co) | [linkedin.com/in/juankarcila](https://www.linkedin.com/in/juankarcila) | [github.com/juankarcila](https://github.com/juankarcila)
