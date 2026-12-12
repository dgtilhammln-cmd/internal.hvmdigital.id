<?php

namespace App\Http\Controllers;

use App\Services\AiClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = in_array($request->query('tab'), ['ai', 'internal', 'security', 'legal'], true) ? $request->query('tab') : 'ai';

        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        $internalSettings = DB::table('internal_settings')->pluck('setting_value', 'setting_key')->toArray();

        $lockType = 'none';
        $teamId = $request->session()->get('team_id');
        if ($teamId) {
            $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
            if ($team && !empty($team->app_lock_hash) && in_array($team->app_lock_type, ['pin', 'pattern'], true)) {
                $lockType = $team->app_lock_type;
            }
        }

        return view('settings.index', compact('activeTab', 'aiSettings', 'internalSettings', 'lockType'));
    }

    public function saveAi(Request $request): RedirectResponse
    {
        $fields = [
            'ai_provider'  => (string) $request->input('ai_provider', 'glm'),
            'ai_api_key'   => (string) $request->input('ai_api_key', ''),
            'ai_model'     => (string) $request->input('ai_model', 'glm-4-plus'),
            'ai_base_url'  => (string) $request->input('ai_base_url', ''),
            'stt_provider' => (string) $request->input('stt_provider', 'groq'),
            'stt_api_key'  => (string) $request->input('stt_api_key', ''),
            'ai_name'      => (string) $request->input('ai_name', 'Asisten HVM'),
            'ai_persona'   => (string) $request->input('ai_persona', ''),
        ];

        if ($request->hasFile('ai_icon') && $request->file('ai_icon')->isValid()) {
            $ext = strtolower($request->file('ai_icon')->getClientOriginalExtension());
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
                $dir = public_path('uploads/ai');
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fn = 'ai_icon.' . $ext;
                $request->file('ai_icon')->move($dir, $fn);
                $fields['ai_icon'] = $fn;
            }
        }

        foreach ($fields as $k => $v) {
            DB::table('ai_settings')->updateOrInsert(
                ['setting_key' => $k],
                ['setting_value' => trim($v)]
            );
        }

        return redirect()->route('settings.index', ['tab' => 'ai'])->with('popup', 'Pengaturan AI Asisten disimpan!');
    }

    public function testAi(Request $request): JsonResponse
    {
        $provider = trim((string) $request->input('ai_provider', 'glm'));
        $apiKey   = trim((string) $request->input('ai_api_key', ''));
        $model    = trim((string) $request->input('ai_model', ''));
        $baseUrl  = trim((string) $request->input('ai_base_url', ''));

        if ($apiKey === '') {
            return response()->json(['ok' => false, 'message' => 'AI API Key masih kosong.'], 422);
        }

        $start = microtime(true);
        try {
            $reply = AiClientService::chat(
                $provider,
                $apiKey,
                $model,
                $baseUrl,
                'Reply briefly.',
                'Balas dengan kata: KONEKSI OK',
                20
            );
            $ms = (int) round((microtime(true) - $start) * 1000);
            $preview = mb_substr(trim(preg_replace('/\s+/', ' ', $reply)), 0, 60);

            return response()->json([
                'ok'      => true,
                'message' => strtoupper($provider) . " terhubung! ({$ms}ms) — " . ($preview ?: 'OK'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function saveInternal(Request $request): RedirectResponse
    {
        $inputs = $request->input('internal', []);
        if (is_array($inputs)) {
            foreach ($inputs as $k => $v) {
                DB::table('internal_settings')->updateOrInsert(
                    ['setting_key' => trim((string) $k)],
                    ['setting_value' => trim((string) $v)]
                );
            }
        }

        return redirect()->route('settings.index', ['tab' => 'internal'])->with('popup', 'Data internal HVM disimpan!');
    }

    public function saveSecurity(Request $request): RedirectResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Login dengan akun Team terlebih dahulu untuk mengatur PIN/Pola.');
        }

        $type = (string) $request->input('app_lock_type', 'none');
        if (!in_array($type, ['none', 'pin', 'pattern'], true)) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Tipe kunci keamanan tidak valid.');
        }

        if ($type === 'none') {
            DB::table('teams')->where('team_id', $teamId)->update([
                'app_lock_type' => 'none',
                'app_lock_hash' => null,
            ]);
            Cache::forget("hvm_lock_type:{$teamId}");
            $request->session()->put('hvm_locked', false);

            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('popup', 'Kunci PIN / Pola dinonaktifkan.');
        }

        $secret = trim((string) $request->input('app_lock_secret', ''));
        if ($type === 'pin') {
            if (!preg_match('/^\d{4,6}$/', $secret)) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'PIN harus terdiri dari 4 sampai 6 angka.');
            }
        } else {
            if (!preg_match('/^[1-9](-[1-9]){3,8}$/', $secret)) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'Pola harus menghubungkan minimal 4 titik.');
            }
            $nodes = explode('-', $secret);
            if (count($nodes) !== count(array_unique($nodes))) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'Pola tidak valid.');
            }
        }

        DB::table('teams')->where('team_id', $teamId)->update([
            'app_lock_type' => $type,
            'app_lock_hash' => Hash::make($secret),
        ]);
        Cache::forget("hvm_lock_type:{$teamId}");
        $request->session()->put('hvm_locked', false);

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('popup', 'Kunci ' . ($type === 'pin' ? 'PIN' : 'Pola') . ' berhasil disimpan!');
    }

    public function lockStatus(Request $request): JsonResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return response()->json(['type' => 'none', 'locked' => false, 'retry_after' => 0, 'attempts_left' => 5]);
        }

        $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
        $type = ($team && !empty($team->app_lock_hash) && in_array($team->app_lock_type, ['pin', 'pattern'], true))
            ? $team->app_lock_type
            : 'none';

        $cacheKey = $this->lockCacheKey($request, $teamId);
        $state = Cache::get($cacheKey, ['fails' => 0, 'locked_until' => 0]);
        $retryAfter = max(0, (int) ($state['locked_until'] ?? 0) - time());
        $fails = (int) ($state['fails'] ?? 0);

        return response()->json([
            'type'          => $type,
            'locked'        => $type !== 'none' && (bool) $request->session()->get('hvm_locked', false),
            'retry_after'   => $retryAfter,
            'attempts_left' => $retryAfter > 0 ? 0 : max(0, 5 - $fails),
        ]);
    }

    public function engageLock(Request $request): JsonResponse
    {
        $request->session()->put('hvm_locked', true);
        return response()->json(['ok' => true]);
    }

    public function latestNotifications(): JsonResponse
    {
        try {
            $data = Cache::remember('hvm_latest_notifs_v1', 20, function () {
                $items = DB::table('notifications')
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get(['id', 'type', 'title', 'message', 'created_at']);
                $latestId = $items->first()->id ?? 0;

                return [
                    'latest_id' => (int) $latestId,
                    'items'     => $items,
                ];
            });

            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json(['latest_id' => 0, 'items' => []]);
        }
    }

    public function verifyLock(Request $request): JsonResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return response()->json(['ok' => true]);
        }

        $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
        if (!$team || empty($team->app_lock_hash) || ($team->app_lock_type ?? 'none') === 'none') {
            $request->session()->put('hvm_locked', false);
            return response()->json(['ok' => true]);
        }

        $cacheKey = $this->lockCacheKey($request, $teamId);
        $state = Cache::get($cacheKey, ['fails' => 0, 'locked_until' => 0]);
        $now = time();

        if (!empty($state['locked_until']) && $now < (int) $state['locked_until']) {
            $retryAfter = (int) $state['locked_until'] - $now;
            return response()->json([
                'ok'            => false,
                'retry_after'   => $retryAfter,
                'attempts_left' => 0,
                'message'       => "Terlalu banyak percobaan salah. Tunggu {$retryAfter} detik.",
            ], 429);
        }

        $secret = trim((string) $request->input('secret', ''));
        if ($secret !== '' && Hash::check($secret, $team->app_lock_hash)) {
            Cache::forget($cacheKey);
            $request->session()->put('hvm_locked', false);

            return response()->json(['ok' => true]);
        }

        $fails = ((int) ($state['fails'] ?? 0)) + 1;
        $cooldown = match (true) {
            $fails < 5  => 0,
            $fails === 5 => 30,
            $fails === 6 => 60,
            $fails === 7 => 120,
            $fails === 8 => 300,
            default     => 900,
        };

        $lockedUntil = $cooldown > 0 ? $now + $cooldown : 0;
        Cache::put($cacheKey, ['fails' => $fails, 'locked_until' => $lockedUntil], now()->addMinutes(30));

        if ($cooldown > 0) {
            return response()->json([
                'ok'            => false,
                'retry_after'   => $cooldown,
                'attempts_left' => 0,
                'message'       => "Terlalu banyak percobaan salah. Tunggu {$cooldown} detik.",
            ], 429);
        }

        $left = max(0, 5 - $fails);
        return response()->json([
            'ok'            => false,
            'retry_after'   => 0,
            'attempts_left' => $left,
            'message'       => ($team->app_lock_type === 'pin' ? 'PIN' : 'Pola') . " salah! Sisa percobaan: {$left}",
        ], 422);
    }

    private function lockCacheKey(Request $request, string $teamId): string
    {
        return 'hvm_lock_state:' . sha1($teamId . '|' . $request->ip());
    }

    public function legalList(Request $request): JsonResponse
    {
        $parentId = $request->query('parent_id') ? (int) $request->query('parent_id') : null;
        $search = trim((string) $request->query('q', ''));
        $cat = trim((string) $request->query('category', ''));

        $breadcrumbs = [];
        $cur = $parentId;
        $guard = 0;
        while ($cur && $guard++ < 15) {
            $node = DB::table('company_drive_items')->where('id', $cur)->where('type', 'folder')->first(['id', 'parent_id', 'name']);
            if (!$node) break;
            array_unshift($breadcrumbs, ['id' => $node->id, 'name' => $node->name]);
            $cur = $node->parent_id;
        }

        $query = DB::table('company_drive_items')->orderByRaw("type = 'folder' DESC")->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        } else {
            if ($parentId) {
                $query->where('parent_id', $parentId);
            } else {
                $query->whereNull('parent_id');
            }
        }
        if ($cat !== '' && $cat !== 'All') {
            $query->where('category', $cat);
        }

        $items = $query->get();
        $folderIds = $items->where('type', 'folder')->pluck('id')->all();
        $counts = !empty($folderIds)
            ? DB::table('company_drive_items')
                ->select('parent_id', DB::raw('COUNT(*) as total'))
                ->whereIn('parent_id', $folderIds)
                ->groupBy('parent_id')
                ->pluck('total', 'parent_id')
            : collect();

        $teamsMap = DB::table('teams')->get(['name', 'photo', 'position'])->keyBy('name');

        $items = $items->map(function ($it) use ($counts, $teamsMap) {
            $it->child_count = $it->type === 'folder' ? (int) ($counts[$it->id] ?? 0) : 0;
            $tm = $it->created_by ? ($teamsMap[$it->created_by] ?? null) : null;
            $it->creator_photo = $tm->photo ?? null;
            $it->creator_role = $tm->position ?? 'HVM Team';
            return $it;
        });

        return response()->json([
            'ok'          => true,
            'parent_id'   => $parentId,
            'breadcrumbs' => $breadcrumbs,
            'items'       => $items,
        ]);
    }

    public function legalCreateFolder(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'Nama folder wajib diisi.'], 422);
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        $color = trim((string) $request->input('color', '#b8f83b')) ?: '#b8f83b';
        $category = trim((string) $request->input('category', 'Umum')) ?: 'Umum';
        $icon = trim((string) $request->input('icon', 'fa-folder')) ?: 'fa-folder';

        $id = DB::table('company_drive_items')->insertGetId([
            'parent_id'  => $parentId,
            'type'       => 'folder',
            'name'       => mb_substr($name, 0, 200),
            'color'      => mb_substr($color, 0, 32),
            'category'   => mb_substr($category, 0, 60),
            'icon'       => mb_substr($icon, 0, 60),
            'created_by' => (string) $request->session()->get('admin', ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function legalUpload(Request $request): JsonResponse
    {
        $files = $request->file('files');
        if (!$files || !is_array($files)) {
            $single = $request->file('file');
            $files = $single ? [$single] : [];
        }
        if (empty($files)) {
            return response()->json(['ok' => false, 'message' => 'Pilih minimal 1 file untuk diupload.'], 422);
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        $dir = public_path('uploads/legal_drive');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'zip'];
        $uploaded = 0;

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) continue;
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) continue;

            $origName = $file->getClientOriginalName();
            $size = (int) $file->getSize();
            $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $file->move($dir, $storedName);

            DB::table('company_drive_items')->insert([
                'parent_id'  => $parentId,
                'type'       => 'file',
                'name'       => mb_substr($origName, 0, 240),
                'file_path'  => '/uploads/legal_drive/' . $storedName,
                'file_ext'   => $ext,
                'file_size'  => $size,
                'created_by' => (string) $request->session()->get('admin', ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $uploaded++;
        }

        if ($uploaded === 0) {
            return response()->json(['ok' => false, 'message' => 'Format file tidak didukung (gunakan PDF, Office, Gambar, atau ZIP).'], 422);
        }

        return response()->json(['ok' => true, 'uploaded' => $uploaded]);
    }

    public function legalRename(Request $request, int $id): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'Nama tidak boleh kosong.'], 422);
        }

        $upd = [
            'name'       => mb_substr($name, 0, 240),
            'updated_at' => now(),
        ];
        if ($request->filled('color')) $upd['color'] = mb_substr(trim((string) $request->input('color')), 0, 32);
        if ($request->filled('category')) $upd['category'] = mb_substr(trim((string) $request->input('category')), 0, 60);
        if ($request->filled('icon')) $upd['icon'] = mb_substr(trim((string) $request->input('icon')), 0, 60);

        DB::table('company_drive_items')->where('id', $id)->update($upd);

        return response()->json(['ok' => true]);
    }

    public function legalMove(Request $request, int $id): JsonResponse
    {
        $targetParentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        if ($targetParentId === $id) {
            return response()->json(['ok' => false, 'message' => 'Tidak bisa memindahkan folder ke dirinya sendiri.'], 422);
        }

        // Prevent circular nesting
        $cur = $targetParentId;
        $guard = 0;
        while ($cur && $guard++ < 20) {
            if ($cur === $id) {
                return response()->json(['ok' => false, 'message' => 'Tidak bisa memindahkan ke subfolder sendiri.'], 422);
            }
            $cur = DB::table('company_drive_items')->where('id', $cur)->value('parent_id');
            $cur = $cur ? (int) $cur : null;
        }

        DB::table('company_drive_items')->where('id', $id)->update([
            'parent_id'  => $targetParentId,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function legalDestroy(int $id): JsonResponse
    {
        $this->deleteDriveItemRecursive($id);
        return response()->json(['ok' => true]);
    }

    private function deleteDriveItemRecursive(int $id): void
    {
        $item = DB::table('company_drive_items')->where('id', $id)->first();
        if (!$item) return;

        if ($item->type === 'folder') {
            $children = DB::table('company_drive_items')->where('parent_id', $id)->pluck('id');
            foreach ($children as $childId) {
                $this->deleteDriveItemRecursive((int) $childId);
            }
        } elseif (!empty($item->file_path)) {
            $fp = public_path(ltrim($item->file_path, '/'));
            if (is_file($fp)) {
                @unlink($fp);
            }
        }

        DB::table('company_drive_items')->where('id', $id)->delete();
    }
}
