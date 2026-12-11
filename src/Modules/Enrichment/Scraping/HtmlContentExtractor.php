<?php

namespace FormsIA\Modules\Enrichment\Scraping;

defined('ABSPATH') || exit;

final class HtmlContentExtractor {

    public function extract(string $html, string $url): string {
        $title = '';
        $description = '';
        $h1_tags = [];

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            $title = trim(strip_tags($matches[1]));
        }

        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $description = trim($matches[1]);
        } elseif (preg_match('/<meta[^>]*property=["\']og:description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $description = trim($matches[1]);
        }

        if (preg_match_all('/<h1[^>]*>(.*?)<\/h1>/is', $html, $matches)) {
            foreach ($matches[1] as $h1) {
                $clean_h1 = trim(strip_tags($h1));

                if ($clean_h1 !== '') {
                    $h1_tags[] = $clean_h1;
                }
            }
        }

        $clean_body = preg_replace('/<(script|style|svg|noscript)[^>]*?>.*?<\/\\1>/si', '', $html);
        $clean_body = strip_tags((string) $clean_body);
        $clean_body = preg_replace('/\s+/', ' ', $clean_body);
        $sample_text = substr(trim((string) $clean_body), 0, 1200);

        $output = 'URL Empresa: ' . esc_url($url) . "\n";
        $output .= 'Título Web: ' . sanitize_text_field($title) . "\n";
        $output .= 'Meta Descripción: ' . sanitize_text_field($description) . "\n";

        if (!empty($h1_tags)) {
            $safe_h1 = array_map('sanitize_text_field', array_slice($h1_tags, 0, 3));
            $output .= 'Titulares Principales (H1): ' . implode(' | ', $safe_h1) . "\n";
        }

        $output .= 'Texto Destacado de Inicio: ' . sanitize_text_field($sample_text);

        return $output;
    }
}