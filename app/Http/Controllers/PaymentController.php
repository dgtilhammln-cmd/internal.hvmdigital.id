<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FinanceAuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Spending;
use App\Models\Team;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public static function expenseCategories(): array
    {
        return [
            'operasional' => ['label' => 'Operasional', 'icon' => 'fas fa-cogs', 'color' => '#64748b'],
            'gaji'        => ['label' => 'Gaji / Honor', 'icon' => 'fas fa-users', 'color' => '#3b82f6'],
            'fee'         => ['label' => 'Fee / Komisi', 'icon' => 'fas fa-hand-holding-usd', 'color' => '#8b5cf6'],
            'software'    => ['label' => 'Software / Subscription', 'icon' => 'fas fa-laptop-code', 'color' => '#06b6d4'],
            'hosting'     => ['label' => 'Domain / Hosting / Server', 'icon' => 'fas fa-server', 'color' => '#0ea5e9'],
            'marketing'   => ['label' => 'Marketing / Iklan', 'icon' => 'fas fa-bullhorn', 'color' => '#f97316'],
            'aset'        => ['label' => 'Aset / Inventaris', 'icon' => 'fas fa-boxes', 'color' => '#10b981'],
            'transport'   => ['label' => 'Transportasi & Perjalanan', 'icon' => 'fas fa-car', 'color' => '#14b8a6'],
            'konsumsi'    => ['label' => 'Konsumsi & Meeting', 'icon' => 'fas fa-utensils', 'color' => '#f59e0b'],
            'listrik'     => ['label' => 'Listrik, Internet & Utilitas', 'icon' => 'fas fa-bolt', 'color' => '#eab308'],
            'sewa'        => ['label' => 'Sewa Kantor / Tempat', 'icon' => 'fas fa-building', 'color' => '#6366f1'],
            'atk'         => ['label' => 'ATK & Perlengkapan Kantor', 'icon' => 'fas fa-paperclip', 'color' => '#ec4899'],
            'pajak'       => ['label' => 'Pajak / Retribusi / Legal', 'icon' => 'fas fa-landmark', 'color' => '#ef4444'],
            'bank'        => ['label' => 'Biaya Admin Bank / Transfer', 'icon' => 'fas fa-university', 'color' => '#64748b'],
            'training'    => ['label' => 'Pelatihan & Sertifikasi', 'icon' => 'fas fa-graduation-cap', 'color' => '#a855f7'],
            'maintenance' => ['label' => 'Maintenance & Perbaikan', 'icon' => 'fas fa-tools', 'color' => '#78716c'],
            'lainnya'     => ['label' => 'Lainnya', 'icon' => 'fas fa-receipt', 'color' => '#9ca3af'],
        ];
    }
    public function index(Request $request): View
    {
        $view       = in_array($request->query('view'), ['income', 'expense'], true) ? $request->query('view') : 'income';
        $search     = trim((string) $request->query('q', ''));
        $dateStart  = $this->validDate($request->query('start'), now()->startOfMonth()->format('Y-m-d'));
        $dateEnd    = $this->validDate($request->query('end'), now()->endOfMonth()->format('Y-m-d'));
        $filterPtype = trim((string) $request->query('ptype', ''));
        $filterCat   = trim((string) $request->query('cat', ''));
        $filterMin   = is_numeric($request->query('amin')) ? (int) $request->query('amin') : '';
        $filterMax   = is_numeric($request->query('amax')) ? (int) $request->query('amax') : '';

        $allowedIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = Team::allowedClientCompaniesForSession($request);
        $payScope = function ($query) use ($allowedCompanies) {
            if ($allowedCompanies !== null) {
                if (empty($allowedCompanies)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('company_name', $allowedCompanies);
                }
            }
            return $query;
        };

        $expScope = function ($query) use ($allowedIds) {
            if ($allowedIds !== null) {
                $query->whereRaw('1 = 0');
            }
            return $query;
        };

        // Single-pass aggregate stats
        $payAgg = $payScope(Payment::whereBetween('payment_date', [$dateStart, $dateEnd]))
            ->selectRaw('COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt')
            ->first();
        $expAgg = $expScope(Spending::whereBetween('spending_date', [$dateStart, $dateEnd]))
            ->selectRaw('COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt')
            ->first();

        $totalIn  = (float) ($payAgg->total ?? 0);
        $countIn  = (int) ($payAgg->cnt ?? 0);
        $totalOut = (float) ($expAgg->total ?? 0);
        $countOut = (int) ($expAgg->cnt ?? 0);

        $allocAset    = $totalIn * 0.20;
        $allocGaji    = $totalIn * 0.10;
        $realProfit   = ($totalIn - $totalOut) - $allocAset - $allocGaji;
        $profitMargin = $totalIn > 0 ? round(($realProfit / $totalIn) * 100, 1) : 0;

        // 7-day Cashflow Chart using 2 grouped queries (no N+1)
        $chartStart = Carbon::parse($dateEnd)->subDays(6)->format('Y-m-d');
        $effectiveChartStart = max($chartStart, $dateStart);

        $dailyIn = $payScope(Payment::whereBetween('payment_date', [$effectiveChartStart, $dateEnd]))
            ->selectRaw('payment_date AS d, COALESCE(SUM(amount), 0) AS total')
            ->groupBy('payment_date')
            ->pluck('total', 'd');

        $dailyOut = $expScope(Spending::whereBetween('spending_date', [$effectiveChartStart, $dateEnd]))
            ->selectRaw('spending_date AS d, COALESCE(SUM(amount), 0) AS total')
            ->groupBy('spending_date')
            ->pluck('total', 'd');

        $chartLabels = $chartIncome = $chartExpense = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::parse($dateEnd)->subDays($i);
            $dayStr = $day->format('Y-m-d');
            $chartLabels[] = $day->format('d/m');
            if ($dayStr < $dateStart) {
                $chartIncome[]  = 0.0;
                $chartExpense[] = 0.0;
            } else {
                $chartIncome[]  = (float) ($dailyIn[$dayStr] ?? 0);
                $chartExpense[] = (float) ($dailyOut[$dayStr] ?? 0);
            }
        }

        // Top 5 Clients
        $topClients = $payScope(Payment::whereBetween('payment_date', [$dateStart, $dateEnd]))
            ->selectRaw('company_name, SUM(amount) AS total, COUNT(*) AS trx')
            ->groupBy('company_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Service Breakdown
        $serviceBreakdown = [];
        $svcRows = $payScope(Payment::whereBetween('payment_date', [$dateStart, $dateEnd]))
            ->selectRaw('service_type, SUM(amount) AS total')
            ->groupBy('service_type')
            ->orderByDesc('total')
            ->get();

        foreach ($svcRows as $r) {
            foreach (explode(', ', (string) $r->service_type) as $sv) {
                $sv = trim($sv);
                if ($sv === '') continue;
                $serviceBreakdown[$sv] = ($serviceBreakdown[$sv] ?? 0) + (float) $r->total;
            }
        }
        arsort($serviceBreakdown);

        // Expense Breakdown
        $expenseBreakdown = $expScope(Spending::whereBetween('spending_date', [$dateStart, $dateEnd]))
            ->selectRaw('type, SUM(amount) AS total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->pluck('total', 'type')
            ->toArray();

        // Audit Trail
        $auditRows = $request->session()->get('role') === 'super_admin'
            ? FinanceAuditLog::orderByDesc('created_at')->limit(20)->get()
            : collect();

        // Main Table Query
        if ($view === 'income') {
            $q = $payScope(Payment::whereBetween('payment_date', [$dateStart, $dateEnd]));
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('payment_id', 'like', "%$search%")
                        ->orWhere('company_name', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%");
                });
            }
            if ($filterPtype !== '') $q->where('payment_type', $filterPtype);
            if ($filterMin !== '')   $q->where('amount', '>=', $filterMin);
            if ($filterMax !== '')   $q->where('amount', '<=', $filterMax);
            $rows = $q->orderByDesc('payment_date')->get();
        } else {
            $q = $expScope(Spending::whereBetween('spending_date', [$dateStart, $dateEnd]));
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('detail', 'like', "%$search%")
                        ->orWhere('type', 'like', "%$search%")
                        ->orWhere('vendor', 'like', "%$search%");
                });
            }
            if ($filterCat !== '') $q->where('type', $filterCat);
            if ($filterMin !== '') $q->where('amount', '>=', $filterMin);
            if ($filterMax !== '') $q->where('amount', '<=', $filterMax);
            $rows = $q->orderByDesc('spending_date')->get();
        }

        $lookups = $this->formLookups($request);
        $clientsData = $lookups['clientsData'];
        $invoicesData = $lookups['invoicesData'];
        $expenseCategories = self::expenseCategories();
        $clientLogos = [];
        $logoClientsQ = Client::query();
        if ($allowedIds !== null) {
            empty($allowedIds) ? $logoClientsQ->whereRaw('1 = 0') : $logoClientsQ->whereIn('client_id', $allowedIds);
        }
        foreach ($logoClientsQ->get(['client_id', 'company_name', 'logo_path']) as $clLogo) {
            if (!empty($clLogo->logo_path)) {
                $clientLogos['id:' . $clLogo->client_id] = $clLogo->logo_path;
                $clientLogos['name:' . mb_strtolower(trim((string) $clLogo->company_name))] = $clLogo->logo_path;
            }
        }

        return view('payment.index', compact(
            'view', 'search', 'dateStart', 'dateEnd', 'filterPtype', 'filterCat', 'filterMin', 'filterMax',
            'totalIn', 'totalOut', 'realProfit', 'profitMargin', 'countIn', 'countOut',
            'chartLabels', 'chartIncome', 'chartExpense',
            'topClients', 'serviceBreakdown', 'expenseBreakdown', 'auditRows',
            'rows', 'clientsData', 'clientLogos', 'invoicesData', 'expenseCategories'
        ));
    }

    private function formLookups(Request $request): array
    {
        $allowedIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = $allowedIds === null ? [] : Client::whereIn('client_id', $allowedIds)->pluck('company_name')->all();

        $clientsQ = Client::where('status', 'Active')->orderBy('company_name');
        if ($allowedIds !== null) {
            empty($allowedIds) ? $clientsQ->whereRaw('1 = 0') : $clientsQ->whereIn('client_id', $allowedIds);
        }
        $clientsData = $clientsQ->get(['client_id', 'email', 'company_name', 'whatsapp']);

        $invQ = Invoice::orderByDesc('id')->limit(200);
        if ($allowedIds !== null) {
            if (empty($allowedIds) && empty($allowedCompanies)) {
                $invQ->whereRaw('1 = 0');
            } else {
                $invQ->where(function ($sub) use ($allowedIds, $allowedCompanies) {
                    if (!empty($allowedIds)) $sub->whereIn('client_ref_id', $allowedIds);
                    if (!empty($allowedCompanies)) $sub->orWhereIn('client_name', $allowedCompanies);
                });
            }
        }
        $invoicesData = $invQ->get(['inv_no', 'client_name', 'total', 'service_label', 'status', 'email', 'payment_method', 'paid_at']);

        return compact('clientsData', 'invoicesData', 'allowedIds', 'allowedCompanies');
    }

    public function create(Request $request): View
    {
        $txType = $request->query('type') === 'expense' ? 'expense' : 'income';
        $lookups = $this->formLookups($request);
        $expenseCategories = self::expenseCategories();
        $rom = $this->romanMonth((int) date('n'));
        $nextTransIdPreview = "HVM/{$rom}/" . date('Y') . '/00X';

        return view('payment.create', [
            'txType'             => $txType,
            'clientsData'        => $lookups['clientsData'],
            'invoicesData'       => $lookups['invoicesData'],
            'expenseCategories'  => $expenseCategories,
            'nextTransIdPreview' => $nextTransIdPreview,
        ]);
    }

    public function showIncome(Request $request): View
    {
        $id = trim((string) $request->query('id', ''));
        $payment = Payment::where('payment_id', $id)->firstOrFail();

        $lookups = $this->formLookups($request);
        $allowedIds = $lookups['allowedIds'];
        $allowedCompanies = $lookups['allowedCompanies'];
        if ($allowedIds !== null) {
            $ok = (!empty($payment->client_id) && in_array($payment->client_id, $allowedIds, true))
                || in_array($payment->company_name, $allowedCompanies, true);
            if (!$ok) {
                abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
            }
        }

        $client = null;
        if (!empty($payment->client_id)) {
            $client = Client::where('client_id', $payment->client_id)->first();
        }
        if (!$client && !empty($payment->company_name)) {
            $client = Client::where('company_name', $payment->company_name)->first();
        }

        $linkedInvoice = null;
        if (!empty($payment->invoice_no)) {
            $rawInv = trim((string) $payment->invoice_no);
            $altInv = str_starts_with($rawInv, 'HVM-') ? substr($rawInv, 4) : ('HVM-' . $rawInv);
            $linkedInvoice = Invoice::whereIn('inv_no', [$rawInv, $altInv])->first();
        }

        return view('payment.show', [
            'kind'              => 'income',
            'payment'           => $payment,
            'spending'          => null,
            'client'            => $client,
            'linkedInvoice'     => $linkedInvoice,
            'clientsData'       => $lookups['clientsData'],
            'invoicesData'      => $lookups['invoicesData'],
            'expenseCategories' => self::expenseCategories(),
            'startEditing'      => $request->query('edit') === '1',
        ]);
    }

    public function showExpense(Request $request, int $id): View
    {
        $spending = Spending::findOrFail($id);
        $lookups = $this->formLookups($request);

        return view('payment.show', [
            'kind'              => 'expense',
            'payment'           => null,
            'spending'          => $spending,
            'client'            => null,
            'linkedInvoice'     => null,
            'clientsData'       => $lookups['clientsData'],
            'invoicesData'      => $lookups['invoicesData'],
            'expenseCategories' => self::expenseCategories(),
            'startEditing'      => $request->query('edit') === '1',
        ]);
    }

    public function toggleWaConfirm(Request $request): JsonResponse
    {
        $id = trim((string) $request->input('payment_id', ''));
        $payment = Payment::where('payment_id', $id)->firstOrFail();

        $lookups = $this->formLookups($request);
        $allowedIds = $lookups['allowedIds'];
        $allowedCompanies = $lookups['allowedCompanies'];
        if ($allowedIds !== null) {
            $ok = (!empty($payment->client_id) && in_array($payment->client_id, $allowedIds, true))
                || in_array($payment->company_name, $allowedCompanies, true);
            if (!$ok) {
                return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
            }
        }

        $confirmed = $request->boolean('confirmed');
        $payment->wa_group_confirmed = $confirmed;
        $payment->wa_group_confirmed_at = $confirmed ? now() : null;
        $payment->save();

        $this->auditLog($request, 'UPDATE', 'payments', $id, ($confirmed ? 'Centang' : 'Batalkan') . ' konfirmasi WhatsApp Group');

        return response()->json([
            'ok'                    => true,
            'wa_group_confirmed'    => (bool) $payment->wa_group_confirmed,
            'wa_group_confirmed_at' => $payment->wa_group_confirmed_at ? $payment->wa_group_confirmed_at->format('d M Y, H:i') : null,
        ]);
    }

    public function storeIncome(Request $request): RedirectResponse
    {
        $date   = $this->validDate($request->input('payment_date'), date('Y-m-d'));
        $ts     = strtotime($date);
        $rom    = $this->romanMonth((int) date('n', $ts));
        $year   = (int) date('Y', $ts);
        $prefix = "HVM/$rom/$year/";

        $last = Payment::where('payment_id', 'like', $prefix . '%')
            ->orderByDesc('payment_id')
            ->value('payment_id');

        $seq = $last ? str_pad(((int) substr($last, -3)) + 1, 3, '0', STR_PAD_LEFT) : '001';
        $id  = $prefix . $seq;

        $services = $request->input('service_type');
        $serviceStr = is_array($services) && !empty($services) ? implode(', ', $services) : 'General';
        $amount     = $this->parseNominalInput($request->input('amount', 0));
        $company    = trim((string) $request->input('company_name', ''));
        $proof      = $this->handleUpload($request->file('proof_file'));

        $waConf = $request->boolean('wa_group_confirmed');

        Payment::create([
            'payment_id'            => $id,
            'email'                 => trim((string) $request->input('email', '')),
            'company_name'          => $company,
            'amount'                => $amount,
            'payment_date'          => $date,
            'service_type'          => $serviceStr,
            'payment_type'          => $request->input('payment_type', 'New Client'),
            'proof'                 => $proof,
            'notes'                 => trim((string) $request->input('notes', '')),
            'invoice_no'            => trim((string) $request->input('invoice_no', '')),
            'wa_group_confirmed'    => $waConf,
            'wa_group_confirmed_at' => $waConf ? now() : null,
        ]);

        try {
            DB::table('notifications')->insert([
                'type'    => 'payment',
                'title'   => 'Pemasukan Baru',
                'message' => 'Masuk Rp ' . number_format($amount) . " dari $company",
            ]);
        } catch (\Throwable $e) {
        }
        $this->auditLog($request, 'INSERT', 'payments', $id, 'Tambah pemasukan Rp ' . number_format($amount) . " dari $company");

        if ($request->boolean('_redirect_detail')) {
            return redirect()->route('payment.income.show', ['id' => $id])
                ->with('popup', 'Pemasukan Rp ' . number_format($amount) . ' berhasil dicatat!');
        }

        return redirect()->route('payment.index', [
            'view'  => 'income',
            'start' => date('Y-m-01', $ts),
            'end'   => date('Y-m-t', $ts),
        ])->with('popup', 'Pemasukan Rp ' . number_format($amount) . ' berhasil dicatat!');
    }

    public function updateIncome(Request $request): RedirectResponse
    {
        $id = (string) $request->input('payment_id');
        $payment = Payment::findOrFail($id);

        $date       = $this->validDate($request->input('payment_date'), date('Y-m-d'));
        $ts         = strtotime($date);
        $services   = $request->input('service_type');
        $serviceStr = is_array($services) && !empty($services) ? implode(', ', $services) : 'General';
        $amount     = $this->parseNominalInput($request->input('amount', 0));
        $company    = trim((string) $request->input('company_name', ''));
        $proof      = $this->handleUpload($request->file('proof_file'));

        $data = [
            'email'        => trim((string) $request->input('email', '')),
            'company_name' => $company,
            'amount'       => $amount,
            'payment_date' => $date,
            'service_type' => $serviceStr,
            'payment_type' => $request->input('payment_type', 'New Client'),
            'notes'        => trim((string) $request->input('notes', '')),
            'invoice_no'   => trim((string) $request->input('invoice_no', '')),
        ];
        if ($proof !== null) {
            $data['proof'] = $proof;
        }

        $payment->update($data);
        $this->auditLog($request, 'UPDATE', 'payments', $id, 'Edit pemasukan Rp ' . number_format($amount) . " dari $company");
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Payment In',
            'mengedit',
            "{$company} (Rp " . number_format($amount, 0, ',', '.') . ")",
            $id,
            null,
            $data
        );

        if ($request->boolean('_redirect_detail')) {
            return redirect()->route('payment.income.show', ['id' => $id])
                ->with('popup', 'Perubahan pemasukan berhasil disimpan!');
        }

        return redirect()->route('payment.index', [
            'view'  => 'income',
            'start' => date('Y-m-01', $ts),
            'end'   => date('Y-m-t', $ts),
        ])->with('popup', 'Pemasukan berhasil diubah!');
    }

    public function destroyIncome(Request $request): RedirectResponse
    {
        $id = (string) $request->query('id', '');
        $payment = Payment::find($id);
        if ($payment) {
            if (!empty($payment->proof)) {
                @unlink(public_path('uploads/proofs/' . $payment->proof));
            }
            $this->auditLog($request, 'DELETE', 'payments', $id, "Hapus {$payment->company_name} Rp " . number_format((float) $payment->amount));
            \App\Services\SuperAdminNotifier::notify(
                \App\Services\SuperAdminNotifier::actorName($request),
                'Payment In',
                'menghapus',
                "{$payment->company_name} (Rp " . number_format((float) $payment->amount, 0, ',', '.') . ")",
                $id
            );
            $payment->delete();
        }

        return redirect()->route('payment.index', ['view' => 'income']);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $date   = $this->validDate($request->input('spending_date'), date('Y-m-d'));
        $ts     = strtotime($date);
        $stype  = (string) $request->input('type', 'operasional');
        $detail = trim((string) $request->input('detail', ''));
        $vendor = trim((string) $request->input('vendor', ''));
        $amount = $this->parseNominalInput($request->input('amount', 0));
        $proof  = $this->handleUpload($request->file('proof_file'));

        $spending = Spending::create([
            'type'          => $stype,
            'detail'        => $detail,
            'vendor'        => $vendor,
            'amount'        => $amount,
            'spending_date' => $date,
            'proof'         => $proof,
            'notes'         => trim((string) $request->input('notes', '')),
        ]);

        try {
            DB::table('notifications')->insert([
                'type'    => 'alert',
                'title'   => 'Pengeluaran Baru',
                'message' => 'Keluar Rp ' . number_format($amount) . " untuk $stype",
            ]);
        } catch (\Throwable $e) {
        }
        $this->auditLog($request, 'INSERT', 'spendings', (string) $spending->id, 'Tambah pengeluaran Rp ' . number_format($amount) . " $stype: $detail");

        if ($request->boolean('_redirect_detail')) {
            return redirect()->route('payment.expense.show', ['id' => $spending->id])
                ->with('popup', 'Pengeluaran Rp ' . number_format($amount) . ' berhasil dicatat!');
        }

        return redirect()->route('payment.index', [
            'view'  => 'expense',
            'start' => date('Y-m-01', $ts),
            'end'   => date('Y-m-t', $ts),
        ])->with('popup', 'Pengeluaran Rp ' . number_format($amount) . ' berhasil dicatat!');
    }

    public function updateExpense(Request $request): RedirectResponse
    {
        $id = (int) $request->input('spending_id');
        $spending = Spending::findOrFail($id);

        $date   = $this->validDate($request->input('spending_date'), date('Y-m-d'));
        $ts     = strtotime($date);
        $stype  = (string) $request->input('type', 'operasional');
        $detail = trim((string) $request->input('detail', ''));
        $vendor = trim((string) $request->input('vendor', ''));
        $amount = $this->parseNominalInput($request->input('amount', 0));
        $proof  = $this->handleUpload($request->file('proof_file'));

        $data = [
            'type'          => $stype,
            'detail'        => $detail,
            'vendor'        => $vendor,
            'amount'        => $amount,
            'spending_date' => $date,
            'notes'         => trim((string) $request->input('notes', '')),
        ];
        if ($proof !== null) {
            $data['proof'] = $proof;
        }

        $spending->update($data);
        $this->auditLog($request, 'UPDATE', 'spendings', (string) $id, 'Edit pengeluaran Rp ' . number_format($amount) . " $stype: $detail");
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Payment Expense',
            'mengedit',
            "{$stype} — {$detail} (Rp " . number_format($amount, 0, ',', '.') . ")",
            (string) $id,
            null,
            $data
        );

        if ($request->boolean('_redirect_detail')) {
            return redirect()->route('payment.expense.show', ['id' => $id])
                ->with('popup', 'Perubahan pengeluaran berhasil disimpan!');
        }

        return redirect()->route('payment.index', [
            'view'  => 'expense',
            'start' => date('Y-m-01', $ts),
            'end'   => date('Y-m-t', $ts),
        ])->with('popup', 'Pengeluaran berhasil diubah!');
    }

    public function destroyExpense(Request $request, int $id): RedirectResponse
    {
        $spending = Spending::find($id);
        if ($spending) {
            if (!empty($spending->proof)) {
                @unlink(public_path('uploads/proofs/' . $spending->proof));
            }
            $this->auditLog($request, 'DELETE', 'spendings', (string) $id, "Hapus {$spending->type} Rp " . number_format((float) $spending->amount));
            \App\Services\SuperAdminNotifier::notify(
                \App\Services\SuperAdminNotifier::actorName($request),
                'Payment Expense',
                'menghapus',
                "{$spending->type} — {$spending->detail} (Rp " . number_format((float) $spending->amount, 0, ',', '.') . ")",
                (string) $id
            );
            $spending->delete();
        }

        return redirect()->route('payment.index', ['view' => 'expense']);
    }

    public function export(Request $request): Response|View
    {
        $type   = in_array($request->query('type'), ['income', 'expense', 'mutasi'], true) ? $request->query('type') : 'income';
        $dStart = $this->validDate($request->query('d_start'), now()->startOfMonth()->format('Y-m-d'));
        $dEnd   = $this->validDate($request->query('d_end'), date('Y-m-d'));
        $format = $request->query('format') === 'excel' ? 'excel' : 'pdf';

        if (strtotime($dStart) > strtotime($dEnd)) {
            [$dStart, $dEnd] = [$dEnd, $dStart];
        }

        if ($type === 'income') {
            $rows = Payment::whereBetween('payment_date', [$dStart, $dEnd])
                ->orderBy('payment_date')
                ->get(['payment_date AS Date', 'payment_id AS TransID', 'company_name AS Client', 'service_type AS Service', 'payment_type AS Type', 'amount AS Nominal'])
                ->map(fn ($r) => $r->toArray())
                ->all();
        } elseif ($type === 'expense') {
            $rows = Spending::whereBetween('spending_date', [$dStart, $dEnd])
                ->orderBy('spending_date')
                ->get(['spending_date AS Date', 'type AS Category', 'vendor AS Vendor', 'detail AS Description', 'amount AS Nominal'])
                ->map(fn ($r) => $r->toArray())
                ->all();
        } else {
            $rows = collect(DB::select(
                "SELECT payment_date AS Date, payment_id AS Ref, company_name AS Description, 'INCOME' AS Type, amount AS Nominal
                 FROM payments WHERE payment_date BETWEEN ? AND ?
                 UNION ALL
                 SELECT spending_date, CAST(id AS CHAR), detail, 'EXPENSE', amount
                 FROM spendings WHERE spending_date BETWEEN ? AND ?
                 ORDER BY Date ASC",
                [$dStart, $dEnd, $dStart, $dEnd]
            ))->map(fn ($r) => (array) $r)->all();
        }

        $totalSum = array_sum(array_map(fn ($r) => (float) ($r['Nominal'] ?? 0), $rows));
        $cols     = !empty($rows) ? array_keys($rows[0]) : [];

        if ($format === 'excel') {
            $html = view('payment.export-excel', compact('rows', 'cols', 'totalSum'))->render();
            return response($html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
                'Content-Disposition' => 'attachment; filename=HVM_' . strtoupper($type) . '_' . date('Ymd') . '.xls',
            ]);
        }

        return view('payment.export-pdf', compact('type', 'dStart', 'dEnd', 'rows', 'cols', 'totalSum'));
    }

    private function parseNominalInput(mixed $val): int
    {
        $s = trim((string) $val);
        if ($s === '') return 0;
        if (preg_match('/^-?\d+\.\d{1,2}$/', $s)) {
            return (int) round((float) $s);
        }
        $s = preg_replace('/,\d{1,2}$/', '', $s);
        return (int) preg_replace('/[^0-9]/', '', $s);
    }

    private function validDate(?string $val, string $fallback): string
    {
        return ($val && preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) ? $val : $fallback;
    }

    private function romanMonth(int $m): string
    {
        return [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'][$m] ?? 'I';
    }

    private function auditLog(Request $request, string $action, string $table, string $recordId, string $desc): void
    {
        FinanceAuditLog::create([
            'action'      => $action,
            'table_name'  => $table,
            'record_id'   => $recordId,
            'description' => $desc,
            'user_name'   => (string) $request->session()->get('admin', 'system'),
            'ip'          => (string) $request->ip(),
        ]);
    }

    private function handleUpload(?UploadedFile $file): ?string
    {
        if (!$file || !$file->isValid()) return null;

        $uploadDir = public_path('uploads/proofs');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $ext  = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $tmp  = $file->getRealPath();

        if ($mime === 'application/pdf' || $ext === 'pdf') {
            $fn = time() . '_' . rand(100, 999) . '.pdf';
            $file->move($uploadDir, $fn);
            return $fn;
        }

        if (function_exists('imagecreatefromjpeg') && function_exists('imagewebp') && $tmp) {
            $img = null;
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true) || in_array($ext, ['jpg', 'jpeg'], true)) {
                $img = @imagecreatefromjpeg($tmp);
            } elseif ($mime === 'image/png' || $ext === 'png') {
                $img = @imagecreatefrompng($tmp);
            } elseif ($mime === 'image/gif' || $ext === 'gif') {
                $img = @imagecreatefromgif($tmp);
            } elseif ($mime === 'image/webp' || $ext === 'webp') {
                $img = @imagecreatefromwebp($tmp);
            }

            if ($img) {
                $w = imagesx($img);
                $h = imagesy($img);
                if ($w > 1600) {
                    $nh = (int) ($h * 1600 / $w);
                    $r  = imagecreatetruecolor(1600, $nh);
                    imagecopyresampled($r, $img, 0, 0, 0, 0, 1600, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $r;
                }
                $fn = time() . '_' . rand(100, 999) . '.webp';
                if (@imagewebp($img, $uploadDir . DIRECTORY_SEPARATOR . $fn, 82)) {
                    imagedestroy($img);
                    return $fn;
                }
                imagedestroy($img);
            }
        }

        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? $ext : 'jpg';
        $fn = time() . '_' . rand(100, 999) . '.' . $safeExt;
        $file->move($uploadDir, $fn);
        return $fn;
    }
}
