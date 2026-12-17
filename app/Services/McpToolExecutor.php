<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\McpAuditLog;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\Spending;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class McpToolExecutor
{
    public function getConfig(): array
    {
        $rows = DB::table('ai_settings')
            ->whereIn('setting_key', [
                'mcp_enabled',
                'mcp_endpoint_slug',
                'mcp_bearer_token',
                'mcp_safe_amount_limit',
            ])
            ->pluck('setting_value', 'setting_key')
            ->toArray();

        $token = trim((string) ($rows['mcp_bearer_token'] ?? ''));
        if ($token !== '') {
            try {
                $token = Crypt::decryptString($token);
            } catch (\Throwable $e) {
            }
        }

        return [
            'enabled'           => ($rows['mcp_enabled'] ?? '0') === '1',
            'slug'              => trim((string) ($rows['mcp_endpoint_slug'] ?? '')),
            'token'             => $token,
            'safe_amount_limit' => max(0, (int) ($rows['mcp_safe_amount_limit'] ?? 5000000)),
        ];
    }

    public function ensureCredentials(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['slug'] === '') {
            $slug = 'hvm_' . bin2hex(random_bytes(22));
            DB::table('ai_settings')->updateOrInsert(
                ['setting_key' => 'mcp_endpoint_slug'],
                ['setting_value' => $slug]
            );
            $cfg['slug'] = $slug;
        }
        if ($cfg['token'] === '') {
            $token = 'hvmtok_' . bin2hex(random_bytes(28));
            DB::table('ai_settings')->updateOrInsert(
                ['setting_key' => 'mcp_bearer_token'],
                ['setting_value' => Crypt::encryptString($token)]
            );
            $cfg['token'] = $token;
        }
        return $cfg;
    }

    public function regenerateCredentials(): array
    {
        $slug  = 'hvm_' . bin2hex(random_bytes(22));
        $token = 'hvmtok_' . bin2hex(random_bytes(28));

        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'mcp_endpoint_slug'],
            ['setting_value' => $slug]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'mcp_bearer_token'],
            ['setting_value' => Crypt::encryptString($token)]
        );

        return ['slug' => $slug, 'token' => $token];
    }

    public function toolsSchema(): array
    {
        return [
            [
                'name'        => 'get_dashboard_summary',
                'description' => 'Ambil ringkasan lengkap data HVM Digital: jumlah client, prospek, income/expense bulan ini, dan invoice belum lunas.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name'        => 'list_clients',
                'description' => 'Lihat daftar seluruh client HVM Digital beserta PIC, WhatsApp, email, domain, status, dan layanan.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Filter nama client / kota / sektor (opsional)'],
                        'status' => ['type' => 'string', 'description' => 'Filter status: Active / Suspended (opsional)'],
                        'limit'  => ['type' => 'integer', 'description' => 'Maksimal hasil (default 50)'],
                    ],
                ],
            ],
            [
                'name'        => 'get_client_detail',
                'description' => 'Ambil detail lengkap 1 client (profil, PIC, WA, email, layanan/tracker, invoice, dan riwayat pembayaran).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string', 'description' => 'ID client atau nama perusahaan'],
                    ],
                ],
            ],
            [
                'name'        => 'list_prospects',
                'description' => 'Lihat daftar prospek/lead CRM beserta PIC, WhatsApp, status, dan catatan.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'search' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'description' => 'Prospecting / Follow Up / Negotiation / Deal / Lost'],
                        'limit'  => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'list_invoices',
                'description' => 'Lihat daftar invoice beserta nomor, client, nominal, status, jatuh tempo, dan link pembayaran.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'search' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'description' => 'Pending / DP / Pelunasan / Lunas / Overdue'],
                        'limit'  => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'list_transactions',
                'description' => 'Lihat daftar transaksi pemasukan (income) & pengeluaran (expense) beserta ID, nominal, tanggal, dan status.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'type'            => ['type' => 'string', 'enum' => ['all', 'income', 'expense']],
                        'approval_status' => ['type' => 'string', 'description' => 'approved / draft_pending_review'],
                        'search'          => ['type' => 'string'],
                        'limit'           => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'create_transaction',
                'description' => 'Catat pemasukan (income) atau pengeluaran operasional (expense). Otomatis cek fuzzy match nama perusahaan & batas nominal aman.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['type', 'party_name', 'amount'],
                    'properties' => [
                        'type'         => ['type' => 'string', 'enum' => ['income', 'expense']],
                        'party_name'   => ['type' => 'string', 'description' => 'Nama PT/Client (income) atau Vendor/Keperluan (expense)'],
                        'amount'       => ['type' => 'number', 'description' => 'Nominal dalam Rupiah (angka saja)'],
                        'description'  => ['type' => 'string', 'description' => 'Keterangan transaksi / layanan'],
                        'date'         => ['type' => 'string', 'description' => 'YYYY-MM-DD (default hari ini)'],
                        'payment_type' => ['type' => 'string', 'description' => 'DP / Pelunasan / Lunas / Operasional'],
                        'invoice_no'   => ['type' => 'string', 'description' => 'Nomor invoice opsional'],
                        'client_id'    => ['type' => 'string', 'description' => 'ID client eksak jika sudah dikonfirmasi dari fuzzy match'],
                    ],
                ],
            ],
            [
                'name'        => 'update_transaction',
                'description' => 'Revisi nominal, tanggal, atau keterangan transaksi income/expense berdasarkan ID (misal salah dengar voice note).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['id'],
                    'properties' => [
                        'id'          => ['type' => 'string', 'description' => 'payment_id (income) atau numeric id (expense)'],
                        'type'        => ['type' => 'string', 'enum' => ['income', 'expense']],
                        'amount'      => ['type' => 'number'],
                        'description' => ['type' => 'string'],
                        'date'        => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'archive_transaction',
                'description' => 'Soft delete (arsip/void) transaksi income atau expense tanpa menghapus permanen.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['id'],
                    'properties' => [
                        'id'     => ['type' => 'string'],
                        'type'   => ['type' => 'string', 'enum' => ['income', 'expense']],
                        'reason' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'create_prospect',
                'description' => 'Input prospek/lead baru ke CRM dari voice note.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name'],
                    'properties' => [
                        'company_name' => ['type' => 'string'],
                        'wa'           => ['type' => 'string'],
                        'city'         => ['type' => 'string'],
                        'pic'          => ['type' => 'string'],
                        'domain'       => ['type' => 'string'],
                        'source'       => ['type' => 'string'],
                        'notes'        => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'update_prospect_status',
                'description' => 'Ubah status prospek (Prospecting, Follow Up, Negotiation, Deal, Lost) dan tambahkan catatan.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'status'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'status'             => ['type' => 'string', 'enum' => ['Prospecting', 'Follow Up', 'Negotiation', 'Deal', 'Lost']],
                        'note'               => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'log_prospect_note',
                'description' => 'Catat hasil obrolan singkat setelah telepon/meeting ke prospek.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'note'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'note'               => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'update_milestone',
                'description' => 'Update progres milestone pengerjaan layanan client di Service Tracker.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'milestone'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'milestone'          => ['type' => 'string'],
                        'status'             => ['type' => 'string', 'description' => 'Done / In Progress / Pending'],
                        'note'               => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'add_service_note',
                'description' => 'Tambahkan catatan revisi atau permintaan client ke timeline proyek.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'note'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'note'               => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'create_invoice_draft',
                'description' => 'Buat draf invoice baru (status Pending) untuk client.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'service_label', 'amount'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'service_label'      => ['type' => 'string'],
                        'amount'             => ['type' => 'number'],
                        'description'        => ['type' => 'string'],
                        'due_days'           => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'trigger_pdf_report',
                'description' => 'Ambil/siapkan link laporan PDF bulanan client berdasarkan Service Tracker aktif.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                    ],
                ],
            ],
        ];
    }

    public function execute(string $toolName, array $args, string $clientIp = ''): array
    {
        $cfg = $this->getConfig();
        $safeLimit = $cfg['safe_amount_limit'];

        return match ($toolName) {
            'get_dashboard_summary'  => $this->getDashboardSummary(),
            'list_clients'           => $this->listClients($args),
            'get_client_detail'      => $this->getClientDetail($args),
            'list_prospects'         => $this->listProspects($args),
            'list_invoices'          => $this->listInvoices($args),
            'list_transactions'      => $this->listTransactions($args),
            'create_transaction'     => $this->createTransaction($args, $safeLimit, $clientIp),
            'update_transaction'     => $this->updateTransaction($args, $safeLimit, $clientIp),
            'archive_transaction'    => $this->archiveTransaction($args, $clientIp),
            'create_prospect'        => $this->createProspect($args, $clientIp),
            'update_prospect_status' => $this->updateProspectStatus($args, $clientIp),
            'log_prospect_note'      => $this->logProspectNote($args, $clientIp),
            'update_milestone'       => $this->updateMilestone($args, $clientIp),
            'add_service_note'       => $this->addServiceNote($args, $clientIp),
            'create_invoice_draft'   => $this->createInvoiceDraft($args, $clientIp),
            'trigger_pdf_report'     => $this->triggerPdfReport($args, $clientIp),
            default                  => ['ok' => false, 'status' => 'error', 'receipt' => "Tool '{$toolName}' tidak dikenali."],
        };
    }

    private function getDashboardSummary(): array
    {
        $totalClients  = Client::count();
        $activeClients = Client::where('status', 'Active')->count();
        $totalProsp    = Prospect::count();
        $prospByStatus = Prospect::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status')->toArray();

        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');
        $monthInc = (float) Payment::where('approval_status', 'approved')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount');
        $monthExp = (float) Spending::where('approval_status', 'approved')
            ->whereBetween('spending_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $pendingInv = Invoice::where('status', '!=', 'Lunas')->count();
        $pendingInvTotal = (float) Invoice::where('status', '!=', 'Lunas')->sum('total');
        $pendingReview = Payment::where('approval_status', 'draft_pending_review')->count()
            + Spending::where('approval_status', 'draft_pending_review')->count();

        $summary = [
            'clients'              => ['total' => $totalClients, 'active' => $activeClients],
            'prospects'            => ['total' => $totalProsp, 'by_status' => $prospByStatus],
            'finance_this_month'   => ['income' => $monthInc, 'expense' => $monthExp, 'net' => $monthInc - $monthExp],
            'unpaid_invoices'      => ['count' => $pendingInv, 'total' => $pendingInvTotal],
            'mcp_pending_review'   => $pendingReview,
        ];

        $receipt = "Ringkasan HVM Digital: {$totalClients} client ({$activeClients} Active), {$totalProsp} prospek, "
            . 'Income bulan ini Rp ' . number_format($monthInc, 0, ',', '.')
            . ', Expense bulan ini Rp ' . number_format($monthExp, 0, ',', '.')
            . ", {$pendingInv} invoice belum lunas (Rp " . number_format($pendingInvTotal, 0, ',', '.') . ').';

        return ['ok' => true, 'status' => 'ok', 'summary' => $summary, 'receipt' => $receipt];
    }

    private function listClients(array $args): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));
        $limit  = max(1, min(100, (int) ($args['limit'] ?? 50)));

        $q = Client::query()->orderBy('client_id');
        if ($status !== '') {
            $q->where('status', $status);
        }
        if ($search !== '') {
            $q->where(function ($w) use ($search) {
                $w->where('company_name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('sector', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        $rows = $q->limit($limit)->get()->map(function ($c) {
            $svcs = json_decode((string) ($c->services_data ?? '[]'), true) ?: [];
            return [
                'client_id'      => $c->client_id,
                'company_name'   => $c->company_name,
                'status'         => $c->status,
                'sector'         => $c->sector,
                'city'           => $c->city,
                'pic_name'       => $c->pic_name,
                'whatsapp'       => $c->whatsapp ?: $c->phone,
                'email'          => $c->email,
                'website'        => $c->link_website,
                'service_type'   => $c->service_type,
                'services_count' => count($svcs),
                'contract_end'   => $c->contract_end,
            ];
        })->toArray();

        $total = Client::count();
        $lines = array_map(fn($r) => "- #{$r['client_id']} {$r['company_name']} ({$r['status']}) | PIC: {$r['pic_name']} | WA: {$r['whatsapp']} | Email: {$r['email']}", $rows);
        $receipt = "Menampilkan " . count($rows) . " dari total {$total} client:\n" . implode("\n", $lines);

        return ['ok' => true, 'total_clients' => $total, 'clients' => $rows, 'receipt' => $receipt];
    }

    private function getClientDetail(array $args): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']))
                : "Client '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $invoices = Invoice::where('client_ref_id', $cl->client_id)
            ->orWhere('client_name', $cl->company_name)
            ->orderByDesc('inv_date')
            ->limit(10)
            ->get(['id', 'inv_no', 'service_label', 'total', 'status', 'inv_date', 'due_date', 'payment_link_url'])
            ->toArray();
        $payments = Payment::where('client_id', $cl->client_id)
            ->orderByDesc('payment_date')
            ->limit(10)
            ->get(['payment_id', 'amount', 'payment_date', 'service_type', 'payment_type', 'approval_status'])
            ->toArray();

        $receipt = "Detail Client #{$cl->client_id} {$cl->company_name} ({$cl->status}) | PIC: {$cl->pic_name} | WA: " . ($cl->whatsapp ?: $cl->phone) . " | Email: {$cl->email} | Layanan: " . count($services) . ' | Invoice: ' . count($invoices);

        return [
            'ok'       => true,
            'client'   => $cl->toArray(),
            'services' => $services,
            'invoices' => $invoices,
            'payments' => $payments,
            'receipt'  => $receipt,
        ];
    }

    private function listProspects(array $args): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));
        $limit  = max(1, min(100, (int) ($args['limit'] ?? 50)));

        $q = Prospect::query()->orderByDesc('id');
        if ($status !== '') $q->where('status', $status);
        if ($search !== '') {
            $q->where(function ($w) use ($search) {
                $w->where('company_name', 'like', "%{$search}%")
                  ->orWhere('pic', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%");
            });
        }

        $rows = $q->limit($limit)->get(['id', 'company_name', 'pic', 'wa', 'domain', 'status', 'catatan'])->toArray();
        $total = Prospect::count();
        $lines = array_map(fn($r) => "- #{$r['id']} {$r['company_name']} [{$r['status']}] | PIC: {$r['pic']} | WA: {$r['wa']}", $rows);
        $receipt = "Menampilkan " . count($rows) . " dari total {$total} prospek:\n" . implode("\n", $lines);

        return ['ok' => true, 'total_prospects' => $total, 'prospects' => $rows, 'receipt' => $receipt];
    }

    private function listInvoices(array $args): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));
        $limit  = max(1, min(100, (int) ($args['limit'] ?? 30)));

        $q = Invoice::query()->orderByDesc('inv_date');
        if ($status !== '') $q->where('status', $status);
        if ($search !== '') {
            $q->where(function ($w) use ($search) {
                $w->where('client_name', 'like', "%{$search}%")
                  ->orWhere('inv_no', 'like', "%{$search}%")
                  ->orWhere('service_label', 'like', "%{$search}%");
            });
        }

        $rows = $q->limit($limit)->get(['id', 'inv_no', 'client_name', 'service_label', 'total', 'status', 'inv_date', 'due_date', 'payment_link_url'])->toArray();
        $lines = array_map(fn($r) => "- {$r['inv_no']} | {$r['client_name']} | Rp " . number_format((float) $r['total'], 0, ',', '.') . " | {$r['status']}", $rows);
        $receipt = "Ditemukan " . count($rows) . " invoice:\n" . implode("\n", $lines);

        return ['ok' => true, 'invoices' => $rows, 'receipt' => $receipt];
    }

    private function listTransactions(array $args): array
    {
        $type   = strtolower((string) ($args['type'] ?? 'all'));
        $appSt  = trim((string) ($args['approval_status'] ?? ''));
        $search = trim((string) ($args['search'] ?? ''));
        $limit  = max(1, min(100, (int) ($args['limit'] ?? 30)));

        $items = [];
        if ($type === 'all' || $type === 'income') {
            $pq = Payment::query()->orderByDesc('payment_date');
            if ($appSt !== '') $pq->where('approval_status', $appSt);
            if ($search !== '') $pq->where('company_name', 'like', "%{$search}%");
            foreach ($pq->limit($limit)->get() as $p) {
                $items[] = [
                    'id'              => $p->payment_id,
                    'type'            => 'income',
                    'party_name'      => $p->company_name,
                    'amount'          => (float) $p->amount,
                    'date'            => $p->payment_date,
                    'description'     => $p->service_type ?: $p->notes,
                    'approval_status' => $p->approval_status,
                ];
            }
        }
        if ($type === 'all' || $type === 'expense') {
            $sq = Spending::query()->orderByDesc('spending_date');
            if ($appSt !== '') $sq->where('approval_status', $appSt);
            if ($search !== '') $sq->where(fn($w) => $w->where('vendor', 'like', "%{$search}%")->orWhere('detail', 'like', "%{$search}%"));
            foreach ($sq->limit($limit)->get() as $s) {
                $items[] = [
                    'id'              => 'EXP-' . $s->id,
                    'type'            => 'expense',
                    'party_name'      => $s->vendor ?: $s->detail,
                    'amount'          => (float) $s->amount,
                    'date'            => $s->spending_date,
                    'description'     => $s->detail,
                    'approval_status' => $s->approval_status,
                ];
            }
        }

        usort($items, fn($a, $b) => strcmp((string) $b['date'], (string) $a['date']));
        $items = array_slice($items, 0, $limit);
        $lines = array_map(fn($r) => "- [{$r['type']}] {$r['id']} | {$r['party_name']} | Rp " . number_format($r['amount'], 0, ',', '.') . " | {$r['date']} ({$r['approval_status']})", $items);
        $receipt = "Menampilkan " . count($items) . " transaksi:\n" . implode("\n", $lines);

        return ['ok' => true, 'transactions' => $items, 'receipt' => $receipt];
    }

    private function createTransaction(array $args, int $safeLimit, string $ip): array
    {
        $type   = strtolower((string) ($args['type'] ?? 'income')) === 'expense' ? 'expense' : 'income';
        $party  = trim((string) ($args['party_name'] ?? ''));
        $amount = max(0, (float) ($args['amount'] ?? 0));
        $desc   = trim((string) ($args['description'] ?? ''));
        $date   = trim((string) ($args['date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
        $payTyp = trim((string) ($args['payment_type'] ?? ($type === 'income' ? 'Lunas' : 'Operasional')));
        $invNo  = trim((string) ($args['invoice_no'] ?? ''));

        if ($party === '' || $amount <= 0) {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Nama pihak dan nominal (> 0) wajib diisi.'];
        }

        $isPendingReview = $safeLimit > 0 && $amount > $safeLimit;
        $approvalStatus  = $isPendingReview ? 'draft_pending_review' : 'approved';
        $statusLabel     = $isPendingReview ? 'Draft Pending Review (> batas aman)' : 'Approved';

        if ($type === 'income') {
            $clientId = trim((string) ($args['client_id'] ?? ''));
            $resolvedName = $party;
            $resolvedEmail = '';

            if ($clientId !== '') {
                $cl = Client::where('client_id', $clientId)->first();
                if ($cl) {
                    $resolvedName  = $cl->company_name;
                    $resolvedEmail = (string) ($cl->email ?? '');
                }
            } else {
                $match = $this->fuzzyFindClient($party);
                if ($match['status'] === 'ambiguous') {
                    $list = implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']));
                    $receipt = "Ditemukan beberapa client mirip '{$party}': {$list}. Mohon konfirmasi nama/ID client yang dimaksud.";
                    $this->audit('create_transaction', 'create', 'payments', null, 'needs_clarification', null, $args, $receipt, $ip);
                    return ['ok' => false, 'status' => 'needs_clarification', 'candidates' => $match['candidates'], 'receipt' => $receipt];
                }
                if ($match['status'] === 'matched') {
                    $clientId      = $match['client']->client_id;
                    $resolvedName  = $match['client']->company_name;
                    $resolvedEmail = (string) ($match['client']->email ?? '');
                }
            }

            $payId = 'HVM/' . date('m/Y') . '/' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
            $payment = Payment::create([
                'payment_id'      => $payId,
                'client_id'       => $clientId ?: 'MCP-' . strtoupper(substr(md5($resolvedName), 0, 6)),
                'email'           => $resolvedEmail,
                'company_name'    => $resolvedName,
                'amount'          => $amount,
                'payment_date'    => $date,
                'service_type'    => $desc ?: 'Layanan Digital',
                'payment_type'    => $payTyp,
                'proof'           => '',
                'notes'           => trim('[Voice MCP] ' . $desc),
                'invoice_no'      => $invNo,
                'approval_status' => $approvalStatus,
            ]);

            $receipt = "Tercatat: ID {$payId} | {$resolvedName} | Rp " . number_format($amount, 0, ',', '.') . " | Status: {$statusLabel}.";
            $this->audit('create_transaction', 'create', 'payments', $payId, $isPendingReview ? 'pending_review' : 'success', null, $payment->toArray(), $receipt, $ip);

            return ['ok' => true, 'status' => $approvalStatus, 'id' => $payId, 'receipt' => $receipt];
        }

        $spending = Spending::create([
            'type'            => $payTyp ?: 'Operasional',
            'detail'          => $desc ?: $party,
            'vendor'          => $party,
            'amount'          => $amount,
            'spending_date'   => $date,
            'proof'           => '',
            'notes'           => trim('[Voice MCP] ' . $desc),
            'approval_status' => $approvalStatus,
        ]);

        $expId = 'EXP-' . $spending->id;
        $receipt = "Tercatat: ID {$expId} | {$party} | Rp " . number_format($amount, 0, ',', '.') . " | Status: {$statusLabel}.";
        $this->audit('create_transaction', 'create', 'spendings', (string) $spending->id, $isPendingReview ? 'pending_review' : 'success', null, $spending->toArray(), $receipt, $ip);

        return ['ok' => true, 'status' => $approvalStatus, 'id' => $expId, 'receipt' => $receipt];
    }

    private function updateTransaction(array $args, int $safeLimit, string $ip): array
    {
        $rawId = trim((string) ($args['id'] ?? ''));
        $typeHint = strtolower((string) ($args['type'] ?? ''));

        $payment = null;
        $spending = null;
        if ($typeHint !== 'expense') {
            $payment = Payment::where('payment_id', $rawId)->first();
        }
        if (!$payment && ($typeHint !== 'income')) {
            $numId = (int) preg_replace('/\D+/', '', $rawId);
            if ($numId > 0) {
                $spending = Spending::find($numId);
            }
        }

        $model = $payment ?: $spending;
        if (!$model) {
            return ['ok' => false, 'status' => 'error', 'receipt' => "Transaksi '{$rawId}' tidak ditemukan."];
        }

        $old = $model->toArray();
        $updates = [];
        if (isset($args['amount']) && (float) $args['amount'] > 0) {
            $amt = (float) $args['amount'];
            $updates['amount'] = $amt;
            $updates['approval_status'] = ($safeLimit > 0 && $amt > $safeLimit) ? 'draft_pending_review' : 'approved';
        }
        if (!empty($args['description'])) {
            $updates['notes'] = trim((string) $args['description']);
            if ($spending) {
                $updates['detail'] = trim((string) $args['description']);
            }
        }
        if (!empty($args['date'])) {
            $updates[$payment ? 'payment_date' : 'spending_date'] = trim((string) $args['date']);
        }

        $model->update($updates);
        $new = $model->fresh()->toArray();
        $dispId = $payment ? $payment->payment_id : ('EXP-' . $spending->id);
        $name   = $payment ? $payment->company_name : $spending->vendor;
        $amtStr = 'Rp ' . number_format((float) $model->amount, 0, ',', '.');
        $receipt = "Diperbarui: ID {$dispId} | {$name} | {$amtStr} | Status: {$model->approval_status}.";

        $this->audit('update_transaction', 'update', $payment ? 'payments' : 'spendings', (string) $dispId, 'success', $old, $new, $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $dispId, 'receipt' => $receipt];
    }

    private function archiveTransaction(array $args, string $ip): array
    {
        $rawId = trim((string) ($args['id'] ?? ''));
        $reason = trim((string) ($args['reason'] ?? 'Diarsipkan via Voice MCP'));
        $payment = Payment::where('payment_id', $rawId)->first();
        $spending = !$payment ? Spending::find((int) preg_replace('/\D+/', '', $rawId)) : null;

        $model = $payment ?: $spending;
        if (!$model) {
            return ['ok' => false, 'status' => 'error', 'receipt' => "Transaksi '{$rawId}' tidak ditemukan."];
        }

        $old = $model->toArray();
        $model->update([
            'approval_status' => 'void',
            'notes'           => trim(($model->notes ?? '') . " [VOID: {$reason}]"),
        ]);
        $model->delete(); // SoftDeletes ONLY — never forceDelete()

        $dispId = $payment ? $payment->payment_id : ('EXP-' . $spending->id);
        $name   = $payment ? $payment->company_name : $spending->vendor;
        $receipt = "Diarsipkan (Void): ID {$dispId} | {$name} | Status: void (soft deleted).";
        $this->audit('archive_transaction', 'archive', $payment ? 'payments' : 'spendings', (string) $dispId, 'success', $old, ['approval_status' => 'void', 'deleted_at' => now()->toIso8601String()], $receipt, $ip);

        return ['ok' => true, 'status' => 'void', 'id' => $dispId, 'receipt' => $receipt];
    }

    private function createProspect(array $args, string $ip): array
    {
        $company = trim((string) ($args['company_name'] ?? ''));
        if ($company === '') {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Nama perusahaan prospek wajib diisi.'];
        }

        $dup = $this->fuzzyFindProspect($company);
        if ($dup['status'] === 'matched') {
            return [
                'ok'      => false,
                'status'  => 'needs_clarification',
                'receipt' => "Prospek '{$dup['prospect']->company_name}' (ID #{$dup['prospect']->id}) sudah ada di CRM. Gunakan update_prospect_status atau log_prospect_note.",
            ];
        }

        $pr = Prospect::create([
            'company_name' => $company,
            'wa'           => trim((string) ($args['wa'] ?? '')),
            'alamat'       => trim((string) ($args['city'] ?? '')),
            'pic'          => trim((string) ($args['pic'] ?? '')),
            'domain'       => trim((string) ($args['domain'] ?? '')),
            'catatan'      => trim('[Voice MCP' . (!empty($args['source']) ? " • Sumber: {$args['source']}" : '') . '] ' . ($args['notes'] ?? '')),
            'status'       => 'Prospecting',
        ]);

        $receipt = "Tercatat: Prospek #{$pr->id} | {$pr->company_name} | Status: {$pr->status}.";
        $this->audit('create_prospect', 'create', 'prospects', (string) $pr->id, 'success', null, $pr->toArray(), $receipt, $ip);
        return ['ok' => true, 'status' => 'created', 'id' => $pr->id, 'receipt' => $receipt];
    }

    private function updateProspectStatus(array $args, string $ip): array
    {
        $query  = trim((string) ($args['company_name_or_id'] ?? ''));
        $status = trim((string) ($args['status'] ?? 'Follow Up'));
        $note   = trim((string) ($args['note'] ?? ''));

        $match = $this->fuzzyFindProspect($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa prospek mirip: ' . implode(', ', array_map(fn($p) => "#{$p['id']} {$p['company_name']}", $match['candidates']))
                : "Prospek '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $pr  = $match['prospect'];
        $old = $pr->toArray();
        $newCatatan = trim(($pr->catatan ? $pr->catatan . "\n" : '') . ($note !== '' ? '[' . date('d/m H:i') . '] ' . $note : ''));
        $pr->update([
            'status'  => $status,
            'catatan' => $newCatatan,
        ]);

        $receipt = "Diperbarui: Prospek #{$pr->id} | {$pr->company_name} | Status: {$pr->status}.";
        $this->audit('update_prospect_status', 'update', 'prospects', (string) $pr->id, 'success', $old, $pr->fresh()->toArray(), $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $pr->id, 'receipt' => $receipt];
    }

    private function logProspectNote(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $note  = trim((string) ($args['note'] ?? ''));
        $match = $this->fuzzyFindProspect($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa prospek mirip: ' . implode(', ', array_map(fn($p) => "#{$p['id']} {$p['company_name']}", $match['candidates']))
                : "Prospek '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $pr  = $match['prospect'];
        $old = ['catatan' => $pr->catatan];
        $newCatatan = trim(($pr->catatan ? $pr->catatan . "\n" : '') . '[' . date('d/m/Y H:i') . '] ' . $note);
        $pr->update(['catatan' => $newCatatan]);

        $receipt = "Catatan ditambahkan: Prospek #{$pr->id} | {$pr->company_name}.";
        $this->audit('log_prospect_note', 'update', 'prospects', (string) $pr->id, 'success', $old, ['catatan' => $newCatatan], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $pr->id, 'receipt' => $receipt];
    }

    private function updateMilestone(array $args, string $ip): array
    {
        $query     = trim((string) ($args['company_name_or_id'] ?? ''));
        $milestone = trim((string) ($args['milestone'] ?? ''));
        $status    = trim((string) ($args['status'] ?? 'Done'));
        $note      = trim((string) ($args['note'] ?? ''));

        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']))
                : "Client '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $cl  = $match['client'];
        $old = ['notes' => $cl->notes];
        $line = '[' . date('d/m/Y H:i') . "] Milestone '{$milestone}' => {$status}" . ($note !== '' ? " ({$note})" : '');
        $cl->update(['notes' => trim(($cl->notes ? $cl->notes . "\n" : '') . $line)]);

        $receipt = "Milestone diperbarui: #{$cl->client_id} | {$cl->company_name} | {$milestone}: {$status}.";
        $this->audit('update_milestone', 'update', 'clients', (string) $cl->client_id, 'success', $old, ['notes' => $cl->notes], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $cl->client_id, 'receipt' => $receipt];
    }

    private function addServiceNote(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $note  = trim((string) ($args['note'] ?? ''));

        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']))
                : "Client '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $cl  = $match['client'];
        $old = ['notes' => $cl->notes];
        $line = '[' . date('d/m/Y H:i') . ' • Service Note] ' . $note;
        $cl->update(['notes' => trim(($cl->notes ? $cl->notes . "\n" : '') . $line)]);

        $receipt = "Catatan proyek ditambahkan: #{$cl->client_id} | {$cl->company_name}.";
        $this->audit('add_service_note', 'update', 'clients', (string) $cl->client_id, 'success', $old, ['notes' => $cl->notes], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $cl->client_id, 'receipt' => $receipt];
    }

    private function createInvoiceDraft(array $args, string $ip): array
    {
        $query   = trim((string) ($args['company_name_or_id'] ?? ''));
        $service = trim((string) ($args['service_label'] ?? 'Layanan Digital'));
        $amount  = max(0, (float) ($args['amount'] ?? 0));
        $desc    = trim((string) ($args['description'] ?? ''));
        $dueDays = max(1, (int) ($args['due_days'] ?? 14));

        if ($amount <= 0) {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Nominal invoice harus > 0.'];
        }

        $match = $this->fuzzyFindClient($query);
        if ($match['status'] === 'ambiguous') {
            $receipt = 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']));
            return ['ok' => false, 'status' => 'needs_clarification', 'receipt' => $receipt];
        }

        $cl = $match['status'] === 'matched' ? $match['client'] : null;
        $invDate = date('Y-m-d');
        $seq = Invoice::where('inv_no', 'like', 'HVM/' . date('Y/m') . '/%')->count() + 1;
        $invNo = sprintf('HVM/%s/%03d', date('Y/m'), $seq);
        $invId = 'inv_' . substr(md5(uniqid('', true)), 0, 12);

        $inv = Invoice::create([
            'id'              => $invId,
            'inv_no'          => $invNo,
            'client_name'     => $cl ? $cl->company_name : $query,
            'client_ref_type' => $cl ? 'client' : '',
            'client_ref_id'   => $cl ? $cl->client_id : '',
            'service_label'   => $service,
            'inv_date'        => $invDate,
            'due_date'        => date('Y-m-d', strtotime("+{$dueDays} days")),
            'subtotal'        => $amount,
            'ppn'             => 0,
            'ppn_bearer'      => 'client',
            'pph'             => 0,
            'pph_bearer'      => 'hvm',
            'total'           => $amount,
            'status'          => 'Pending',
            'show_manual_bank'=> true,
            'show_instant_pay'=> true,
            'pay_type'        => 'Lunas',
            'dp1_pct'         => 100,
            'sig_name'        => 'HIVIA',
            'sig_role'        => 'Public Relations',
            'contact'         => '0851-7998-2373',
            'email'           => 'bisnis@hvmdigital.id',
            'items_json'      => json_encode([['desc' => $service, 'subs' => $desc, 'qty' => 1, 'price' => $amount]]),
        ]);

        $receipt = "Draf Invoice dibuat: {$inv->inv_no} | {$inv->client_name} | Rp " . number_format($amount, 0, ',', '.') . " | Status: Pending.";
        $this->audit('create_invoice_draft', 'create', 'invoices', $invId, 'success', null, $inv->toArray(), $receipt, $ip);
        return ['ok' => true, 'status' => 'created', 'id' => $invNo, 'receipt' => $receipt];
    }

    private function triggerPdfReport(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']))
                : "Client '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $svc = $services[0] ?? null;
        $svcId = $svc['id'] ?? '';
        $url = $svcId !== ''
            ? url("/dashboard/clients/{$cl->client_id}/tracker/{$svcId}/report")
            : url("/dashboard/clients/{$cl->client_id}/detail");

        $receipt = "Laporan siap diakses: #{$cl->client_id} | {$cl->company_name} | Link: {$url}";
        $this->audit('trigger_pdf_report', 'report', 'clients', (string) $cl->client_id, 'success', null, ['url' => $url], $receipt, $ip);
        return ['ok' => true, 'status' => 'ready', 'url' => $url, 'receipt' => $receipt];
    }

    private function fuzzyFindClient(string $query): array
    {
        $q = trim($query);
        if ($q === '') return ['status' => 'not_found'];

        $exact = Client::where('client_id', $q)
            ->orWhereRaw('LOWER(company_name) = ?', [mb_strtolower($q)])
            ->first();
        if ($exact) return ['status' => 'matched', 'client' => $exact];

        $like = Client::where('company_name', 'like', "%{$q}%")->limit(6)->get();
        if ($like->count() === 1) return ['status' => 'matched', 'client' => $like->first()];
        if ($like->count() > 1) {
            return [
                'status'     => 'ambiguous',
                'candidates' => $like->map(fn($c) => ['client_id' => $c->client_id, 'company_name' => $c->company_name])->toArray(),
            ];
        }

        $scored = [];
        foreach (Client::all(['client_id', 'company_name', 'email', 'notes', 'services_data']) as $c) {
            similar_text(mb_strtolower($q), mb_strtolower((string) $c->company_name), $pct);
            if ($pct >= 58) {
                $scored[] = ['pct' => $pct, 'client' => $c];
            }
        }
        usort($scored, fn($a, $b) => $b['pct'] <=> $a['pct']);
        if (count($scored) === 1 || (count($scored) > 1 && $scored[0]['pct'] >= 85 && ($scored[0]['pct'] - $scored[1]['pct']) >= 15)) {
            return ['status' => 'matched', 'client' => $scored[0]['client']];
        }
        if (count($scored) > 0) {
            return [
                'status'     => 'ambiguous',
                'candidates' => array_slice(array_map(fn($s) => ['client_id' => $s['client']->client_id, 'company_name' => $s['client']->company_name], $scored), 0, 5),
            ];
        }

        return ['status' => 'not_found'];
    }

    private function fuzzyFindProspect(string $query): array
    {
        $q = trim($query);
        if ($q === '') return ['status' => 'not_found'];

        if (ctype_digit($q)) {
            $byId = Prospect::find((int) $q);
            if ($byId) return ['status' => 'matched', 'prospect' => $byId];
        }

        $exact = Prospect::whereRaw('LOWER(company_name) = ?', [mb_strtolower($q)])->first();
        if ($exact) return ['status' => 'matched', 'prospect' => $exact];

        $like = Prospect::where('company_name', 'like', "%{$q}%")->limit(6)->get();
        if ($like->count() === 1) return ['status' => 'matched', 'prospect' => $like->first()];
        if ($like->count() > 1) {
            return [
                'status'     => 'ambiguous',
                'candidates' => $like->map(fn($p) => ['id' => $p->id, 'company_name' => $p->company_name])->toArray(),
            ];
        }

        return ['status' => 'not_found'];
    }

    private function audit(string $tool, string $action, ?string $table, ?string $targetId, string $status, ?array $old, ?array $new, string $receipt, string $ip): void
    {
        McpAuditLog::create([
            'tool_name'    => $tool,
            'action_type'  => $action,
            'target_table' => $table,
            'target_id'    => $targetId,
            'status'       => $status,
            'old_value'    => $old,
            'new_value'    => $new,
            'receipt_text' => $receipt,
            'client_ip'    => $ip,
        ]);
    }
}
