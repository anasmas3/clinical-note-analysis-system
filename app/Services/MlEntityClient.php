<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SDD 5.2 and 5.5: optional scispaCy service. POSTs the note text to ml_url and
 * gives up after 3 seconds or on any error (FR-29, NFR-22). Off by default.
 * The address must be on this machine, so note text never leaves it (NFR-12).
 */
class MlEntityClient
{
    public function __construct(private SettingsService $settings) {}

    /** @return list<array{text: string, label: string, start: int, end: int, score: float}> */
    public function entities(string $text): array
    {
        $url = (string) $this->settings->get('ml_url');
        $host = parse_url($url, PHP_URL_HOST);
        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return [];
        }

        try {
            $response = Http::timeout(3)->connectTimeout(3)->acceptJson()->post($url, ['text' => $text]);
            if (! $response->successful()) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        $found = [];
        foreach ((array) $response->json() as $item) {
            if (isset($item['text'], $item['label'], $item['start'], $item['end'])
                && in_array($item['label'], ['DISEASE', 'CHEMICAL'], true)) {
                $found[] = [
                    'text' => (string) $item['text'],
                    'label' => $item['label'],
                    'start' => (int) $item['start'],
                    'end' => (int) $item['end'],
                    'score' => (float) ($item['score'] ?? 1),
                ];
            }
        }

        return $found;
    }
}
