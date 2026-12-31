<?php

namespace App\Http\Controllers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PersonalFinanceController extends Controller
{
    private function ensureTables(): void
    {
        if (!Schema::hasTable('personal_finance_wallets')) {
            Schema::create('personal_finance_wallets', function (Blueprint $t) {
                $t->id();
                $t->string('owner_key', 80)->index();
                $t->string('name', 80);
                $t->decimal('balance_initial', 15, 2)->default(0);
                $t->string('color', 16)->default('#0F172A');
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('personal_finance_entries')) {
            Schema::create('personal_finance_entries', function (Blueprint $t) {
                $t->id();
                $t->string('owner_key', 80)->index();
                $t->unsignedBigInteger('wallet_id')->nullable()->index();
                $t->enum('type', ['income', 'expense']);
                $t->decimal('amount', 15, 2)->default(0);
                $t->string('category', 60)->default('Lainnya');
                $t->date('entry_date')->index();
                $t->text('note_encrypted')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('personal_finance_settings')) {
            Schema::create('personal_finance_settings', function (Blueprint $t) {
                $t->string('owner_key', 80)->primary();
                $t->string('pin_hash', 255)->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }
    }

    private function guardSuperAdmin(Request $request): string
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403, 'Akses ditolak.');
        }
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        if ($teamId !== '') {
            return 'team:' . $teamId;
        }
        $admin = trim((string) ($request->session()->get('admin') ?? ''));
        if ($admin === '') {
            abort(403, 'Akses ditolak.');
        }
        return 'admin:' . strtolower($admin);
    }

    private function isPinUnlocked(Request $request, string $ownerKey): bool
    {
        $row = DB::table('personal_finance_settings')->where('owner_key', $ownerKey)->first();
        if (!$row || empty($row->pin_hash)) {
            return true;
        }
        $unlockedAt = (int) $request->session()->get('pf_unlocked_at', 0);
        if ($unlockedAt > 0 && (time() - $unlockedAt) <= 600) {
            $request->session()->put('pf_unlocked_at', time());
            return true;
        }
        return false;
    }

    private function decryptNote(?string $cipher): string
    {
        if (!$cipher) return '';
        try {
            return Crypt::decryptString($cipher);
        } catch (\Throwable) {
            return '';
        }
    }

    public function index(Request $request): View
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();

        $settings = DB::table('personal_finance_settings')->where('owner_key', $ownerKey)->first();
        $hasPin = !empty($settings?->pin_hash);
        $isUnlocked = $this->isPinUnlocked($request, $ownerKey);

        $year = (int) ($request->query('year') ?: date('Y'));
        $month = (int) ($request->query('month') ?: date('n'));
        if ($month < 0 || $month > 12) $month = (int) date('n');
        $walletFilter = $request->query('wallet_id') ? (int) $request->query('wallet_id') : 0;

        $wallets = collect();
        $entries = collect();
        $totalBalance = 0.0;
        $monthIncome = 0.0;
        $monthExpense = 0.0;
        $catBreakdown = [];

        if ($isUnlocked) {
            $wallets = DB::table('personal_finance_wallets')
                ->where('owner_key', $ownerKey)
                ->orderBy('name')
                ->get();

            // Compute live wallet balances
            $sums = DB::table('personal_finance_entries')
                ->select('wallet_id', 'type', DB::raw('SUM(amount) as total'))
                ->where('owner_key', $ownerKey)
                ->groupBy('wallet_id', 'type')
                ->get();
            $deltaMap = [];
            foreach ($sums as $s) {
                $wid = (int) ($s->wallet_id ?? 0);
                $deltaMap[$wid] = ($deltaMap[$wid] ?? 0.0) + ($s->type === 'income' ? (float) $s->total : -(float) $s->total);
            }
            $wallets = $wallets->map(function ($w) use ($deltaMap, &$totalBalance) {
                $w->current_balance = (float) $w->balance_initial + ($deltaMap[(int) $w->id] ?? 0.0);
                $totalBalance += $w->current_balance;
                return $w;
            });

            $q = DB::table('personal_finance_entries')
                ->where('owner_key', $ownerKey)
                ->whereYear('entry_date', $year);
            if ($month > 0) {
                $q->whereMonth('entry_date', $month);
            }
            if ($walletFilter > 0) {
                $q->where('wallet_id', $walletFilter);
            }
            $entries = $q->orderByDesc('entry_date')->orderByDesc('id')->get()->map(function ($e) {
                $e->note = $this->decryptNote($e->note_encrypted);
                unset($e->note_encrypted);
                return $e;
            });

            foreach ($entries as $e) {
                if ($e->type === 'income') {
                    $monthIncome += (float) $e->amount;
                } else {
                    $monthExpense += (float) $e->amount;
                    $cat = $e->category ?: 'Lainnya';
                    $catBreakdown[$cat] = ($catBreakdown[$cat] ?? 0.0) + (float) $e->amount;
                }
            }
            arsort($catBreakdown);
        }

        $categories = ['Gaji / Prive', 'Makan & Minum', 'Transport', 'Tagihan & Rumah', 'Operasional Pribadi', 'Tabungan / Investasi', 'Belanja', 'Kesehatan', 'Lainnya'];
        $monthNet = $monthIncome - $monthExpense;

        return view('teams.personal-finance', compact(
            'hasPin', 'isUnlocked', 'wallets', 'entries', 'year', 'month', 'walletFilter',
            'totalBalance', 'monthIncome', 'monthExpense', 'monthNet', 'catBreakdown', 'categories'
        ));
    }

    public function unlockPin(Request $request): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        $pin = trim((string) $request->input('pin', ''));
        $row = DB::table('personal_finance_settings')->where('owner_key', $ownerKey)->first();
        if (!$row || empty($row->pin_hash)) {
            $request->session()->put('pf_unlocked_at', time());
            return response()->json(['ok' => true]);
        }
        if (!Hash::check($pin, (string) $row->pin_hash)) {
            return response()->json(['ok' => false, 'message' => 'PIN salah.'], 422);
        }
        $request->session()->put('pf_unlocked_at', time());
        return response()->json(['ok' => true]);
    }

    public function savePin(Request $request): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        $pin = trim((string) $request->input('pin', ''));
        if ($pin === '') {
            DB::table('personal_finance_settings')->where('owner_key', $ownerKey)->delete();
            $request->session()->forget('pf_unlocked_at');
            return response()->json(['ok' => true, 'message' => 'PIN lock dinonaktifkan.']);
        }
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            return response()->json(['ok' => false, 'message' => 'PIN harus 4–6 digit angka.'], 422);
        }
        DB::table('personal_finance_settings')->updateOrInsert(
            ['owner_key' => $ownerKey],
            ['pin_hash' => Hash::make($pin), 'updated_at' => now()]
        );
        $request->session()->put('pf_unlocked_at', time());
        return response()->json(['ok' => true, 'message' => 'PIN lock berhasil disimpan.']);
    }

    public function lockNow(Request $request): JsonResponse
    {
        $this->guardSuperAdmin($request);
        $request->session()->forget('pf_unlocked_at');
        return response()->json(['ok' => true]);
    }

    public function storeWallet(Request $request): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        if (!$this->isPinUnlocked($request, $ownerKey)) {
            return response()->json(['ok' => false, 'message' => 'Terkunci PIN.'], 403);
        }
        $name = trim(strip_tags((string) $request->input('name', '')));
        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'Nama dompet wajib diisi.'], 422);
        }
        $bal = (float) preg_replace('/[^0-9.-]/', '', (string) $request->input('balance_initial', '0'));
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $request->input('color', '')) ? (string) $request->input('color') : '#0F172A';

        $id = DB::table('personal_finance_wallets')->insertGetId([
            'owner_key'       => $ownerKey,
            'name'            => mb_substr($name, 0, 80),
            'balance_initial' => $bal,
            'color'           => $color,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function deleteWallet(Request $request, int $id): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        if (!$this->isPinUnlocked($request, $ownerKey)) {
            return response()->json(['ok' => false, 'message' => 'Terkunci PIN.'], 403);
        }
        DB::table('personal_finance_wallets')->where('id', $id)->where('owner_key', $ownerKey)->delete();
        return response()->json(['ok' => true]);
    }

    public function storeEntry(Request $request): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        if (!$this->isPinUnlocked($request, $ownerKey)) {
            return response()->json(['ok' => false, 'message' => 'Terkunci PIN.'], 403);
        }
        $type = $request->input('type') === 'income' ? 'income' : 'expense';
        $amount = (float) preg_replace('/[^0-9.]/', '', str_replace('.', '', (string) $request->input('amount', '0')));
        if ($amount <= 0) {
            return response()->json(['ok' => false, 'message' => 'Nominal harus lebih dari 0.'], 422);
        }
        $walletId = $request->input('wallet_id') ? (int) $request->input('wallet_id') : null;
        if ($walletId) {
            $ownsWallet = DB::table('personal_finance_wallets')->where('id', $walletId)->where('owner_key', $ownerKey)->exists();
            if (!$ownsWallet) $walletId = null;
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('entry_date', '')) ? (string) $request->input('entry_date') : date('Y-m-d');
        $cat = trim(strip_tags((string) $request->input('category', 'Lainnya'))) ?: 'Lainnya';
        $note = trim(strip_tags((string) $request->input('note', '')));

        $id = DB::table('personal_finance_entries')->insertGetId([
            'owner_key'      => $ownerKey,
            'wallet_id'      => $walletId,
            'type'           => $type,
            'amount'         => $amount,
            'category'       => mb_substr($cat, 0, 60),
            'entry_date'     => $date,
            'note_encrypted' => $note !== '' ? Crypt::encryptString(mb_substr($note, 0, 500)) : null,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function deleteEntry(Request $request, int $id): JsonResponse
    {
        $ownerKey = $this->guardSuperAdmin($request);
        $this->ensureTables();
        if (!$this->isPinUnlocked($request, $ownerKey)) {
            return response()->json(['ok' => false, 'message' => 'Terkunci PIN.'], 403);
        }
        DB::table('personal_finance_entries')->where('id', $id)->where('owner_key', $ownerKey)->delete();
        return response()->json(['ok' => true]);
    }
}
