<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Laravel-native AI helper — uses Laravel HTTP Client
 */
class AiHelper
{
    /**
     * Call the OpenRouter AI API using Laravel HTTP Client.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @return array{success: bool, content: string, reasoning: string|null, usage: array|null, error: string|null}
     */
    public static function call(array $messages, array $options = []): array
    {
        $apiKey  = config('ai.api_key', '');
        $endpoint = config('ai.endpoint', 'https://openrouter.ai/api/v1/chat/completions');

        Log::info('AI API Call', [
            'endpoint' => $endpoint,
            'model' => $options['model'] ?? config('ai.models.default', 'deepseek/deepseek-chat'),
            'has_api_key' => !empty($apiKey),
        ]);

        if (empty($apiKey)) {
            Log::error('OpenRouter API key is missing');
            return [
                'success'   => false,
                'content'   => '',
                'reasoning' => null,
                'usage'     => null,
                'error'     => 'OpenRouter API key is not configured. Add OPENROUTER_API_KEY to your .env file.',
            ];
        }

        $model       = $options['model']       ?? config('ai.models.default', 'deepseek/deepseek-chat');
        $maxTokens   = $options['max_tokens']  ?? config('ai.max_tokens', 2048);
        $temperature = $options['temperature'] ?? config('ai.temperature', 0.7);
        $timeout     = $options['timeout']     ?? config('ai.timeout', 60);

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
        ];

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . trim($apiKey),
                ])
                ->post($endpoint, $payload);

            $httpCode = $response->status();
            $responseData = $response->json();

            Log::info('AI API Response', ['http_code' => $httpCode]);

            if ($response->failed()) {
                $errorMsg = $responseData['error']['message'] ?? ($responseData['error'] ?? "HTTP {$httpCode} error");
                Log::error('API HTTP Error', ['code' => $httpCode, 'message' => $errorMsg]);
                
                return [
                    'success' => false, 'content' => '', 'reasoning' => null, 'usage' => null,
                    'error'   => 'AI service error: ' . $errorMsg,
                ];
            }

            // Parse the response based on the successful curl response structure
            $content   = $responseData['choices'][0]['message']['content'] ?? '';
            $reasoning = $responseData['choices'][0]['message']['reasoning'] ?? null;
            $usage     = $responseData['usage'] ?? null;

            if (empty($content)) {
                Log::warning('Empty content from AI', ['response' => $responseData]);
                return [
                    'success' => false, 'content' => '', 'reasoning' => null, 'usage' => null,
                    'error'   => 'AI returned empty response. Please try again.',
                ];
            }

            return [
                'success'   => true,
                'content'   => $content,
                'reasoning' => $reasoning,
                'usage'     => $usage,
                'error'     => null,
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('HTTP Connection Error: ' . $e->getMessage());
            return [
                'success' => false, 'content' => '', 'reasoning' => null, 'usage' => null,
                'error'   => 'Cannot connect to AI service. Please check your internet connection.',
            ];
        } catch (\Exception $e) {
            Log::error('HTTP Client Error: ' . $e->getMessage());
            return [
                'success' => false, 'content' => '', 'reasoning' => null, 'usage' => null,
                'error'   => 'Request failed: ' . $e->getMessage(),
            ];
        }
    }
}