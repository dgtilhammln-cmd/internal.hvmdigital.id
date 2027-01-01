<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\Team;
use App\Services\InvoiceMailService;
use App\Services\MidtransPaymentLinkService;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $month  = trim((string) $request->query('month', ''));
        $year   = trim((string) $request->query('year', ''));

        $allowedIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = Team::allowedClientCompaniesForSession($request);

        $applyInvScope = function ($query) use ($allowedIds, $allowedCompanies) {
            if ($allowedIds !== null) {
                if (empty($allowedIds) && empty($allowedCompanies)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(function ($sub) use ($allowedIds, $allowedCompanies) {
                        if (!empty($allowedIds)) {
                            $sub->whereIn('client_ref_id', $allowedIds);
                        }
                        if (!empty($allowedCompanies)) {
                            $sub->orWhereIn('client_name', $allowedCompanies);
                        }
                    });
                }
            }
            return $query;
        };

        $q = $applyInvScope(Invoice::query());
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('inv_no', 'like', "%$search%")
                    ->orWhere('client_name', 'like', "%$search%")
                    ->orWhere('service_label', 'like', "%$search%");
            });
        }
        if ($status !== '') {
            $q->where('status', $status);
        }
        if ($month !== '' && ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
            $q->whereMonth('inv_date', (int) $month);
        }
        if ($year !== '' && ctype_digit($year)) {
            $q->whereYear('inv_date', (int) $year);
        }

        $invoices = $q->orderByDesc('inv_date')->orderByDesc('created_at')->get();
        $banks    = BankAccount::orderBy('id')->get();
        $clientsQ = Client::orderBy('company_name');
        if ($allowedIds !== null) {
            empty($allowedIds) ? $clientsQ->whereRaw('1 = 0') : $clientsQ->whereIn('client_id', $allowedIds);
        }
        $clients  = $clientsQ->get(['client_id', 'company_name', 'email', 'logo_path']);
        $clientLogos = [];
        foreach (Client::get(['client_id', 'company_name', 'logo_path']) as $clLogo) {
            if (!empty($clLogo->logo_path)) {
                $clientLogos['id:' . $clLogo->client_id] = $clLogo->logo_path;
                $clientLogos['name:' . mb_strtolower(trim((string) $clLogo->company_name))] = $clLogo->logo_path;
            }
        }
        $prospects = Team::isOwnProspectsOnly($request)
            ? Prospect::where('pic_team', (string) $request->session()->get('admin', ''))->orderBy('company_name')->get(['id', 'company_name'])
            : Prospect::orderBy('company_name')->get(['id', 'company_name']);

        $baseStats     = $applyInvScope(Invoice::query());
        $totalInvoices = (clone $baseStats)->count();
        $unpaidTotal   = (int) (clone $baseStats)->whereIn('status', ['Pending', 'Overdue'])->sum('total');
        $paidTotal     = (int) (clone $baseStats)->where('status', 'Lunas')->sum('total');
        $dpCount       = (clone $baseStats)->whereIn('status', ['DP', 'Pelunasan'])->count();

        $availableYears = Invoice::selectRaw('YEAR(inv_date) as yr')
            ->whereNotNull('inv_date')
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn($y) => (int) $y)
            ->values()
            ->all();
        foreach ([(int) date('Y') + 1, (int) date('Y'), (int) date('Y') - 1] as $dy) {
            if (!in_array($dy, $availableYears, true)) $availableYears[] = $dy;
        }
        rsort($availableYears);

        $nextNo = $this->generateNextNo(date('Y-m-d'));

        $invoiceRequests = collect();
        if ($request->session()->get('role') === 'super_admin' && \Illuminate\Support\Facades\Schema::hasTable('invoice_requests')) {
            $invoiceRequests = \Illuminate\Support\Facades\DB::table('invoice_requests')
                ->where('status', 'pending')
                ->orderByDesc('id')
                ->get();
        }

        return view('invoice.index', compact(
            'invoices', 'banks', 'clients', 'clientLogos', 'prospects', 'search', 'status',
            'month', 'year', 'availableYears',
            'totalInvoices', 'unpaidTotal', 'paidTotal', 'dpCount', 'nextNo', 'invoiceRequests'
        ));
    }

    public function markRequestDone(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') abort(403);
        if (\Illuminate\Support\Facades\Schema::hasTable('invoice_requests')) {
            \Illuminate\Support\Facades\DB::table('invoice_requests')->where('id', $id)->update(['status' => 'done', 'updated_at' => now()]);
        }
        return back()->with('popup', 'Request invoice ditandai selesai.');
    }

    public function create(Request $request): View
    {
        return $this->editorView($request, null);
    }

    public function edit(Request $request, string $id): View
    {
        $invoice = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $invoice)) {
            abort(403, 'Anda tidak memiliki akses ke invoice ini.');
        }
        return $this->editorView($request, $invoice);
    }

    private function editorView(Request $request, ?Invoice $invoice): View
    {
        $allowedIds = Team::allowedClientIdsForSession($request);
        $clientsQ = Client::orderBy('company_name');
        if ($allowedIds !== null) {
            empty($allowedIds) ? $clientsQ->whereRaw('1 = 0') : $clientsQ->whereIn('client_id', $allowedIds);
        }
        $clients   = $clientsQ->get(['client_id', 'company_name', 'email']);
        $prospects = Team::isOwnProspectsOnly($request)
            ? Prospect::where('pic_team', (string) $request->session()->get('admin', ''))->orderBy('company_name')->get(['id', 'company_name'])
            : Prospect::orderBy('company_name')->get(['id', 'company_name']);
        $banks     = BankAccount::orderBy('id')->get();
        $nextNo    = $this->generateNextNo(date('Y-m-d'));
        $items     = $invoice ? (json_decode((string) ($invoice->items_json ?? '[]'), true) ?: []) : [];
        $isSuper   = $request->session()->get('role') === 'super_admin';

        // Auto-prefill invoice editor when opening from a Prospect's Invoice Request (?req_id=...)
        if ($invoice === null && $isSuper && $request->filled('req_id') && \Illuminate\Support\Facades\Schema::hasTable('invoice_requests')) {
            $rq = \Illuminate\Support\Facades\DB::table('invoice_requests')->where('id', (int) $request->query('req_id'))->first();
            if ($rq) {
                $statusMap = ['DP' => 'DP', 'Pelunasan' => 'Pelunasan', 'Full Payment' => 'Pending', 'Termin' => 'Pending'];
                $invoice = (object) [
                    'id'              => null,
                    'inv_no'          => $nextNo,
                    'inv_date'        => date('Y-m-d'),
                    'due_date'        => $rq->due_date ?: date('Y-m-d', strtotime('+7 days')),
                    'client_ref_type' => $rq->prospect_id ? 'prospect' : '',
                    'client_ref_id'   => $rq->prospect_id ? (string) $rq->prospect_id : '',
                    'client_name'     => (string) $rq->client_name,
                    'service_label'   => (string) $rq->service_name,
                    'status'          => $statusMap[$rq->payment_type] ?? 'Pending',
                    'notes'           => (string) ($rq->notes ?? ''),
                    'npwp'            => '',
                    'hvm_npwp'        => '',
                    'tax_pct'         => 0,
                    'pph_pct'         => 0,
                    'dp_amount'       => 0,
                    'discount'        => 0,
                    'items_json'      => null,
                ];
                $items = [[
                    'name'  => (string) $rq->service_name . ($rq->payment_type ? ' (' . $rq->payment_type . ')' : ''),
                    'desc'  => (string) ($rq->notes ?? ''),
                    'qty'   => 1,
                    'price' => (float) $rq->amount,
                ]];
            }
        }
        $restrictedTeams = $isSuper
            ? Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->orderBy('name')->get(['team_id', 'name', 'allowed_clients'])
            : collect();

        return view('invoice.editor', compact('invoice', 'clients', 'prospects', 'banks', 'nextNo', 'items', 'isSuper', 'restrictedTeams'));
    }

    public function store(Request $request): RedirectResponse
    {
        $invDate = $request->input('inv_date') ?: date('Y-m-d');
        $invNo   = trim((string) $request->input('inv_no', '')) ?: $this->generateNextNo($invDate);
        $id      = trim((string) $request->input('invoice_id', '')) ?: ('inv_' . substr(md5(uniqid('', true)), 0, 12));

        $parseDec = function ($val): float {
            $s = str_replace([',', '%', ' '], ['.', '', ''], trim((string) ($val ?? '0')));
            return is_numeric($s) ? (float) $s : 0.0;
        };
        $parsePrice = function ($val): float {
            if (is_int($val) || is_float($val)) return max(0.0, (float) $val);
            $s = trim((string) ($val ?? '0'));
            if (is_numeric($s)) return max(0.0, (float) $s);
            $digits = preg_replace('/\D+/', '', $s);
            return $digits !== '' ? (float) $digits : 0.0;
        };

        $itemsRaw = json_decode((string) $request->input('items_json', '[]'), true) ?: [];
        $subtotal = 0.0;
        foreach ($itemsRaw as &$it) {
            $q = max(1.0, $parseDec($it['qty'] ?? 1));
            $p = $parsePrice($it['price'] ?? 0);
            $it['qty'] = $q;
            $it['price'] = $p;
            $subtotal += $q * $p;
        }
        unset($it);

        $ppn       = max(0.0, min(100.0, $parseDec($request->input('ppn', 0))));
        $ppnBearer = $request->input('ppn_bearer') === 'hvm' ? 'hvm' : 'client';
        $pph       = max(0.0, min(100.0, $parseDec($request->input('pph', 0))));
        $pphBearer = $request->input('pph_bearer') === 'client' ? 'client' : 'hvm';

        $ppnVal = round($subtotal * ($ppn / 100));
        $pphVal = round($subtotal * ($pph / 100));
        $total  = $subtotal;
        if ($ppn > 0) {
            $total += ($ppnBearer === 'client') ? $ppnVal : -$ppnVal;
        }
        if ($pph > 0) {
            $total += ($pphBearer === 'client') ? $pphVal : -$pphVal;
        }
        $total = max(0, (int) round($total));

        $existingInv = Invoice::find($id);
        $prevStatus  = $existingInv?->status;

        $showManual  = $request->boolean('show_manual_bank');
        $showInstant = $request->boolean('show_instant_pay');
        if (!$showManual && !$showInstant) {
            $showInstant = true;
        }

        $savedInv = Invoice::updateOrCreate(
            ['id' => $id],
            [
                'inv_no'           => $invNo,
                'client_name'      => trim((string) $request->input('client_name', '')),
                'npwp'             => trim((string) $request->input('npwp', '')),
                'hvm_npwp'         => trim((string) $request->input('hvm_npwp', '')),
                'client_ref_type'  => (string) $request->input('client_ref_type', ''),
                'client_ref_id'    => (string) $request->input('client_ref_id', ''),
                'service_label'    => trim((string) $request->input('service_label', '')),
                'inv_date'         => $invDate,
                'due_date'         => $request->input('due_date') ?: null,
                'subtotal'         => $subtotal,
                'ppn'              => $ppn,
                'ppn_bearer'       => $ppnBearer,
                'pph'              => $pph,
                'pph_bearer'       => $pphBearer,
                'total'            => $total,
                'status'           => (string) $request->input('status', 'Pending'),
                'bank'             => trim((string) $request->input('bank', '')),
                'rekening'         => trim((string) $request->input('rekening', '')),
                'atas_nama'        => trim((string) $request->input('atas_nama', '')),
                'show_manual_bank' => $showManual,
                'show_instant_pay' => $showInstant,
                'pay_type'         => (string) $request->input('pay_type', 'Lunas'),
                'dp1_pct'          => (int) $request->input('dp1_pct', 100),
                'sig_name'         => trim((string) $request->input('sig_name', 'HIVIA')),
                'sig_role'         => trim((string) $request->input('sig_role', 'Public Relations')),
                'contact'          => trim((string) $request->input('contact', '')),
                'email'            => trim((string) $request->input('email', '')),
                'note'             => trim((string) $request->input('note', '')),
                'items_json'       => json_encode($itemsRaw),
            ]
        );

        $syncedMsg = '';
        if ($savedInv->status === 'Lunas') {
            if ($prevStatus !== 'Lunas') {
                $savedInv->update([
                    'payment_status' => 'paid',
                    'payment_method' => $savedInv->payment_method ?: 'manual_transfer',
                    'paid_at'        => $savedInv->paid_at ?: now(),
                ]);
            }
            $payDate = $existingInv ? date('Y-m-d') : $invDate;
            if ($this->syncInvoiceToIncomePublic($savedInv, $payDate, $savedInv->payment_method ?: 'manual_transfer')) {
                $syncedMsg = ' & otomatis masuk ke Payment Income!';
            }
            if ($prevStatus !== 'Lunas' && $this->notifyPaidSafe($savedInv->fresh())) {
                $syncedMsg .= ' Email pelunasan terkirim!';
            }
        } elseif ($savedInv->status !== 'Lunas' && $savedInv->show_instant_pay && empty($savedInv->payment_link_url)) {
            $mtRes = app(MidtransPaymentLinkService::class)->createPaymentLink($savedInv);
            if ($mtRes['ok']) {
                $syncedMsg = ' & Payment Link otomatis dibuat!';
            }
        }

        if ($request->session()->get('role') === 'super_admin' && $request->boolean('visible_teams_submitted')) {
            $grantIds = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('visible_to_teams', [])))));
            $linkedClient = null;
            if (!empty($savedInv->client_ref_id) && $savedInv->client_ref_type === 'client') {
                $linkedClient = Client::where('client_id', $savedInv->client_ref_id)->first();
            }
            if (!$linkedClient && !empty($savedInv->client_name)) {
                $linkedClient = Client::where('company_name', $savedInv->client_name)->first();
            }
            if ($linkedClient) {
                $restricted = Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->get();
                foreach ($restricted as $rt) {
                    $cur = is_array($rt->allowed_clients) ? array_map('strval', $rt->allowed_clients) : [];
                    if (in_array((string) $rt->team_id, $grantIds, true)) {
                        if (!in_array((string) $linkedClient->client_id, $cur, true)) $cur[] = (string) $linkedClient->client_id;
                    } else {
                        $cur = array_values(array_filter($cur, fn($cid) => $cid !== (string) $linkedClient->client_id));
                    }
                    $rt->update(['allowed_clients' => array_values(array_unique($cur))]);
                }
            }
            $linkedProspect = (!empty($savedInv->client_ref_id) && $savedInv->client_ref_type === 'prospect')
                ? Prospect::find($savedInv->client_ref_id)
                : (!empty($savedInv->client_name) ? Prospect::where('company_name', $savedInv->client_name)->first() : null);
            if ($linkedProspect) {
                $linkedProspect->update(['visible_to_teams' => $grantIds, 'is_private' => true]);
            }
        }

        return redirect()->route('invoice.index')->with('popup', "Invoice $invNo berhasil disimpan!" . $syncedMsg);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $inv)) abort(403);
        $prevStatus = $inv->status;
        $newStatus  = (string) $request->input('status', 'Pending');
        $inv->update(['status' => $newStatus]);
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Invoice',
            'mengedit status',
            "{$inv->inv_no} ({$inv->client_name}): {$prevStatus} → {$newStatus}",
            (string) $inv->id
        );

        $syncedMsg = '';
        if ($newStatus === 'Lunas') {
            if ($prevStatus !== 'Lunas') {
                $inv->update([
                    'payment_status' => 'paid',
                    'payment_method' => $inv->payment_method ?: 'manual_transfer',
                    'paid_at'        => $inv->paid_at ?: now(),
                ]);
            }
            if ($this->syncInvoiceToIncomePublic($inv, date('Y-m-d'), $inv->payment_method ?: 'manual_transfer')) {
                $syncedMsg = ' & otomatis masuk ke Payment Income!';
            }
            if ($prevStatus !== 'Lunas' && $this->notifyPaidSafe($inv->fresh())) {
                $syncedMsg .= ' Email pelunasan terkirim!';
            }
        }

        return redirect()->route('invoice.index')->with('popup', "Status invoice {$inv->inv_no} diperbarui!" . $syncedMsg);
    }

    public function regenerateLink(Request $request, string $id, MidtransPaymentLinkService $midtrans): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $inv)) abort(403);
        if ($inv->status === 'Lunas' || $inv->payment_status === 'paid') {
            return redirect()->route('invoice.index')->with('popup', 'Invoice sudah lunas.');
        }
        $res = $midtrans->createPaymentLink($inv, true);
        return back()->with('popup', $res['ok']
            ? "Payment Link baru untuk {$inv->inv_no} berhasil dibuat!"
            : ($res['message'] ?? 'Gagal membuat Payment Link.'));
    }

    public function markPaidManual(Request $request, string $id): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $inv)) abort(403);
        $inv->update([
            'status'         => 'Lunas',
            'payment_status' => 'paid',
            'payment_method' => 'manual_transfer',
            'paid_at'        => now(),
        ]);
        $synced = $this->syncInvoiceToIncomePublic($inv, date('Y-m-d'), 'manual_transfer');
        $emailed = $this->notifyPaidSafe($inv->fresh());
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Invoice',
            'menandai lunas',
            "{$inv->inv_no} ({$inv->client_name})",
            (string) $inv->id
        );
        return redirect()->route('invoice.index')->with(
            'popup',
            "Invoice {$inv->inv_no} ditandai Lunas Manual"
            . ($synced ? ' & masuk ke Payment Income' : '')
            . ($emailed ? ' & email pelunasan terkirim' : '')
            . '!'
        );
    }

    private function notifyPaidSafe(?Invoice $inv): bool
    {
        if (!$inv) return false;
        try {
            return app(InvoiceMailService::class)->sendPaidNotification($inv);
        } catch (\Throwable $e) {
            Log::warning('Manual paid email notification failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $inv)) abort(403);
        $invLabel = "{$inv->inv_no} ({$inv->client_name})";
        $invIdStr = (string) $inv->id;
        $inv->delete();
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Invoice',
            'menghapus',
            $invLabel,
            $invIdStr
        );
        return redirect()->route('invoice.index')->with('popup', 'Invoice dihapus.');
    }

    public function pdf(Request $request, string $id): View
    {
        $invoice = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $invoice)) abort(403);
        if ($invoice->status !== 'Lunas' && ($invoice->payment_status ?? 'unpaid') !== 'paid' && empty($invoice->payment_link_url)) {
            try {
                $mt = app(MidtransPaymentLinkService::class);
                if ($mt->isConfigured()) {
                    $mt->createPaymentLink($invoice);
                    $invoice->refresh();
                }
            } catch (\Throwable $e) {
            }
        }
        $items   = json_decode((string) ($invoice->items_json ?? '[]'), true) ?: [];
        return view('invoice.pdf', compact('invoice', 'items'));
    }

    public function duplicate(Request $request, string $id): RedirectResponse
    {
        $src  = Invoice::findOrFail($id);
        if (!Team::canAccessInvoice($request, $src)) abort(403);
        $mode = (string) $request->input('mode', 'copy');

        $newId  = 'inv_' . substr(md5(uniqid('', true)), 0, 12);
        $newNo  = $this->generateNextNo(date('Y-m-d'));
        $clone  = $src->replicate();
        $clone->id       = $newId;
        $clone->inv_no   = $newNo;
        $clone->inv_date = date('Y-m-d');
        $clone->due_date = date('Y-m-d', strtotime('+14 days'));

        if ($mode === 'pelunasan') {
            $clone->parent_id = $src->id;
            $clone->pay_type  = 'Pelunasan';
            $clone->status    = 'Pelunasan';
        } else {
            $clone->parent_id = null;
            $clone->status    = 'Pending';
        }
        $clone->save();

        return redirect()->route('invoice.index')->with('popup', "Invoice $newNo berhasil dibuat!");
    }

    public function export(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $allowedIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = Team::allowedClientCompaniesForSession($request);
        $q = Invoice::orderByDesc('inv_date');
        if ($allowedIds !== null) {
            if (empty($allowedIds) && empty($allowedCompanies)) {
                $q->whereRaw('1 = 0');
            } else {
                $q->where(function ($sub) use ($allowedIds, $allowedCompanies) {
                    if (!empty($allowedIds)) $sub->whereIn('client_ref_id', $allowedIds);
                    if (!empty($allowedCompanies)) $sub->orWhereIn('client_name', $allowedCompanies);
                });
            }
        }
        $rows = $q->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Invoice', 'Klien', 'Layanan', 'Tanggal', 'Jatuh Tempo', 'Subtotal', 'PPN %', 'PPh %', 'Total', 'Jenis Bayar', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->inv_no, $r->client_name, $r->service_label, $r->inv_date,
                    $r->due_date, $r->subtotal, $r->ppn, $r->pph, $r->total, $r->pay_type, $r->status,
                ]);
            }
            fclose($out);
        }, 'invoices_' . date('Ymd') . '.csv');
    }

    public function storeBank(Request $request): RedirectResponse
    {
        BankAccount::create([
            'bank_name'      => trim((string) $request->input('bank_name')),
            'account_number' => trim((string) $request->input('account_number')),
            'account_name'   => trim((string) $request->input('account_name')),
            'npwp'           => trim((string) $request->input('npwp', '')),
        ]);
        return redirect()->route('invoice.index')->with('popup', 'Rekening bank ditambahkan!');
    }

    public function destroyBank(int $id): RedirectResponse
    {
        BankAccount::where('id', $id)->delete();
        return redirect()->route('invoice.index')->with('popup', 'Rekening bank dihapus.');
    }

    private function generateNextNo(string $date): string
    {
        $ts     = strtotime($date) ?: time();
        $prefix = 'HVM/' . date('Y', $ts) . '/' . date('m', $ts) . '/';
        $nos    = Invoice::where('inv_no', 'like', $prefix . '%')->pluck('inv_no');
        $maxSeq = 0;
        foreach ($nos as $no) {
            $parts = explode('/', (string) $no);
            $n = (int) end($parts);
            if ($n > $maxSeq) $maxSeq = $n;
        }
        return $prefix . str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    }

    public function syncInvoiceToIncomePublic(Invoice $inv, string $payDate, string $method = 'manual_transfer'): bool
    {
        return $this->syncInvoiceToIncome($inv, $payDate, $method);
    }

    private function syncInvoiceToIncome(Invoice $inv, string $payDate, string $method = 'manual_transfer'): bool
    {
        $invNo = trim((string) $inv->inv_no);
        if ($invNo === '') {
            return false;
        }
        $displayNo = str_starts_with($invNo, 'HVM') ? $invNo : ('HVM-' . $invNo);
        if (Payment::whereIn('invoice_no', [$invNo, $displayNo])->exists()) {
            return false;
        }

        $ts = strtotime($payDate) ?: time();
        $romans = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
        $rom = $romans[(int) date('n', $ts)] ?? 'I';
        $year = (int) date('Y', $ts);
        $prefix = "HVM/$rom/$year/";
        $last = Payment::withTrashed()->where('payment_id', 'like', $prefix . '%')->orderByDesc('payment_id')->value('payment_id');
        $seq = $last ? str_pad(((int) substr($last, -3)) + 1, 3, '0', STR_PAD_LEFT) : '001';
        $payId = $prefix . $seq;

        $clientId = ($inv->client_ref_type === 'client' && !empty($inv->client_ref_id))
            ? (string) $inv->client_ref_id
            : null;
        $clientEmail = '';
        if ($clientId !== null) {
            $clientEmail = (string) (Client::where('client_id', $clientId)->value('email') ?? '');
        }
        if ($clientEmail === '' && !empty($inv->client_name)) {
            $cl = Client::where('company_name', $inv->client_name)->first(['client_id', 'email']);
            if ($cl) {
                $clientId = $clientId ?: (string) $cl->client_id;
                $clientEmail = (string) ($cl->email ?? '');
            }
        }
        if ($clientEmail === '') {
            $clientEmail = trim((string) ($inv->email ?? ''));
        }

        $amount = (float) $inv->total;
        Payment::create([
            'payment_id'   => $payId,
            'client_id'    => $clientId,
            'email'        => $clientEmail,
            'company_name' => (string) $inv->client_name,
            'amount'       => $amount,
            'payment_date' => date('Y-m-d', $ts),
            'service_type' => trim((string) ($inv->service_label ?: 'General')),
            'payment_type' => $inv->pay_type === 'Pelunasan' ? 'Recurring' : 'New Client',
            'proof'        => null,
            'notes'        => 'Auto-sync dari Invoice ' . $invNo . ' (' . $method . ')',
            'invoice_no'   => $invNo,
        ]);

        try {
            DB::table('notifications')->insert([
                'type'    => 'payment',
                'title'   => 'Pemasukan Otomatis (Invoice Lunas)',
                'message' => 'Invoice ' . $invNo . ' lunas: Rp ' . number_format($amount) . ' dari ' . $inv->client_name,
            ]);
        } catch (\Throwable $e) {
        }

        return true;
    }

    public function sendWaReminder(Request $request, string $id, WhatsAppCloudService $wa): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        $res = $wa->sendInvoiceReminder($inv, 'manual-' . date('Y-m-d'));
        return redirect()->route('invoice.index')->with('popup', $res['message']);
    }
}
