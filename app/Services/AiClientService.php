<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AiClientService
{
    public static function providers(): array
    {
        return [
            'glm'        => ['label' => 'GLM (Zhipu AI)', 'model' => 'glm-4-plus', 'url' => 'https://open.bigmodel.cn/api/paas/v4/chat/completions'],
            'openrouter' => ['label' => 'OpenRouter', 'model' => 'deepseek/deepseek-chat', 'url' => 'https://openrouter.ai/api/v1/chat/completions'],
            'deepseek'   => ['label' => 'DeepSeek', 'model' => 'deepseek-chat', 'url' => 'https://api.deepseek.com/chat/completions'],
            'groq'       => ['label' => 'Groq LLM', 'model' => 'llama-3.3-70b-versatile', 'url' => 'https://api.groq.com/openai/v1/chat/completions'],
            'openai'     => ['label' => 'OpenAI', 'model' => 'gpt-4o-mini', 'url' => 'https://api.openai.com/v1/chat/completions'],
            'gemini'     => ['label' => 'Google Gemini', 'model' => 'gemini-2.0-flash', 'url' => ''],
            'anthropic'  => ['label' => 'Anthropic Claude', 'model' => 'claude-3-5-sonnet-latest', 'url' => 'https://api.anthropic.com/v1/messages'],
            'custom'     => ['label' => 'Custom OpenAI-Compatible', 'model' => 'gpt-4o-mini', 'url' => ''],
        ];
    }

    public static function chat(
        string $provider,
        string $apiKey,
        string $model,
        string $baseUrl,
        string $system,
        string $user,
        int $timeout = 60
    ): string {
        $meta = self::providers()[$provider] ?? self::providers()['glm'];
        $m = trim($model) !== '' ? trim($model) : $meta['model'];

        if ($provider === 'gemini') {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$m}:generateContent?key=" . urlencode($apiKey);
            $res = Http::timeout($timeout)->post($url, [
                'contents' => [['parts' => [['text' => ($system !== '' ? $system . "\n\n" : '') . $user]]]],
            ]);
            if (!$res->successful()) {
                throw new \RuntimeException('Gemini error (' . $res->status() . '): ' . ($res->json('error.message') ?? 'Cek API Key / Model'));
            }
            return (string) data_get($res->json(), 'candidates.0.content.parts.0.text', '');
        }

        if ($provider === 'anthropic') {
            $url = trim($baseUrl) !== '' ? trim($baseUrl) : $meta['url'];
            $res = Http::timeout($timeout)->withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->post($url, [
                'model'      => $m,
                'max_tokens' => 1800,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ]);
            if (!$res->successful()) {
                throw new \RuntimeException('Anthropic error (' . $res->status() . '): ' . ($res->json('error.message') ?? 'Cek API Key / Model'));
            }
            return (string) data_get($res->json(), 'content.0.text', '');
        }

        $endpoint = trim($baseUrl) !== '' ? trim($baseUrl) : $meta['url'];
        if ($endpoint === '') {
            throw new \RuntimeException('Endpoint URL wajib diisi untuk provider Custom.');
        }

        $headers = [];
        if ($provider === 'openrouter') {
            $headers = [
                'HTTP-Referer' => config('app.url', 'https://internal.hvmdigital.id'),
                'X-Title'      => 'HVM Digital Internal',
            ];
        }

        $messages = [];
        if ($system !== '') {
            $messages[] = ['role' => 'system', 'content' => $system];
        }
        $messages[] = ['role' => 'user', 'content' => $user];

        $res = Http::timeout($timeout)->withHeaders($headers)->withToken($apiKey)->post($endpoint, [
            'model'       => $m,
            'temperature' => 0.3,
            'messages'    => $messages,
        ]);

        if (!$res->successful()) {
            $errMsg = $res->json('error.message') ?? $res->json('message') ?? ('HTTP ' . $res->status());
            throw new \RuntimeException(strtoupper($provider) . ' error (' . $res->status() . '): ' . $errMsg);
        }

        return (string) data_get($res->json(), 'choices.0.message.content', '');
    }
}
