<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TavilySearchService
{
            public function searchDevice(
            string $name,
            bool $forceRefresh = false
        ): array {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            return $this->failure('invalid_query');
        }

        $cacheKey = 'tavily_device:v2:'
            . hash('sha256', Str::lower($name));

        $cached = Cache::get($cacheKey);

        if (! $forceRefresh && is_array($cached)) {
            return $cached;
        }

        $apiKey = trim(
            (string) config('services.tavily.api_key')
        );

        $baseUrl = rtrim(
            (string) config('services.tavily.base_url'),
            '/'
        );

        if (
            $apiKey === ''
            || ! filter_var($baseUrl, FILTER_VALIDATE_URL)
            || parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
        ) {
            return $this->failure('not_configured');
        }

        $query = $name
            . ' official smartphone specifications '
            . 'chipset RAM storage display resolution '
            . 'refresh rate camera battery dimensions '
            . 'operating system release date';

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(
                    config(
                        'services.tavily.connect_timeout',
                        5
                    )
                )
                ->timeout(
                    config('services.tavily.timeout', 30)
                )
                ->post($baseUrl . '/search', [
                    'query' => $query,
                    'topic' => 'general',
                    'search_depth' => 'basic',
                    'max_results' => 5,
                    'include_answer' => false,
                    'include_raw_content' => true,
                    'include_images' => true,
                    'include_image_descriptions' => true,
                ]);

            if ($response->failed()) {
                Log::warning('Tavily search failed', [
                    'http_status' => $response->status(),
                ]);

                return $this->failure(
                    'provider_error',
                    $response->status()
                );
            }

            $results = $response->json('results');

            if (! is_array($results)) {
                return $this->failure(
                    'invalid_response'
                );
            }

            $sources = collect($results)
                ->filter(fn ($item) =>
                    is_array($item)
                    && isset($item['url'])
                    && is_string($item['url'])
                    && filter_var(
                        $item['url'],
                        FILTER_VALIDATE_URL
                    )
                    && parse_url(
                        $item['url'],
                        PHP_URL_SCHEME
                    ) === 'https'
                )
                ->map(function (array $item) {
                    $rawContent = $item['raw_content']
                        ?? null;

                    $content = is_string($rawContent)
                        && trim($rawContent) !== ''
                        ? $rawContent
                        : ($item['content'] ?? '');

                    return [
                        'title' => mb_substr(
                            (string) ($item['title'] ?? ''),
                            0,
                            300
                        ),

                        'url' => $item['url'],

                        'content' => is_string($content)
                            ? mb_substr($content, 0, 8000)
                            : '',

                        'score' => is_numeric(
                            $item['score'] ?? null
                        )
                            ? (float) $item['score']
                            : null,
                    ];
                })
                ->filter(fn ($source) =>
                    trim($source['content']) !== ''
                )
                ->unique('url')
                ->values()
                ->all();


$rawImages = collect($response->json('images') ?? [])
    ->concat(
        collect($results)->flatMap(
            fn ($item) => $item['images'] ?? []
        )
    );

            $images = $rawImages
                ->map(function ($image) {
                    if (is_string($image)) {
                        $image = ['url' => $image];
                    }

                    if (! is_array($image)) {
                        return null;
                    }

                    $url = $image['url'] ?? null;

                    if (
                        ! is_string($url)
                        || ! filter_var($url, FILTER_VALIDATE_URL)
                        || parse_url($url, PHP_URL_SCHEME) !== 'https'
                    ) {
                        return null;
                    }

                    return [
                        'url' => $url,
                        'description' => is_string(
                            $image['description'] ?? null
                        )
                            ? $image['description']
                            : null,
                    ];
                })
                ->filter()
                ->unique('url')
                ->take(15)
                ->values()
                ->all();


            $result = [
                'status' => 'available',
                'provider' => 'tavily',
                'reason' => null,
                'http_status' => $response->status(),
                'query' => $query,
                'sources' => $sources,
                'images' => $images,
                'searched_at' => now()->toIso8601String(),
            ];

            Cache::put(
                $cacheKey,
                $result,
                now()->addDays(7)
            );

            return $result;

        } catch (ConnectionException $exception) {
            Log::warning('Tavily connection failed');

            return $this->failure('connection_error');
        }
    }

    private function failure(
        string $reason,
        ?int $httpStatus = null
    ): array {
        return [
            'status' => 'unavailable',
            'provider' => 'tavily',
            'reason' => $reason,
            'http_status' => $httpStatus,
            'query' => null,
            'sources' => [],
            'searched_at' => null,
            'images' => [],
        ];
    }
}
