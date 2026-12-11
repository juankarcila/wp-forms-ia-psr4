<?php

namespace FormsIA\Modules\Enrichment\Scraping;

use FormsIA\Core\Http\CurlClient;

defined('ABSPATH') || exit;

final class WebScraper {

    private const CACHE_PREFIX = 'forms_ia_scrape_';
    private const MAX_RESPONSE_BYTES = 262144;

    private $host_validator;
    private $extractor;
    private $http;

    public function __construct(
        ?PublicHostValidator $host_validator = null,
        ?HtmlContentExtractor $extractor = null,
        ?CurlClient $http = null
    ) {
        $this->host_validator = $host_validator ?: new PublicHostValidator();
        $this->extractor = $extractor ?: new HtmlContentExtractor();
        $this->http = $http ?: new CurlClient();
    }

    public function fetch(string $domain): string {
        $clean_domain = (string) preg_replace('#^https?://#', '', strtolower(trim($domain)));
        $clean_domain = explode('/', $clean_domain)[0];

        if ($clean_domain === '') {
            return '';
        }

        $cache_key = self::CACHE_PREFIX . md5($clean_domain);
        $cached = get_transient($cache_key);

        if ($cached !== false) {
            return (string) $cached;
        }

        if (!$this->host_validator->is_safe($clean_domain)) {
            return 'Acceso denegado: Dominio no público o dirección interna restringida (Anti-SSRF).';
        }

        $display_url = 'https://' . $clean_domain;

        $response = $this->request_with_redirects(
            $display_url,
            3.5,
            3
        );

        if (empty($response['success'])) {
            $response = $this->request_with_redirects(
                'http://' . $clean_domain,
                2.5,
                2
            );
        }

        if (empty($response['success'])) {
            $message = 'No fue posible acceder a la web corporativa ('
                . esc_html((string) ($response['error'] ?? 'Error desconocido'))
                . ').';

            set_transient($cache_key, $message, HOUR_IN_SECONDS * 6);

            return $message;
        }

        $html = (string) ($response['body'] ?? '');

        if ($html === '') {
            return 'Sitio web respondió con contenido vacío.';
        }

        $content = $this->extractor->extract($html, $display_url);

        set_transient($cache_key, $content, DAY_IN_SECONDS);

        return $content;
    }

    private function request_with_redirects(string $url, float $timeout, int $max_redirects): array {
        $current_url = $url;

        for ($redirect = 0; $redirect <= $max_redirects; $redirect++) {
            if (!$this->is_safe_url($current_url)) {
                return $this->error('Redirect hacia una dirección no pública bloqueado por Anti-SSRF.');
            }

            $response = $this->http->get(
                $current_url,
                [
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) FormsIA-Intelligence/1.0 (B2B Qualifier)',
                ],
                $timeout,
                self::MAX_RESPONSE_BYTES,
                stripos($current_url, 'https://') === 0
            );

            if (empty($response['success'])) {
                return $response;
            }

            $status = (int) ($response['status'] ?? 0);
            $location = (string) ($response['headers']['location'] ?? '');

            if ($status < 300 || $status >= 400 || $location === '') {
                return $response;
            }

            if ($redirect === $max_redirects) {
                return $this->error('Se excedió el límite permitido de redirecciones HTTP.');
            }

            $next_url = $this->resolve_redirect_url($current_url, $location);

            if ($next_url === '') {
                return $this->error('La URL de redirección recibida no es válida.');
            }

            $current_url = $next_url;
        }

        return $this->error('No fue posible completar la solicitud.');
    }

    private function is_safe_url(string $url): bool {
        $parts = wp_parse_url($url);

        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        return $this->host_validator->is_safe($host);
    }

    private function resolve_redirect_url(string $current_url, string $location): string {
        $location = trim($location);

        if ($location === '') {
            return '';
        }

        if (filter_var($location, FILTER_VALIDATE_URL)) {
            return $location;
        }

        $current = wp_parse_url($current_url);

        if (!is_array($current) || empty($current['scheme']) || empty($current['host'])) {
            return '';
        }

        if (strpos($location, '//') === 0) {
            return $current['scheme'] . ':' . $location;
        }

        $origin = $current['scheme'] . '://' . $current['host'];

        if (!empty($current['port'])) {
            $origin .= ':' . (int) $current['port'];
        }

        if (strpos($location, '/') === 0) {
            return $origin . $location;
        }

        $path = $current['path'] ?? '/';
        $directory = rtrim(str_replace('\\', '/', dirname($path)), '/');

        return $origin . ($directory !== '' ? $directory : '') . '/' . $location;
    }

    private function error(string $message): array {
        return [
            'success' => false,
            'status' => 0,
            'body' => '',
            'headers' => [],
            'error' => $message,
        ];
    }
}