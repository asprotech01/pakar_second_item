<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;

class GeminiClient
{
    public function generate(
        string $prompt,
        ?string $systemInstruction = null,
        array $options = [],
        array $attachments = []
    ): array {
        $model = trim((string) config('services.gemini.model'));
        $apiKey = trim((string) config('services.gemini.api_key'));
        $baseUrl = rtrim(
            (string) config('services.gemini.base_url'),
            '/'
        );

        $connectTimeout = (int) config(
            'services.gemini.connect_timeout',
            3
        );

        $timeout = (int) config(
            'services.gemini.timeout',
            20
        );

        if (
            $apiKey === ''
            || $model === ''
            || ! filter_var($baseUrl, FILTER_VALIDATE_URL)
            || parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
        ) {
            return $this->failure('not_configured', $model);
        }

        $parts = [
            ['text' => $prompt],
        ];

        foreach ($attachments as $attachment) {
            $parts[] = $attachment;
        }

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'temperature' => $options['temperature'] ?? 0.2,
                'maxOutputTokens' => $options['max_output_tokens'] ?? 8192,
            ],
        ];

        if (! empty($systemInstruction)) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ];
        }

        if ($options['google_search'] ?? false) {
            $payload['tools'] = [
                ['google_search' => new \stdClass()],
            ];
        }

        if ($options['json_mode'] ?? false) {
            $payload['generationConfig']['responseMimeType']
                = 'application/json';
        }

        if (! empty($options['response_schema'])) {
            $payload['generationConfig']['responseSchema']
                = $options['response_schema'];
        }

        $endpoint = $baseUrl
            . '/models/'
            . rawurlencode($model)
            . ':generateContent';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->retry(
                    [2000, 4000],
                    0,
                    function ($exception) {
                        return $exception instanceof RequestException
                            && $exception->response->status() === 503;
                    },
                    throw: false
                )
                ->post($endpoint, $payload);

            if ($response->failed()) {
                Log::warning('Gemini API request failed', [
                    'model' => $model,
                    'http_status' => $response->status(),
                    'provider_status' => $response->json('error.status'),
                ]);

                return $this->failure(
                    'provider_error',
                    $model,
                    $response->status()
                );
            }

            $body = $response->json();

            if (! is_array($body)) {
                return $this->failure(
                    'invalid_response',
                    $model
                );
            }

            $candidate = data_get($body, 'candidates.0', []);

            $finishReason = data_get(
                $candidate,
                'finishReason'
            );

            if ($finishReason !== 'STOP') {
                return $this->failure(
                    'incomplete_response',
                    $model
                );
            }

            $responseParts = data_get(
                $candidate,
                'content.parts',
                []
            );

            $text = collect($responseParts)
                ->filter(
                    fn ($part) => ! ($part['thought'] ?? false)
                )
                ->pluck('text')
                ->filter(fn ($value) => is_string($value))
                ->implode('');

            $text = trim($text);

            if ($text === '') {
                return $this->failure(
                    'empty_response',
                    $model
                );
            }

            return [
                'status' => 'available',
                'provider' => 'gemini',
                'model' => $model,
                'reason' => null,
                'http_status' => $response->status(),
                'text' => $text,
                'grounding_metadata' => data_get(
                    $candidate,
                    'groundingMetadata'
                ),
                'usage_metadata' => data_get(
                    $body,
                    'usageMetadata'
                ),
                'generated_at' => now()->toIso8601String(),
            ];
        } catch (ConnectionException $exception) {
            Log::warning('Gemini API request failed', [
    'model' => $model,
    'http_status' => $response->status(),
    'provider_status' => $response->json('error.status'),
    'provider_message' => $response->json('error.message'),
    'provider_details' => $response->json('error.details'),
    'retry_after' => $response->header('Retry-After'),
]);

            return $this->failure(
                'connection_error',
                $model
            );
        }
    }

    public function generateJson(
        string $prompt,
        ?string $systemInstruction = null,
        array $options = [],
        array $attachments = []
    ): array {
        $options['json_mode'] = $options['json_mode']
            ?? ! ($options['google_search'] ?? false);

        $result = $this->generate(
            $prompt,
            $systemInstruction,
            $options,
            $attachments
        );

        if ($result['status'] !== 'available') {
            return array_merge($result, [
                'data' => null,
            ]);
        }

        $text = trim($result['text']);

        $text = preg_replace(
            '/^```(?:json)?\s*/i',
            '',
            $text
        );

        $text = preg_replace(
            '/\s*```$/',
            '',
            $text
        );

        try {
            $data = json_decode(
                trim($text),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (! is_array($data)) {
                return array_merge($result, [
                    'status' => 'unavailable',
                    'reason' => 'invalid_json',
                    'data' => null,
                ]);
            }

            return array_merge($result, [
                'data' => $data,
            ]);
        } catch (JsonException $exception) {
            return array_merge($result, [
                'status' => 'unavailable',
                'reason' => 'invalid_json',
                'data' => null,
            ]);
        }
    }

    private function failure(
        string $reason,
        string $model,
        ?int $httpStatus = null
    ): array {
        return [
            'status' => 'unavailable',
            'provider' => 'gemini',
            'model' => $model,
            'reason' => $reason,
            'http_status' => $httpStatus,
            'text' => null,
            'grounding_metadata' => null,
            'usage_metadata' => null,
            'generated_at' => null,
        ];
    }
}
