<?php

namespace App\Http\Controllers;

use App\Services\AiClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class MeetingAiController extends Controller
{
    public function index(Request $request): View
    {
        $clientId = trim((string) $request->query('client_id', ''));
        $prospectId = trim((string) $request->query('prospect_id', ''));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('meeting_ai_insights as m')
            ->leftJoin('clients as c', 'm.client_id', '=', 'c.client_id')
            ->leftJoin('prospects as p', 'm.prospect_id', '=', 'p.id')
            ->select('m.*', 'c.company_name as client_name', 'p.company_name as prospect_name')
            ->orderByDesc('m.id');

        if ($clientId !== '') {
            $query->where('m.client_id', $clientId);
        }
        if ($prospectId !== '') {
            $query->where('m.prospect_id', (int) $prospectId);
        }
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('m.title', 'like', "%{$search}%")
                  ->orWhere('m.notulen', 'like', "%{$search}%")
                  ->orWhere('c.company_name', 'like', "%{$search}%")
                  ->orWhere('p.company_name', 'like', "%{$search}%");
            });
        }

        $insights = $query->limit(50)->get();
        $clients = DB::table('clients')->orderBy('company_name')->get(['client_id', 'company_name']);
        $prospects = DB::table('prospects')->orderBy('company_name')->get(['id', 'company_name']);

        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        $hasAiKey = !empty($aiSettings['ai_api_key']);
        $hasWhisperKey = !empty($aiSettings['stt_api_key'])
            || (($aiSettings['stt_provider'] ?? '') === 'openai' && ($aiSettings['ai_provider'] ?? '') === 'openai' && $hasAiKey);
        $hasSttKey = $hasWhisperKey
            || (in_array($aiSettings['ai_provider'] ?? '', ['openrouter', 'gemini'], true) && $hasAiKey);

        return view('ai_meeting.index', compact(
            'insights', 'clients', 'prospects', 'clientId', 'prospectId', 'search',
            'aiSettings', 'hasAiKey', 'hasSttKey', 'hasWhisperKey'
        ));
    }

    public function show(int $id): View
    {
        $insight = DB::table('meeting_ai_insights as m')
            ->leftJoin('clients as c', 'm.client_id', '=', 'c.client_id')
            ->leftJoin('prospects as p', 'm.prospect_id', '=', 'p.id')
            ->select('m.*', 'c.company_name as client_name', 'c.pic_name as client_pic', 'p.company_name as prospect_name', 'p.pic as prospect_pic')
            ->where('m.id', $id)
            ->first();

        abort_if(!$insight, 404);

        return view('ai_meeting.show', compact('insight'));
    }

    public function exportPdf(int $id): View
    {
        $insight = DB::table('meeting_ai_insights as m')
            ->leftJoin('clients as c', 'm.client_id', '=', 'c.client_id')
            ->leftJoin('prospects as p', 'm.prospect_id', '=', 'p.id')
            ->select('m.*', 'c.company_name as client_name', 'c.pic_name as client_pic', 'p.company_name as prospect_name', 'p.pic as prospect_pic')
            ->where('m.id', $id)
            ->first();

        abort_if(!$insight, 404);

        return view('ai_meeting.pdf', compact('insight'));
    }

    public function transcribeChunk(Request $request): JsonResponse
    {
        if (!$request->hasFile('audio') || !$request->file('audio')->isValid()) {
            return response()->json(['ok' => false, 'message' => 'File audio tidak valid.'], 422);
        }

        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        $sttProvider = $aiSettings['stt_provider'] ?? 'groq';
        $sttKey = trim((string) ($aiSettings['stt_api_key'] ?? ''));
        $aiProvider = $aiSettings['ai_provider'] ?? 'glm';
        $aiKey = trim((string) ($aiSettings['ai_api_key'] ?? ''));

        if ($sttKey === '' && $sttProvider === 'openai' && $aiProvider === 'openai') {
            $sttKey = $aiKey;
        }

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');

        // Fallback: Only OpenRouter (no Whisper key needed) using live audio-capable OpenRouter models
        if ($sttKey === '' && $aiProvider === 'openrouter' && $aiKey !== '') {
            try {
                $b64 = base64_encode((string) file_get_contents($file->getRealPath()));
                $fmt = in_array($ext, ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a', 'webm'], true) ? $ext : 'webm';
                if ($fmt === 'm4a') $fmt = 'mp4';

                $audioModels = $this->resolveOpenRouterAudioModels();
                $lastErr = 'Tidak ada model audio OpenRouter yang merespons.';

                foreach (array_slice($audioModels, 0, 4) as $audioModel) {
                    $res = Http::timeout(45)
                        ->withHeaders([
                            'HTTP-Referer' => config('app.url', 'https://internal.hvmdigital.id'),
                            'X-Title'      => 'HVM Digital Internal',
                        ])
                        ->withToken($aiKey)
                        ->post('https://openrouter.ai/api/v1/chat/completions', [
                            'model'    => $audioModel,
                            'messages' => [[
                                'role'    => 'user',
                                'content' => [
                                    ['type' => 'text', 'text' => 'Transkrip audio ini ke teks Bahasa Indonesia secara akurat tanpa komentar tambahan. Jika hening/tidak ada suara, balas kosong.'],
                                    ['type' => 'input_audio', 'input_audio' => ['data' => $b64, 'format' => $fmt]],
                                ],
                            ]],
                        ]);

                    if ($res->successful()) {
                        $text = trim((string) data_get($res->json(), 'choices.0.message.content', ''));
                        return response()->json(['ok' => true, 'text' => $text]);
                    }
                    $errTxt = (string) ($res->json('error.message') ?? ('HTTP ' . $res->status()));
                    if ($res->status() === 402 || str_contains(strtolower($errTxt), 'balance for audio')) {
                        return response()->json([
                            'ok'      => false,
                            'message' => 'OpenRouter mewajibkan saldo minimal $0.50 untuk fitur Upload Audio / Google Meet Audio. Solusi GRATIS: buat API Key gratis di console.groq.com lalu masukkan ke Settings → Whisper API Key.',
                        ], 402);
                    }
                    $lastErr = 'OpenRouter (' . $audioModel . '): ' . $errTxt;
                }

                return response()->json(['ok' => false, 'message' => $lastErr], 502);
            } catch (\Throwable $e) {
                return response()->json(['ok' => false, 'message' => 'OpenRouter Audio gagal: ' . $e->getMessage()], 500);
            }
        }

        if ($sttKey === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Whisper API Key belum diisi di Settings → AI Settings.',
            ], 422);
        }

        $filename = 'chunk_' . time() . '.' . $ext;

        $endpoint = $sttProvider === 'openai'
            ? 'https://api.openai.com/v1/audio/transcriptions'
            : 'https://api.groq.com/openai/v1/audio/transcriptions';
        $model = $sttProvider === 'openai' ? 'whisper-1' : 'whisper-large-v3';

        try {
            $response = Http::timeout(45)
                ->withToken($sttKey)
                ->attach('file', fopen($file->getRealPath(), 'r'), $filename)
                ->post($endpoint, [
                    'model'           => $model,
                    'language'        => 'id',
                    'response_format' => 'json',
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Gagal transkrip (' . $response->status() . '): ' . ($response->json('error.message') ?? 'Cek API Key Whisper.'),
                ], 502);
            }

            $text = trim((string) $response->json('text', ''));
            return response()->json(['ok' => true, 'text' => $text]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Koneksi Whisper gagal: ' . $e->getMessage()], 500);
        }
    }

    public function analyze(Request $request): JsonResponse
    {
        $transcript = trim((string) $request->input('transcript', ''));
        if ($transcript === '') {
            return response()->json(['ok' => false, 'message' => 'Transkrip masih kosong.'], 422);
        }

        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        $provider = $aiSettings['ai_provider'] ?? 'glm';
        $apiKey = trim((string) ($aiSettings['ai_api_key'] ?? ''));
        $model = trim((string) ($aiSettings['ai_model'] ?? ''));
        $baseUrl = trim((string) ($aiSettings['ai_base_url'] ?? ''));
        $persona = trim((string) ($aiSettings['ai_persona'] ?? ''));

        if ($apiKey === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'AI API Key belum diisi di Settings → AI Settings.',
            ], 422);
        }

        $systemPrompt = "Anda analis bisnis & notulis rapat B2B agensi digital (Web, SEO, Social Media, Ads). "
            . "Ekstrak data dari transkrip meeting menjadi JSON valid TANPA markdown codeblock, TANPA basa-basi (Bahasa Indonesia). "
            . "PENTING: Untuk field 'notulen', JANGAN membuat ringkasan/summary singkat! Susun NOTULEN RAPAT LENGKAP, RAPIH, & TERSTRUKTUR (berbeda dari transkrip mentah: rapikan tata bahasa, kelompokkan per topik pembahasan, sertakan seluruh poin fakta, angka, argumen, keputusan, dan action items secara lengkap). "
            . ($persona !== '' ? "Gaya/fokus tambahan: {$persona}. " : '')
            . 'Format JSON wajib: {"notulen":"TOPIK PEMBAHASAN & POIN DETAIL:\\n1. [Topik 1]\\n   • [Poin lengkap]\\n   • [Poin lengkap]\\n\\nKEPUTUSAN & KESEPAKATAN:\\n• [Keputusan]\\n\\nACTION ITEMS:\\n• [Tugas] — PIC: [PIC] — Target: [Deadline]","character_analysis":"- Tipe Pengambil Keputusan: ...\\n- Gaya Komunikasi: ...\\n- Trigger & Pantangan: ...","company_analysis":"- Pain Points: ...\\n- Kesiapan Budget & Urgensi: ...\\n- Peluang Layanan HVM: ...","pitching_battlecard":"- 3 Argumen Utama: ...\\n- Antisipasi Keberatan: ...\\n- Next Step: ...","deal_score":75}';

        $userPrompt = "Judul Meeting: " . trim((string) $request->input('title', 'Meeting')) . "\n\nTranskrip:\n" . $transcript;

        try {
            $rawContent = AiClientService::chat($provider, $apiKey, $model, $baseUrl, $systemPrompt, $userPrompt);
            $parsed = $this->parseAiJson($rawContent);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 502);
        }

        $id = $request->input('id') ? (int) $request->input('id') : null;
        $payload = [
            'title'               => mb_substr(trim((string) $request->input('title', 'Meeting AI')), 0, 200),
            'mode'                => in_array($request->input('mode'), ['mic', 'meet_tab', 'upload'], true) ? $request->input('mode') : 'mic',
            'client_id'           => $request->input('client_id') ?: null,
            'prospect_id'         => $request->input('prospect_id') ? (int) $request->input('prospect_id') : null,
            'event_id'            => $request->input('event_id') ? (int) $request->input('event_id') : null,
            'transcript'          => $transcript,
            'notulen'             => $parsed['notulen'],
            'character_analysis'  => $parsed['character_analysis'],
            'company_analysis'    => $parsed['company_analysis'],
            'pitching_battlecard' => $parsed['pitching_battlecard'],
            'deal_score'          => $parsed['deal_score'],
            'updated_at'          => now(),
        ];

        if ($id) {
            DB::table('meeting_ai_insights')->where('id', $id)->update($payload);
        } else {
            $payload['created_by'] = (string) $request->session()->get('admin', '');
            $payload['created_at'] = now();
            $id = DB::table('meeting_ai_insights')->insertGetId($payload);
        }

        $saved = DB::table('meeting_ai_insights')->where('id', $id)->first();
        return response()->json(['ok' => true, 'insight' => $saved]);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::table('meeting_ai_insights')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function resolveOpenRouterAudioModels(): array
    {
        return Cache::remember('openrouter_audio_models_v1', now()->addHours(6), function () {
            try {
                $res = Http::timeout(10)->get('https://openrouter.ai/api/v1/models');
                if ($res->successful()) {
                    $list = collect($res->json('data', []))
                        ->filter(function ($m) {
                            $id = (string) ($m['id'] ?? '');
                            $mods = $m['architecture']['input_modalities'] ?? [];
                            return is_array($mods)
                                && in_array('audio', $mods, true)
                                && !str_contains($id, ':batch')
                                && !str_starts_with($id, '~');
                        })
                        ->sortBy(function ($m) {
                            $id = (string) ($m['id'] ?? '');
                            if (str_contains($id, ':free')) return 0;
                            if (str_contains($id, 'gemini') && str_contains($id, 'flash')) return 1;
                            if (str_contains($id, 'gemini')) return 2;
                            if (str_contains($id, 'flash')) return 3;
                            return 4;
                        })
                        ->pluck('id')
                        ->values()
                        ->all();

                    if (!empty($list)) {
                        return $list;
                    }
                }
            } catch (\Throwable $e) {
                // Fallback below
            }

            return ['google/gemini-4-neon', 'xiaomi/mimo-v2.6-flash', 'meta/muse-ember-1.1:free'];
        });
    }

    private function callAiProvider(string $provider, string $apiKey, string $model, string $baseUrl, string $system, string $user): string
    {
        if ($provider === 'gemini') {
            $m = $model !== '' ? $model : 'gemini-2.0-flash';
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$m}:generateContent?key=" . urlencode($apiKey);
            $res = Http::timeout(60)->post($url, [
                'contents' => [['parts' => [['text' => $system . "\n\n" . $user]]]],
            ]);
            if (!$res->successful()) {
                throw new \RuntimeException('Gemini error (' . $res->status() . '): ' . ($res->json('error.message') ?? 'Gagal'));
            }
            return (string) data_get($res->json(), 'candidates.0.content.parts.0.text', '');
        }

        if ($provider === 'anthropic') {
            $m = $model !== '' ? $model : 'claude-3-5-sonnet-latest';
            $res = Http::timeout(60)->withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->post('https://api.anthropic.com/v1/messages', [
                'model'      => $m,
                'max_tokens' => 1800,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ]);
            if (!$res->successful()) {
                throw new \RuntimeException('Anthropic error (' . $res->status() . '): ' . ($res->json('error.message') ?? 'Gagal'));
            }
            return (string) data_get($res->json(), 'content.0.text', '');
        }

        // OpenAI-compatible (GLM / Zhipu AI & OpenAI)
        $isGlm = $provider === 'glm';
        $endpoint = $baseUrl !== ''
            ? $baseUrl
            : ($isGlm ? 'https://open.bigmodel.cn/api/paas/v4/chat/completions' : 'https://api.openai.com/v1/chat/completions');
        $m = $model !== '' ? $model : ($isGlm ? 'glm-4-plus' : 'gpt-4o-mini');

        $res = Http::timeout(60)->withToken($apiKey)->post($endpoint, [
            'model'       => $m,
            'temperature' => 0.3,
            'messages'    => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ]);

        if (!$res->successful()) {
            throw new \RuntimeException(strtoupper($provider) . ' error (' . $res->status() . '): ' . ($res->json('error.message') ?? 'Cek API Key / Model'));
        }

        return (string) data_get($res->json(), 'choices.0.message.content', '');
    }

    private function parseAiJson(string $raw): array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean);
        $data = json_decode((string) $clean, true);

        if (!is_array($data)) {
            if (preg_match('/\{.*\}/s', (string) $clean, $m)) {
                $data = json_decode($m[0], true);
            }
        }

        if (!is_array($data)) {
            return [
                'notulen'             => $raw,
                'character_analysis'  => '-',
                'company_analysis'    => '-',
                'pitching_battlecard' => '-',
                'deal_score'          => null,
            ];
        }

        return [
            'notulen'             => (string) ($data['notulen'] ?? '-'),
            'character_analysis'  => (string) ($data['character_analysis'] ?? '-'),
            'company_analysis'    => (string) ($data['company_analysis'] ?? '-'),
            'pitching_battlecard' => (string) ($data['pitching_battlecard'] ?? '-'),
            'deal_score'          => isset($data['deal_score']) ? max(0, min(100, (int) $data['deal_score'])) : null,
        ];
    }
}
