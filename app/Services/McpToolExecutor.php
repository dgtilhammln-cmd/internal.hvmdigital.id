<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\McpAuditLog;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\Spending;
use App\Services\WhatsAppCloudService;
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
                'name'        => 'get_service_trackers',
                'description' => 'Lihat daftar Service Tracker & progres proyek seluruh client atau 1 client tertentu (SEO, Web, Ads, dll).',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string', 'description' => 'Kosongkan untuk semua client, atau isi nama/ID client'],
                    ],
                ],
            ],
            [
                'name'        => 'get_finance_report',
                'description' => 'Laporan keuangan & rekap periode custom (total income, expense, net profit, margin, & ringkasan invoice).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['start_date', 'end_date'],
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                        'end_date'   => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                    ],
                ],
            ],
            [
                'name'        => 'get_followup_reminders',
                'description' => 'Cek daftar prospek yang perlu di-follow-up beserta PIC, WhatsApp, status, dan catatan terakhir.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'status'     => ['type' => 'string', 'description' => 'Filter status (opsional)'],
                        'days_stale' => ['type' => 'integer', 'description' => 'Minimal hari sejak update terakhir (default 0)'],
                    ],
                ],
            ],
            [
                'name'        => 'get_client_seo_and_assets',
                'description' => 'Ambil data keyword SEO, ranking Google, dan aset link internal client (website, drive, planner, design, artikel).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'update_client_assets',
                'description' => 'Update link aset internal client (website, drive, planner, design, sosmed, artikel) atau tambah keyword SEO.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'link_website'       => ['type' => 'string'],
                        'link_drive'         => ['type' => 'string'],
                        'link_planner'       => ['type' => 'string'],
                        'link_design'        => ['type' => 'string'],
                        'link_social'        => ['type' => 'string'],
                        'link_artikel'       => ['type' => 'string'],
                        'link_other'         => ['type' => 'string'],
                        'add_seo_keyword'    => ['type' => 'string', 'description' => 'Tambah keyword baru ke tracker SEO client'],
                    ],
                ],
            ],
            [
                'name'        => 'update_client',
                'description' => 'Edit data profil client (PIC, WhatsApp, email, kota, sektor, status Active/Suspended, kontrak, catatan).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'pic_name'           => ['type' => 'string'],
                        'whatsapp'           => ['type' => 'string'],
                        'email'              => ['type' => 'string'],
                        'city'               => ['type' => 'string'],
                        'address'            => ['type' => 'string', 'description' => 'Alamat lengkap perusahaan'],
                        'sector'             => ['type' => 'string'],
                        'pic_hvm'            => ['type' => 'string', 'description' => 'PIC internal HVM Digital yang menangani client'],
                        'pic_team'           => ['type' => 'string', 'description' => 'Alias untuk pic_hvm'],
                        'status'             => ['type' => 'string', 'enum' => ['Active', 'Suspended']],
                        'contract_end'       => ['type' => 'string'],
                        'notes'              => ['type' => 'string'],
                        'client_character'   => [
                            'type'        => 'object',
                            'description' => 'Profil karakter & preferensi client (berlaku untuk semua client)',
                            'properties'  => [
                                'gaya_komunikasi'       => ['type' => 'string'],
                                'kecepatan_respons'     => ['type' => 'string'],
                                'pengambilan_keputusan' => ['type' => 'string'],
                                'poin_sensitif'         => ['type' => 'string'],
                                'preferensi_konten'     => ['type' => 'string'],
                                'pola_pembayaran'       => ['type' => 'string'],
                            ],
                        ],
                        'teamwork_notes'     => [
                            'type'        => 'object',
                            'description' => 'Evaluasi teamwork & operasional internal (Internal Only)',
                            'properties'  => [
                                'kepatuhan_sla'       => ['type' => 'string'],
                                'qc_internal'         => ['type' => 'string'],
                                'koordinasi_lapangan' => ['type' => 'string'],
                                'pembagian_pic'       => ['type' => 'string'],
                                'catatan_handover'    => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name'        => 'manage_client_services',
                'description' => 'CRUD layanan client (list, tambah, ubah, atau hapus layanan di Kelola Layanan Client: jenis layanan, status Active/Inactive, nilai Rp, tanggal mulai/selesai, dan keywords/catatan).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'action'             => ['type' => 'string', 'enum' => ['list', 'add', 'update', 'delete'], 'description' => 'list (lihat daftar), add (tambah layanan), update (ubah berdasarkan service_id atau type), delete (hapus)'],
                        'service_id'         => ['type' => 'string', 'description' => 'ID layanan (svc_...) untuk update/delete'],
                        'type'               => ['type' => 'string', 'description' => 'Jenis layanan (Ads / Performance, Social Media, SEO, Web Dev, dll)'],
                        'status'             => ['type' => 'string', 'enum' => ['Active', 'Inactive']],
                        'price'              => ['type' => 'string', 'description' => 'Nilai layanan dalam Rupiah (contoh: 5000000 atau 5.000.000)'],
                        'start'              => ['type' => 'string', 'description' => 'Tanggal mulai YYYY-MM-DD'],
                        'end'                => ['type' => 'string', 'description' => 'Tanggal selesai YYYY-MM-DD'],
                        'keywords'           => ['type' => 'string', 'description' => 'Keywords SEO / Target / Catatan'],
                        'notes'              => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'archive_prospect',
                'description' => 'Soft delete (arsip) data prospek dari CRM.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'reason'             => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'archive_invoice',
                'description' => 'Soft delete (arsip) invoice berdasarkan nomor invoice atau ID.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['inv_no_or_id'],
                    'properties' => [
                        'inv_no_or_id' => ['type' => 'string'],
                        'reason'       => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'list_meetings',
                'description' => 'Lihat jadwal meeting (kalender events) dan ringkasan notulen AI meeting.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string'],
                        'end_date'   => ['type' => 'string'],
                        'search'     => ['type' => 'string'],
                        'limit'      => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'manage_meeting',
                'description' => 'CRUD jadwal meeting (create, update, atau delete) di kalender dashboard.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['action'],
                    'properties' => [
                        'action'       => ['type' => 'string', 'enum' => ['create', 'update', 'delete']],
                        'id'           => ['type' => 'integer', 'description' => 'ID meeting (wajib untuk update/delete)'],
                        'title'        => ['type' => 'string'],
                        'event_date'   => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                        'time_start'   => ['type' => 'string', 'description' => 'HH:MM'],
                        'meeting_mode' => ['type' => 'string', 'enum' => ['Online', 'Offline']],
                        'location'     => ['type' => 'string'],
                        'link_meeting' => ['type' => 'string', 'description' => 'URL Google Meet / Zoom (untuk Online)'],
                        'status'       => ['type' => 'string', 'enum' => ['Scheduled', 'Done', 'Rescheduled', 'Cancelled'], 'description' => 'Status jadwal meeting'],
                        'target_name'  => ['type' => 'string', 'description' => 'Nama client/prospek'],
                        'log_hasil'    => ['type' => 'string', 'description' => 'Hasil / notulen singkat meeting'],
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
                'description' => 'Revisi nominal, tanggal, keterangan, party_name, payment_type, invoice_no, atau approval_status transaksi income/expense berdasarkan ID.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['id'],
                    'properties' => [
                        'id'              => ['type' => 'string', 'description' => 'payment_id (income) atau numeric id (expense)'],
                        'type'            => ['type' => 'string', 'enum' => ['income', 'expense']],
                        'party_name'      => ['type' => 'string', 'description' => 'Nama client/vendor'],
                        'amount'          => ['type' => 'number'],
                        'description'     => ['type' => 'string'],
                        'date'            => ['type' => 'string'],
                        'payment_type'    => ['type' => 'string', 'description' => 'DP / Pelunasan / Lunas / Operasional'],
                        'invoice_no'      => ['type' => 'string', 'description' => 'Nomor invoice (untuk income)'],
                        'approval_status' => ['type' => 'string', 'enum' => ['approved', 'draft_pending_review']],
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
                'name'        => 'update_invoice',
                'description' => 'Edit invoice yang sudah ada (revisi nominal Rupiah, status, service_label, description, atau due_date).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['inv_no_or_id'],
                    'properties' => [
                        'inv_no_or_id'  => ['type' => 'string', 'description' => 'Nomor invoice (HVM/...) atau ID invoice (inv_...)'],
                        'amount'        => ['type' => 'number', 'description' => 'Revisi nominal Rupiah'],
                        'status'        => ['type' => 'string', 'enum' => ['Pending', 'DP', 'Pelunasan', 'Lunas', 'Overdue']],
                        'service_label' => ['type' => 'string', 'description' => 'Nama/label layanan pada invoice'],
                        'description'   => ['type' => 'string', 'description' => 'Keterangan/sub-item layanan'],
                        'due_date'      => ['type' => 'string', 'description' => 'Tanggal jatuh tempo YYYY-MM-DD'],
                    ],
                ],
            ],
            [
                'name'        => 'trigger_pdf_report',
                'description' => 'Ambil/siapkan link laporan PUBLIK (report.hvmdigital.id/nama-perusahaan/slug/token) yang bisa langsung dibuka klien berdasarkan Service Tracker aktif.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id'   => ['type' => 'string'],
                        'service_name_or_type' => ['type' => 'string', 'description' => 'Opsional: filter nama/tipe layanan (misal: ads, seo, social, web) bila klien punya lebih dari 1 layanan'],
                    ],
                ],
            ],
            [
                'name'        => 'get_content_calendar',
                'description' => 'Ambil daftar Content Calendar (Social Media / Content Creator) milik client beserta kuota dan statusnya.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'month'              => ['type' => 'string', 'description' => 'Filter YYYY-MM opsional'],
                    ],
                ],
            ],
            [
                'name'        => 'create_content_plan',
                'description' => 'AI Content Planner via MCP: tambahkan 1 atau banyak rencana konten ke Content Calendar client (Hook/Judul, Platform, Pillar, Tanggal Tayang, Script, Caption, PIC).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'items'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'items'              => [
                            'type'  => 'array',
                            'items' => [
                                'type'       => 'object',
                                'required'   => ['title', 'publish_date'],
                                'properties' => [
                                    'title'        => ['type' => 'string'],
                                    'publish_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                                    'prod_date'    => ['type' => 'string', 'description' => 'YYYY-MM-DD opsional'],
                                    'platform'           => ['type' => 'string', 'description' => 'IG Reels / IG Carousel / IG Story / TikTok / YouTube Shorts / Threads / LinkedIn / Facebook'],
                                    'pillar'       => ['type' => 'string', 'description' => 'Edukasi / Soft Selling / Promo / Testimoni / Behind the Scene / Engagement / Trend'],
                                    'status'       => ['type' => 'string', 'description' => 'Ide / Script / Produksi / Revisi / Siap Tayang / Published'],
                                    'pic'                => ['type' => 'string'],
                                    'script'             => ['type' => 'string'],
                                    'caption'            => ['type' => 'string'],
                                    'live_url'           => ['type' => 'string', 'description' => 'URL postingan utama opsional'],
                                    'live_urls'          => [
                                        'type'        => 'object',
                                        'description' => 'URL postingan per platform (youtube_shorts, ig_reels, tiktok, threads)',
                                        'properties'  => [
                                            'youtube_shorts' => ['type' => 'string'],
                                            'ig_reels'       => ['type' => 'string'],
                                            'tiktok'         => ['type' => 'string'],
                                            'threads'        => ['type' => 'string'],
                                            'facebook'       => ['type' => 'string'],
                                        ],
                                    ],
                                    'youtube_shorts_url' => ['type' => 'string'],
                                    'ig_reels_url'       => ['type' => 'string'],
                                    'tiktok_url'         => ['type' => 'string'],
                                    'threads_url'        => ['type' => 'string'],
                                    'facebook_url'       => ['type' => 'string'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name'        => 'update_content_item',
                'description' => 'Update status, caption, live_url, live_urls per platform, atau metrik performa (views, reach, likes, comments, shares, saves) item di Content Calendar client.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'title_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'title_or_id'        => ['type' => 'string'],
                        'status'             => ['type' => 'string'],
                        'publish_date'       => ['type' => 'string'],
                        'caption'            => ['type' => 'string'],
                        'live_url'           => ['type' => 'string'],
                        'live_urls'          => [
                            'type'        => 'object',
                            'description' => 'URL postingan per platform (youtube_shorts, ig_reels, tiktok, threads)',
                            'properties'  => [
                                'youtube_shorts' => ['type' => 'string'],
                                'ig_reels'       => ['type' => 'string'],
                                'tiktok'         => ['type' => 'string'],
                                'threads'        => ['type' => 'string'],
                                'facebook'       => ['type' => 'string'],
                            ],
                        ],
                        'youtube_shorts_url' => ['type' => 'string'],
                        'ig_reels_url'       => ['type' => 'string'],
                        'tiktok_url'         => ['type' => 'string'],
                        'threads_url'        => ['type' => 'string'],
                        'facebook_url'       => ['type' => 'string'],
                        'views'              => ['type' => 'integer'],
                        'reach'              => ['type' => 'integer'],
                        'likes'              => ['type' => 'integer'],
                        'comments'           => ['type' => 'integer'],
                        'shares'             => ['type' => 'integer'],
                        'saves'              => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'delete_content_item',
                'description' => 'Hapus 1 item konten (misal duplikat) dari Content Calendar client berdasarkan ID atau judul.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'title_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'title_or_id'        => ['type' => 'string', 'description' => 'ID konten (cnt_...) atau judul konten yang ingin dihapus'],
                    ],
                ],
            ],
            [
                'name'        => 'fetch_content_metrics',
                'description' => 'Tarik metrik otomatis (views, likes, comments, shares, saves) dari semua URL platform (YouTube Shorts, TikTok, IG Reels) pada 1 item konten di Content Calendar.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'title_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'title_or_id'        => ['type' => 'string', 'description' => 'ID konten (cnt_...) atau judul konten'],
                    ],
                ],
            ],
            [
                'name'        => 'manage_social_accounts',
                'description' => 'CRUD akses login akun sosial media client (Instagram, TikTok, Facebook, YouTube, Threads): lihat, tambah/ubah, atau hapus kredensial login di Service Tracker.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'action'             => ['type' => 'string', 'enum' => ['get', 'upsert', 'delete'], 'description' => 'get (lihat semua), upsert (simpan/ubah), atau delete (hapus platform)'],
                        'platform'           => ['type' => 'string', 'enum' => ['instagram', 'tiktok', 'facebook', 'youtube', 'threads']],
                        'username'           => ['type' => 'string'],
                        'password'           => ['type' => 'string'],
                        'url'                => ['type' => 'string', 'description' => 'URL profil atau catatan 2FA opsional'],
                    ],
                ],
            ],
            [
                'name'        => 'update_seo_visitors',
                'description' => 'Push/update data jumlah visitor website bulanan client untuk grafik Visitor Selama Periode di report SEO publik.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id', 'visitors'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string', 'description' => 'Nama perusahaan atau client_id'],
                        'mode'               => ['type' => 'string', 'enum' => ['merge', 'replace'], 'description' => 'merge (gabung/update per label bulan) atau replace (ganti semua)'],
                        'visitors'           => [
                            'type'  => 'array',
                            'items' => [
                                'type'       => 'object',
                                'required'   => ['label', 'count'],
                                'properties' => [
                                    'label' => ['type' => 'string', 'description' => 'Label bulan, contoh: Mei 26, Jun 26, Des 26'],
                                    'count' => ['type' => 'integer', 'description' => 'Jumlah visitor organik / website pada bulan tersebut'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name'        => 'update_seo_leads_and_devices',
                'description' => 'Push data leads SEO (otomatis mencocokkan halaman/topik sumber ke keyword yang ada di tabel SEO) dan persentase device pengunjung (mobile, desktop, tablet).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'leads_by_source'    => [
                            'type'  => 'array',
                            'items' => [
                                'type'       => 'object',
                                'required'   => ['source', 'leads'],
                                'properties' => [
                                    'source' => ['type' => 'string', 'description' => 'Nama topik atau slug halaman sumber leads, contoh: jasa sewa genset atau /jasa-sewa-genset'],
                                    'leads'  => ['type' => 'integer'],
                                ],
                            ],
                        ],
                        'devices' => [
                            'type'       => 'object',
                            'properties' => [
                                'mobile'  => ['type' => 'number'],
                                'desktop' => ['type' => 'number'],
                                'tablet'  => ['type' => 'number'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name'        => 'list_content_items',
                'description' => 'Daftar lengkap item di Content Calendar client beserta ID eksak (cnt_...), semua URL platform (live_urls), dan metrik.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'month'              => ['type' => 'string', 'description' => 'Filter YYYY-MM opsional'],
                    ],
                ],
            ],
            [
                'name'        => 'bulk_fetch_metrics',
                'description' => 'Tarik metrik otomatis untuk semua konten yang sudah punya link di Content Calendar client (opsional filter per bulan YYYY-MM).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'month'              => ['type' => 'string', 'description' => 'Filter YYYY-MM opsional (kosong = semua konten)'],
                    ],
                ],
            ],
            [
                'name'        => 'list_overdue_invoices',
                'description' => 'Daftar invoice belum lunas yang sudah lewat jatuh tempo (Overdue), jatuh tempo hari ini, atau H-3 lengkap dengan draf template WA follow-up.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'days_ahead' => ['type' => 'integer', 'description' => 'Rentang hari ke depan untuk pengingat (default 3 = H-3)'],
                        'limit'      => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'send_invoice_wa_reminder',
                'description' => 'Kirim pengingat tagihan invoice langsung ke WhatsApp client melalui Meta WhatsApp Cloud API.',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['inv_no_or_id'],
                    'properties' => [
                        'inv_no_or_id' => ['type' => 'string', 'description' => 'Nomor invoice (HVM/...) atau ID invoice (inv_...)'],
                    ],
                ],
            ],
            [
                'name'        => 'get_audit_logs',
                'description' => 'Lihat riwayat perubahan data internal (siapa mengubah nominal invoice/transaksi/client, nilai lama vs baru, dan waktu).',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'tool_name' => ['type' => 'string', 'description' => 'Filter nama tool opsional (misal update_invoice, update_transaction)'],
                        'target_id' => ['type' => 'string', 'description' => 'Filter ID target opsional'],
                        'limit'     => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name'        => 'manage_recurring_expenses',
                'description' => 'CRUD pengeluaran rutin bulanan (gaji, tools, hosting/server) untuk proyeksi net profit dan arus kas.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'action'      => ['type' => 'string', 'enum' => ['list', 'add', 'update', 'delete']],
                        'id'          => ['type' => 'string', 'description' => 'ID item (wajib untuk update/delete)'],
                        'name'        => ['type' => 'string', 'description' => 'Nama pengeluaran rutin'],
                        'category'    => ['type' => 'string', 'description' => 'Gaji / Tools / Hosting / Server / Operasional'],
                        'amount'      => ['type' => 'number', 'description' => 'Nominal bulanan (Rp)'],
                        'billing_day' => ['type' => 'integer', 'description' => 'Tanggal tagihan rutin (1-31)'],
                        'status'      => ['type' => 'string', 'enum' => ['Active', 'Paused']],
                        'notes'       => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name'        => 'update_ads_report',
                'description' => 'Push data kampanye Google Ads / Meta Ads (spend, impressions, clicks, ctr, avg_cpc, leads, devices, dan tabel search keyword).',
                'inputSchema' => [
                    'type'       => 'object',
                    'required'   => ['company_name_or_id'],
                    'properties' => [
                        'company_name_or_id' => ['type' => 'string'],
                        'ads_platforms'      => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['google_ads', 'meta_ads', 'tiktok_ads', 'youtube_ads', 'linkedin_ads']], 'description' => 'Platform iklan aktif'],
                        'summary'            => [
                            'type'       => 'object',
                            'properties' => [
                                'spend'       => ['type' => 'number'],
                                'impressions' => ['type' => 'integer'],
                                'clicks'      => ['type' => 'integer'],
                                'ctr'         => ['type' => 'number'],
                                'avg_cpc'     => ['type' => 'number'],
                                'leads'       => ['type' => 'integer'],
                            ],
                        ],
                        'devices' => [
                            'type'       => 'object',
                            'properties' => [
                                'mobile'  => ['type' => 'number'],
                                'desktop' => ['type' => 'number'],
                                'tablet'  => ['type' => 'number'],
                            ],
                        ],
                        'keywords' => [
                            'type'  => 'array',
                            'items' => [
                                'type'       => 'object',
                                'required'   => ['keyword'],
                                'properties' => [
                                    'keyword'     => ['type' => 'string'],
                                    'clicks'      => ['type' => 'integer'],
                                    'impressions' => ['type' => 'integer'],
                                    'ctr'         => ['type' => 'number'],
                                    'avg_cpc'     => ['type' => 'number'],
                                    'spend'       => ['type' => 'number'],
                                    'leads'       => ['type' => 'integer'],
                                ],
                            ],
                        ],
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
            'get_service_trackers'   => $this->getServiceTrackers($args),
            'get_finance_report'     => $this->getFinanceReport($args),
            'get_followup_reminders' => $this->getFollowupReminders($args),
            'get_client_seo_and_assets' => $this->getClientSeoAndAssets($args),
            'update_client_assets'   => $this->updateClientAssets($args, $clientIp),
            'update_client'          => $this->updateClient($args, $clientIp),
            'manage_client_services' => $this->manageClientServices($args, $clientIp),
            'archive_prospect'       => $this->archiveProspect($args, $clientIp),
            'archive_invoice'        => $this->archiveInvoice($args, $clientIp),
            'list_meetings'          => $this->listMeetings($args),
            'manage_meeting'         => $this->manageMeeting($args, $clientIp),
            'create_transaction'     => $this->createTransaction($args, $safeLimit, $clientIp),
            'update_transaction'     => $this->updateTransaction($args, $safeLimit, $clientIp),
            'archive_transaction'    => $this->archiveTransaction($args, $clientIp),
            'create_prospect'        => $this->createProspect($args, $clientIp),
            'update_prospect_status' => $this->updateProspectStatus($args, $clientIp),
            'log_prospect_note'      => $this->logProspectNote($args, $clientIp),
            'update_milestone'       => $this->updateMilestone($args, $clientIp),
            'add_service_note'       => $this->addServiceNote($args, $clientIp),
            'create_invoice_draft'   => $this->createInvoiceDraft($args, $clientIp),
            'update_invoice'         => $this->updateInvoice($args, $clientIp),
            'trigger_pdf_report'     => $this->triggerPdfReport($args, $clientIp),
            'get_content_calendar'   => $this->getContentCalendar($args),
            'list_content_items'     => $this->getContentCalendar($args),
            'bulk_fetch_metrics'     => $this->bulkFetchMetrics($args, $clientIp),
            'list_overdue_invoices'  => $this->listOverdueInvoices($args),
            'send_invoice_wa_reminder' => $this->sendInvoiceWaReminder($args, $clientIp),
            'get_audit_logs'         => $this->getAuditLogs($args),
            'manage_recurring_expenses' => $this->manageRecurringExpenses($args, $clientIp),
            'create_content_plan'    => $this->createContentPlan($args, $clientIp),
            'update_content_item'          => $this->updateContentItem($args, $clientIp),
            'delete_content_item'          => $this->deleteContentItem($args, $clientIp),
            'fetch_content_metrics'        => $this->fetchContentMetrics($args, $clientIp),
            'manage_social_accounts'       => $this->manageSocialAccounts($args, $clientIp),
            'update_seo_visitors'          => $this->updateSeoVisitors($args, $clientIp),
            'update_seo_leads_and_devices' => $this->updateSeoLeadsAndDevices($args, $clientIp),
            'update_ads_report'            => $this->updateAdsReport($args, $clientIp),
            default                        => ['ok' => false, 'status' => 'error', 'receipt' => "Tool '{$toolName}' tidak dikenali."],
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

        $clArr = $cl->toArray();
        return [
            'ok'       => true,
            'client'   => $clArr,
            'services' => $services,
            'invoices' => $invoices,
            'payments' => $payments,
            'receipt'  => $receipt,
            'data'     => [
                'client_character' => $clArr['client_character'] ?? [],
                'teamwork_notes'   => $clArr['teamwork_notes'] ?? [],
            ],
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

    private function getServiceTrackers(array $args): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        if ($query !== '') {
            $match = $this->fuzzyFindClient($query);
            if ($match['status'] !== 'matched') {
                return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
            }
            $clients = collect([$match['client']]);
        } else {
            $clients = Client::orderBy('client_id')->limit(30)->get();
        }

        $trackers = [];
        foreach ($clients as $cl) {
            $svcs = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
            foreach ($svcs as $idx => $s) {
                $svcId = (string) ($s['id'] ?? ('svc_' . $idx));
                $kws = $s['keywords'] ?? ($s['seo_keywords'] ?? []);
                $pubUrl = $this->findExistingPublicReportUrl($cl, $s, $svcId);
                $trackers[] = [
                    'client_id'      => $cl->client_id,
                    'company_name'   => $cl->company_name,
                    'service_id'     => $svcId,
                    'service_name'   => $s['name'] ?? ($s['type'] ?? 'Layanan'),
                    'status'         => $s['status'] ?? 'Active',
                    'keywords_count' => is_array($kws) ? count($kws) : 0,
                    'progress'       => $s['progress'] ?? null,
                    'report_url'     => $pubUrl,
                ];
            }
        }

        $lines = array_map(fn($t) => "- #{$t['client_id']} {$t['company_name']} | {$t['service_name']} ({$t['status']}) | KW: {$t['keywords_count']}" . ($t['report_url'] !== '' ? " | Report: {$t['report_url']}" : ''), $trackers);
        $receipt = "Ditemukan " . count($trackers) . " service tracker:\n" . implode("\n", array_slice($lines, 0, 25));

        return ['ok' => true, 'trackers' => $trackers, 'receipt' => $receipt];
    }

    private function getFinanceReport(array $args): array
    {
        $start = trim((string) ($args['start_date'] ?? date('Y-m-01')));
        $end   = trim((string) ($args['end_date'] ?? date('Y-m-d')));

        $incomes = Payment::where('approval_status', 'approved')
            ->whereBetween('payment_date', [$start, $end])
            ->orderByDesc('payment_date')
            ->get();
        $expenses = Spending::where('approval_status', 'approved')
            ->whereBetween('spending_date', [$start, $end])
            ->orderByDesc('spending_date')
            ->get();

        $totalInc = (float) $incomes->sum('amount');
        $totalExp = (float) $expenses->sum('amount');
        $net      = $totalInc - $totalExp;
        $margin   = $totalInc > 0 ? round(($net / $totalInc) * 100, 1) : 0.0;

        $invPaid   = (float) Invoice::where('status', 'Lunas')->whereBetween('inv_date', [$start, $end])->sum('total');
        $invUnpaid = (float) Invoice::where('status', '!=', 'Lunas')->whereBetween('inv_date', [$start, $end])->sum('total');

        $receipt = "Laporan Keuangan ({$start} s/d {$end}):\n"
            . "- Total Income: Rp " . number_format($totalInc, 0, ',', '.') . " ({$incomes->count()} transaksi)\n"
            . "- Total Expense: Rp " . number_format($totalExp, 0, ',', '.') . " ({$expenses->count()} transaksi)\n"
            . "- Net Profit: Rp " . number_format($net, 0, ',', '.') . " (Margin {$margin}%)\n"
            . "- Invoice Lunas: Rp " . number_format($invPaid, 0, ',', '.') . " | Belum Lunas: Rp " . number_format($invUnpaid, 0, ',', '.');

        return [
            'ok'     => true,
            'period' => ['start' => $start, 'end' => $end],
            'report' => [
                'total_income'   => $totalInc,
                'total_expense'  => $totalExp,
                'net_profit'     => $net,
                'margin_pct'     => $margin,
                'invoice_paid'   => $invPaid,
                'invoice_unpaid' => $invUnpaid,
            ],
            'receipt' => $receipt,
        ];
    }

    private function getFollowupReminders(array $args): array
    {
        $statusFilter = trim((string) ($args['status'] ?? ''));
        $daysStale    = max(0, (int) ($args['days_stale'] ?? 0));

        $q = Prospect::query()->whereIn('status', ['Prospecting', 'Follow Up', 'Negotiation']);
        if ($statusFilter !== '') {
            $q->where('status', $statusFilter);
        }
        if ($daysStale > 0) {
            $q->where('updated_at', '<=', now()->subDays($daysStale));
        }

        $rows = $q->orderBy('updated_at')->limit(30)->get(['id', 'company_name', 'pic', 'wa', 'status', 'catatan', 'updated_at'])->toArray();
        $lines = array_map(fn($r) => "- #{$r['id']} {$r['company_name']} [{$r['status']}] | PIC: {$r['pic']} | WA: {$r['wa']}", $rows);
        $receipt = "Pengingat Follow-Up (" . count($rows) . " prospek):\n" . implode("\n", $lines);

        return ['ok' => true, 'followups' => $rows, 'receipt' => $receipt];
    }

    private function getClientSeoAndAssets(array $args): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $seoList = [];
        foreach ($services as $s) {
            foreach (($s['keywords'] ?? ($s['seo_keywords'] ?? [])) as $kw) {
                $seoList[] = $kw;
            }
        }

        $assets = [
            'link_website'   => $cl->link_website,
            'link_drive'     => $cl->link_drive,
            'link_planner'   => $cl->link_planner,
            'link_design'    => $cl->link_design,
            'link_social'    => $cl->link_social,
            'link_artikel'   => $cl->link_artikel,
            'link_thumbnail' => $cl->link_thumbnail,
            'link_other'     => $cl->link_other,
        ];

        $receipt = "Aset & SEO #{$cl->client_id} {$cl->company_name}: " . count($seoList) . " keyword SEO | Web: " . ($cl->link_website ?: '-') . " | Drive: " . ($cl->link_drive ?: '-');
        return ['ok' => true, 'client_id' => $cl->client_id, 'company_name' => $cl->company_name, 'seo_keywords' => $seoList, 'assets' => $assets, 'receipt' => $receipt];
    }

    private function updateClientAssets(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }

        $cl = $match['client'];
        $old = $cl->only(['link_website', 'link_drive', 'link_planner', 'link_design', 'link_social', 'link_artikel', 'link_other']);
        $updates = [];
        foreach (['link_website', 'link_drive', 'link_planner', 'link_design', 'link_social', 'link_artikel', 'link_other'] as $col) {
            if (isset($args[$col]) && trim((string) $args[$col]) !== '') {
                $updates[$col] = trim((string) $args[$col]);
            }
        }

        $newKw = trim((string) ($args['add_seo_keyword'] ?? ''));
        if ($newKw !== '') {
            $svcs = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
            if (empty($svcs)) {
                $svcs[] = ['id' => 'svc_' . substr(md5(uniqid('', true)), 0, 10), 'name' => 'SEO', 'type' => 'SEO', 'status' => 'Active', 'keywords' => []];
            }
            $svcs[0]['keywords'][] = ['keyword' => $newKw, 'position' => null, 'updated_at' => date('Y-m-d')];
            $updates['services_data'] = json_encode($svcs);
        }

        if (!empty($updates)) {
            $cl->update($updates);
        }

        $receipt = "Aset/SEO #{$cl->client_id} {$cl->company_name} diperbarui" . ($newKw !== '' ? " (+KW: {$newKw})" : '') . '.';
        $this->audit('update_client_assets', 'update', 'clients', (string) $cl->client_id, 'success', $old, $updates, $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'receipt' => $receipt];
    }

    private function updateClient(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }

        $cl = $match['client'];
        $old = $cl->only(['pic_name', 'whatsapp', 'email', 'city', 'address', 'sector', 'pic_team', 'status', 'contract_end', 'notes', 'client_character', 'teamwork_notes']);
        $updates = [];
        foreach (['pic_name', 'whatsapp', 'email', 'city', 'address', 'sector', 'pic_team', 'status', 'contract_end', 'notes'] as $col) {
            if (isset($args[$col]) && trim((string) $args[$col]) !== '') {
                $updates[$col] = trim((string) $args[$col]);
            }
        }
        if (isset($args['pic_hvm']) && trim((string) $args['pic_hvm']) !== '') {
            $updates['pic_team'] = trim((string) $args['pic_hvm']);
        }
        if (is_array($args['client_character'] ?? null)) {
            $curCc = is_array($cl->client_character) ? $cl->client_character : [];
            foreach (['gaya_komunikasi', 'kecepatan_respons', 'pengambilan_keputusan', 'poin_sensitif', 'preferensi_konten', 'pola_pembayaran'] as $k) {
                if (isset($args['client_character'][$k])) {
                    $curCc[$k] = trim((string) $args['client_character'][$k]);
                }
            }
            $updates['client_character'] = $curCc;
        }
        if (is_array($args['teamwork_notes'] ?? null)) {
            $curTw = is_array($cl->teamwork_notes) ? $cl->teamwork_notes : [];
            foreach (['kepatuhan_sla', 'qc_internal', 'koordinasi_lapangan', 'pembagian_pic', 'catatan_handover'] as $k) {
                if (isset($args['teamwork_notes'][$k])) {
                    $curTw[$k] = trim((string) $args['teamwork_notes'][$k]);
                }
            }
            $updates['teamwork_notes'] = $curTw;
        }
        if (!empty($updates)) {
            $cl->update($updates);
        }

        $receipt = "Profil Client #{$cl->client_id} {$cl->company_name} diperbarui.";
        $this->audit('update_client', 'update', 'clients', (string) $cl->client_id, 'success', $old, $updates, $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'receipt' => $receipt];
    }

    private function manageClientServices(array $args, string $ip): array
    {
        $query  = trim((string) ($args['company_name_or_id'] ?? ''));
        $action = strtolower(trim((string) ($args['action'] ?? 'list')));
        $match  = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $svcs = json_decode((string) ($cl->services_data ?? '[]'), true);
        if (!is_array($svcs)) $svcs = [];

        if ($action === 'list') {
            $lines = array_map(fn($s, $i) => '- [' . ($s['id'] ?? ('svc_' . $i)) . '] ' . ($s['type'] ?? '-') . ' | ' . ($s['status'] ?? 'Active') . ' | Rp ' . ($s['price'] ?: '0') . ' | ' . ($s['start'] ?? '-') . ' s/d ' . ($s['end'] ?? '-'), $svcs, array_keys($svcs));
            $receipt = "Daftar layanan #{$cl->client_id} {$cl->company_name} (" . count($svcs) . "):\n" . ($lines ? implode("\n", $lines) : 'Belum ada layanan.');
            return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['services' => $svcs]];
        }

        $fmtPrice = static function ($raw): string {
            $d = preg_replace('/\D+/', '', (string) $raw);
            return $d !== '' ? number_format((float) $d, 0, ',', '.') : '';
        };

        $svcId = trim((string) ($args['service_id'] ?? ''));
        $typeArg = trim((string) ($args['type'] ?? ''));

        if ($action === 'add') {
            if ($typeArg === '') return ['ok' => false, 'status' => 'error', 'receipt' => 'Field type wajib diisi untuk menambah layanan.'];
            $newSvc = [
                'id'       => $svcId !== '' ? $svcId : uniqid('svc_'),
                'type'     => $typeArg,
                'start'    => trim((string) ($args['start'] ?? '')),
                'end'      => trim((string) ($args['end'] ?? '')),
                'status'   => trim((string) ($args['status'] ?? 'Active')) ?: 'Active',
                'price'    => isset($args['price']) ? $fmtPrice($args['price']) : '',
                'keywords' => trim((string) ($args['keywords'] ?? '')),
                'notes'    => trim((string) ($args['notes'] ?? '')),
            ];
            $svcs[] = $newSvc;
            $verb = 'ditambahkan';
        } else {
            $foundIdx = null;
            foreach ($svcs as $i => $s) {
                if (($svcId !== '' && (string) ($s['id'] ?? '') === $svcId) || ($svcId === '' && $typeArg !== '' && stripos((string) ($s['type'] ?? ''), $typeArg) !== false)) {
                    $foundIdx = $i;
                    break;
                }
            }
            if ($foundIdx === null) {
                return ['ok' => false, 'status' => 'not_found', 'receipt' => 'Layanan tidak ditemukan (berikan service_id atau type yang sesuai).'];
            }
            if ($action === 'delete') {
                array_splice($svcs, $foundIdx, 1);
                $verb = 'dihapus';
            } else {
                foreach (['type', 'start', 'end', 'status', 'keywords', 'notes'] as $f) {
                    if (isset($args[$f])) $svcs[$foundIdx][$f] = trim((string) $args[$f]);
                }
                if (isset($args['price'])) $svcs[$foundIdx]['price'] = $fmtPrice($args['price']);
                $verb = 'diperbarui';
            }
        }

        $svcNames = array_values(array_unique(array_filter(array_map(fn($s) => trim((string) ($s['type'] ?? '')), $svcs))));
        $startDates = array_filter(array_column($svcs, 'start'));
        $endDates   = array_filter(array_column($svcs, 'end'));
        $contractType = implode(', ', $svcNames);
        $cl->update([
            'services_data'  => json_encode(array_values($svcs), JSON_UNESCAPED_UNICODE),
            'contract_type'  => $contractType ?: $cl->contract_type,
            'service_type'   => $contractType ?: $cl->service_type,
            'contract_start' => !empty($startDates) ? min($startDates) : $cl->contract_start,
            'contract_end'   => !empty($endDates) ? max($endDates) : $cl->contract_end,
        ]);

        $receipt = "Layanan client #{$cl->client_id} {$cl->company_name} berhasil {$verb}.";
        $this->audit('manage_client_services', $action === 'delete' ? 'delete' : 'update', 'clients', (string) $cl->client_id, 'success', null, ['services' => $svcs], $receipt, $ip);
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['services' => $svcs]];
    }

    private function archiveProspect(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindProspect($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Prospek '{$query}' tidak ditemukan atau ambigu."];
        }

        $pr = $match['prospect'];
        $old = $pr->toArray();
        $pr->delete();
        $receipt = "Diarsipkan (Soft Delete): Prospek #{$pr->id} | {$pr->company_name}.";
        $this->audit('archive_prospect', 'archive', 'prospects', (string) $pr->id, 'success', $old, ['deleted_at' => now()->toIso8601String()], $receipt, $ip);
        return ['ok' => true, 'status' => 'archived', 'receipt' => $receipt];
    }

    private function archiveInvoice(array $args, string $ip): array
    {
        $q = trim((string) ($args['inv_no_or_id'] ?? ''));
        $inv = Invoice::where('id', $q)->orWhere('inv_no', $q)->first();
        if (!$inv) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Invoice '{$q}' tidak ditemukan."];
        }

        $old = $inv->toArray();
        $inv->delete();
        $receipt = "Diarsipkan (Soft Delete): Invoice {$inv->inv_no} | {$inv->client_name}.";
        $this->audit('archive_invoice', 'archive', 'invoices', (string) $inv->id, 'success', $old, ['deleted_at' => now()->toIso8601String()], $receipt, $ip);
        return ['ok' => true, 'status' => 'archived', 'receipt' => $receipt];
    }

    private function listMeetings(array $args): array
    {
        $start  = trim((string) ($args['start_date'] ?? ''));
        $end    = trim((string) ($args['end_date'] ?? ''));
        $search = trim((string) ($args['search'] ?? ''));
        $limit  = max(1, min(50, (int) ($args['limit'] ?? 20)));

        $q = DB::table('events')->orderByDesc('event_date')->orderByDesc('time_start');
        if ($start !== '' && $end !== '') {
            $q->whereBetween('event_date', [$start, $end]);
        }
        if ($search !== '') {
            $q->where(fn($w) => $w->where('title', 'like', "%{$search}%")->orWhere('target_name', 'like', "%{$search}%")->orWhere('location', 'like', "%{$search}%"));
        }

        $rows = $q->limit($limit)->get(['id', 'title', 'event_date', 'time_start', 'meeting_mode', 'location', 'target_name', 'log_hasil'])->toArray();
        $lines = array_map(fn($r) => "- #{$r->id} {$r->event_date} {$r->time_start} | {$r->title} ({$r->meeting_mode})" . ($r->target_name ? " - {$r->target_name}" : ''), $rows);
        $receipt = "Ditemukan " . count($rows) . " jadwal meeting:\n" . implode("\n", $lines);

        return ['ok' => true, 'meetings' => $rows, 'receipt' => $receipt];
    }

    private function manageMeeting(array $args, string $ip): array
    {
        $action = strtolower(trim((string) ($args['action'] ?? 'create')));
        $id     = (int) ($args['id'] ?? 0);

        if ($action === 'create') {
            $title = trim((string) ($args['title'] ?? ''));
            if ($title === '') {
                return ['ok' => false, 'status' => 'error', 'receipt' => 'Judul meeting wajib diisi.'];
            }
            $mode = trim((string) ($args['meeting_mode'] ?? 'Online'));
            $loc  = trim((string) ($args['link_meeting'] ?? ($args['location'] ?? '')));
            $st   = trim((string) ($args['status'] ?? 'Scheduled')) ?: 'Scheduled';
            $newId = DB::table('events')->insertGetId([
                'title'        => $title,
                'detail'       => "[{$mode}] [{$st}] {$title}" . ($loc !== '' ? " | Lokasi: {$loc}" : ''),
                'event_date'   => trim((string) ($args['event_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
                'time_start'   => trim((string) ($args['time_start'] ?? '10:00')) ?: '10:00',
                'color'        => 'green',
                'meeting_type' => $st,
                'meeting_mode' => $mode,
                'target_name'  => trim((string) ($args['target_name'] ?? '')) ?: null,
                'location'     => $loc ?: null,
                'log_hasil'    => trim((string) ($args['log_hasil'] ?? '')) ?: null,
            ]);
            $row = (array) DB::table('events')->where('id', $newId)->first();
            $receipt = "Meeting dibuat: #{$newId} | {$title} ({$row['event_date']} {$row['time_start']}).";
            $this->audit('manage_meeting', 'create', 'events', (string) $newId, 'success', null, $row, $receipt, $ip);
            return ['ok' => true, 'status' => 'created', 'id' => $newId, 'receipt' => $receipt];
        }

        $existing = DB::table('events')->where('id', $id)->first();
        if (!$existing) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Meeting #{$id} tidak ditemukan."];
        }

        if ($action === 'delete') {
            DB::table('events')->where('id', $id)->delete();
            $receipt = "Meeting dihapus: #{$id} | {$existing->title}.";
            $this->audit('manage_meeting', 'delete', 'events', (string) $id, 'success', (array) $existing, null, $receipt, $ip);
            return ['ok' => true, 'status' => 'deleted', 'id' => $id, 'receipt' => $receipt];
        }

        $locUpd = isset($args['link_meeting']) ? trim((string) $args['link_meeting']) : (isset($args['location']) ? trim((string) $args['location']) : null);
        $updates = array_filter([
            'title'        => isset($args['title']) ? trim((string) $args['title']) : null,
            'event_date'   => isset($args['event_date']) ? trim((string) $args['event_date']) : null,
            'time_start'   => isset($args['time_start']) ? trim((string) $args['time_start']) : null,
            'meeting_type' => isset($args['status']) ? trim((string) $args['status']) : null,
            'meeting_mode' => isset($args['meeting_mode']) ? trim((string) $args['meeting_mode']) : null,
            'location'     => $locUpd,
            'target_name'  => isset($args['target_name']) ? trim((string) $args['target_name']) : null,
            'log_hasil'    => isset($args['log_hasil']) ? trim((string) $args['log_hasil']) : null,
        ], fn($v) => $v !== null);

        if (!empty($updates)) {
            DB::table('events')->where('id', $id)->update($updates);
        }
        $after = (array) DB::table('events')->where('id', $id)->first();
        $receipt = "Meeting diperbarui: #{$id} | {$after['title']} ({$after['event_date']} {$after['time_start']}).";
        $this->audit('manage_meeting', 'update', 'events', (string) $id, 'success', (array) $existing, $after, $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'id' => $id, 'receipt' => $receipt];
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
        if (!empty($args['party_name'])) {
            $updates[$payment ? 'company_name' : 'vendor'] = trim((string) $args['party_name']);
        }
        if (!empty($args['payment_type'])) {
            $updates[$payment ? 'payment_type' : 'category'] = trim((string) $args['payment_type']);
        }
        if ($payment && isset($args['invoice_no'])) {
            $updates['invoice_no'] = trim((string) $args['invoice_no']);
        }
        if (!empty($args['approval_status']) && in_array($args['approval_status'], ['approved', 'draft_pending_review'], true)) {
            $updates['approval_status'] = $args['approval_status'];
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

    private function resolveSocialTracker(Client $cl): array
    {
        $svcs = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $svcId = null;
        $svcType = 'Social Media';
        foreach ($svcs as $idx => $s) {
            $t = strtolower((string) ($s['type'] ?? ''));
            if (str_contains($t, 'social') || str_contains($t, 'content') || str_contains($t, 'sosmed')) {
                $svcId = (string) ($s['id'] ?? ('svc_' . $idx));
                $svcType = (string) ($s['type'] ?? 'Social Media');
                break;
            }
        }
        if ($svcId === null) {
            return ['found' => false];
        }

        $row = DB::table('client_service_trackers')
            ->where('client_id', $cl->client_id)
            ->where('service_id', $svcId)
            ->first();

        $data = $row && !empty($row->tracker_data)
            ? (json_decode($row->tracker_data, true) ?: [])
            : ['months' => [], 'contents' => [], 'target_quota' => 12];
        $data['contents'] = is_array($data['contents'] ?? null) ? $data['contents'] : [];

        return [
            'found'        => true,
            'service_id'   => $svcId,
            'service_type' => $svcType,
            'data'         => $data,
        ];
    }

    private function getContentCalendar(array $args): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $month = trim((string) ($args['month'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media / Content Creator."];
        }

        $items = $tr['data']['contents'];
        if ($month !== '') {
            $items = array_values(array_filter($items, fn ($c) => str_starts_with((string) ($c['publish_date'] ?? ''), $month)));
        }
        $pub = count(array_filter($items, fn ($c) => ($c['status'] ?? '') === 'Published'));
        $lines = array_map(function ($c) {
            $id = (string) ($c['id'] ?? '-');
            $t = (string) ($c['title'] ?? '-');
            $dt = (string) ($c['publish_date'] ?? '-');
            $st = (string) ($c['status'] ?? '-');
            $lu = is_array($c['live_urls'] ?? null) ? array_filter($c['live_urls']) : [];
            $luStr = $lu ? implode(', ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($lu), $lu)) : ((string) ($c['live_url'] ?? '') ?: 'no-link');
            return "- [{$id}] {$t} | {$dt} | {$st} | {$luStr}";
        }, $items);
        $receipt = "Content Calendar #{$cl->client_id} {$cl->company_name}: " . count($items) . " konten ({$pub} Published)."
            . ($lines ? "\n" . implode("\n", $lines) : '');

        return [
            'ok'      => true,
            'status'  => 'ok',
            'receipt' => $receipt,
            'data'    => ['target_quota' => (int) ($tr['data']['target_quota'] ?? 12), 'contents' => $items],
        ];
    }

    private function createContentPlan(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $items = is_array($args['items'] ?? null) ? $args['items'] : [];
        if (empty($items)) {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Daftar items konten tidak boleh kosong.'];
        }
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media / Content Creator."];
        }

        $data = $tr['data'];
        $added = 0;
        foreach ($items as $raw) {
            $title = trim((string) ($raw['title'] ?? ''));
            if ($title === '') continue;
            $lu = $this->extractLiveUrlsFromArgs($raw);
            $primaryUrl = trim((string) ($raw['live_url'] ?? ''));
            if ($primaryUrl === '') {
                foreach ($lu as $v) { if ($v !== '') { $primaryUrl = $v; break; } }
            }
            $data['contents'][] = [
                'id'            => 'cnt_' . uniqid(),
                'title'         => $title,
                'publish_date'  => trim((string) ($raw['publish_date'] ?? date('Y-m-d'))),
                'prod_date'     => trim((string) ($raw['prod_date'] ?? '')),
                'platform'      => trim((string) ($raw['platform'] ?? 'IG Reels')) ?: 'IG Reels',
                'pillar'        => trim((string) ($raw['pillar'] ?? 'Edukasi')) ?: 'Edukasi',
                'status'        => trim((string) ($raw['status'] ?? 'Ide')) ?: 'Ide',
                'pic'           => trim((string) ($raw['pic'] ?? '')),
                'script'        => trim((string) ($raw['script'] ?? '')),
                'caption'       => trim((string) ($raw['caption'] ?? '')),
                'asset_url'     => '',
                'cloud_file_id' => null,
                'live_url'      => $primaryUrl,
                'live_urls'     => $lu,
                'metrics'       => ['views' => 0, 'reach' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0, 'saves' => 0],
            ];
            $added++;
        }

        $quota = max(1, (int) ($data['target_quota'] ?? 12));
        $pub = count(array_filter($data['contents'], fn ($c) => ($c['status'] ?? '') === 'Published'));
        $pct = (int) min(100, round(($pub / $quota) * 100));

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'service_type' => mb_substr($tr['service_type'], 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP AI Planner',
                'updated_at'   => now(),
                'created_at'   => now(),
            ]
        );

        $receipt = "Berhasil menambahkan {$added} konten ke Content Calendar #{$cl->client_id} {$cl->company_name}.";
        $this->audit('create_content_plan', 'create', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['added' => $added], $receipt, $ip);
        return ['ok' => true, 'status' => 'created', 'added' => $added, 'receipt' => $receipt];
    }

    private function updateContentItem(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $key   = trim((string) ($args['title_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media."];
        }

        $data = $tr['data'];
        $foundIdx = null;
        foreach ($data['contents'] as $i => $c) {
            if (($c['id'] ?? '') === $key || stripos((string) ($c['title'] ?? ''), $key) !== false) {
                $foundIdx = $i;
                break;
            }
        }
        if ($foundIdx === null) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Konten '{$key}' tidak ditemukan di kalender {$cl->company_name}."];
        }

        foreach (['status', 'publish_date', 'caption', 'live_url'] as $fld) {
            if (isset($args[$fld])) {
                $data['contents'][$foundIdx][$fld] = trim((string) $args[$fld]);
            }
        }
        $existingLu = is_array($data['contents'][$foundIdx]['live_urls'] ?? null) ? $data['contents'][$foundIdx]['live_urls'] : [];
        $mergedLu = $this->extractLiveUrlsFromArgs($args, $existingLu);
        $data['contents'][$foundIdx]['live_urls'] = $mergedLu;
        if (empty($data['contents'][$foundIdx]['live_url'])) {
            foreach ($mergedLu as $v) {
                if ($v !== '') { $data['contents'][$foundIdx]['live_url'] = $v; break; }
            }
        }
        $m = is_array($data['contents'][$foundIdx]['metrics'] ?? null) ? $data['contents'][$foundIdx]['metrics'] : [];
        foreach (['views', 'reach', 'likes', 'comments', 'shares', 'saves'] as $mf) {
            if (isset($args[$mf])) {
                $m[$mf] = (int) $args[$mf];
            }
        }
        $data['contents'][$foundIdx]['metrics'] = $m;

        $quota = max(1, (int) ($data['target_quota'] ?? 12));
        $pub = count(array_filter($data['contents'], fn ($c) => ($c['status'] ?? '') === 'Published'));
        $pct = (int) min(100, round(($pub / $quota) * 100));

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'service_type' => mb_substr($tr['service_type'], 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP AI Planner',
                'updated_at'   => now(),
            ]
        );

        $tTitle = $data['contents'][$foundIdx]['title'] ?? $key;
        $receipt = "Konten '{$tTitle}' ({$cl->company_name}) diperbarui => Status: {$data['contents'][$foundIdx]['status']}.";
        $this->audit('update_content_item', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, $data['contents'][$foundIdx], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'receipt' => $receipt];
    }

    private function extractLiveUrlsFromArgs(array $input, array $existing = []): array
    {
        $out = [
            'youtube_shorts' => trim((string) ($existing['youtube_shorts'] ?? '')),
            'ig_reels'       => trim((string) ($existing['ig_reels'] ?? '')),
            'tiktok'         => trim((string) ($existing['tiktok'] ?? '')),
            'threads'        => trim((string) ($existing['threads'] ?? '')),
            'facebook'       => trim((string) ($existing['facebook'] ?? '')),
        ];
        $nested = is_array($input['live_urls'] ?? null) ? $input['live_urls'] : [];
        $aliases = [
            'youtube_shorts' => ['youtube_shorts', 'youtube_shorts_url', 'youtube_url'],
            'ig_reels'       => ['ig_reels', 'ig_reels_url', 'instagram_url'],
            'tiktok'         => ['tiktok', 'tiktok_url'],
            'threads'        => ['threads', 'threads_url'],
            'facebook'       => ['facebook', 'facebook_url'],
        ];
        foreach ($aliases as $pk => $keys) {
            if (isset($nested[$pk])) {
                $out[$pk] = trim((string) $nested[$pk]);
            }
            foreach ($keys as $ak) {
                if (isset($input[$ak])) {
                    $out[$pk] = trim((string) $input[$ak]);
                }
            }
        }
        return $out;
    }

    private function deleteContentItem(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $key   = trim((string) ($args['title_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media."];
        }

        $data = $tr['data'];
        $foundIdx = null;
        foreach ($data['contents'] as $i => $c) {
            if (($c['id'] ?? '') === $key || stripos((string) ($c['title'] ?? ''), $key) !== false) {
                $foundIdx = $i;
                break;
            }
        }
        if ($foundIdx === null) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Konten '{$key}' tidak ditemukan di kalender {$cl->company_name}."];
        }

        $removed = $data['contents'][$foundIdx];
        array_splice($data['contents'], $foundIdx, 1);

        $quota = max(1, (int) ($data['target_quota'] ?? 12));
        $pub = count(array_filter($data['contents'], fn ($c) => ($c['status'] ?? '') === 'Published'));
        $pct = (int) min(100, round(($pub / $quota) * 100));

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'service_type' => mb_substr($tr['service_type'], 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP AI Planner',
                'updated_at'   => now(),
            ]
        );

        $tTitle = $removed['title'] ?? $key;
        $receipt = "Konten '{$tTitle}' ({$cl->company_name}) berhasil dihapus dari Content Calendar.";
        $this->audit('delete_content_item', 'delete', 'client_service_trackers', (string) $cl->client_id, 'success', $removed, null, $receipt, $ip);
        return ['ok' => true, 'status' => 'deleted', 'receipt' => $receipt];
    }

    private function fetchContentMetrics(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $key   = trim((string) ($args['title_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media."];
        }

        $data = $tr['data'];
        $foundIdx = null;
        foreach ($data['contents'] as $i => $c) {
            if (($c['id'] ?? '') === $key || stripos((string) ($c['title'] ?? ''), $key) !== false) {
                $foundIdx = $i;
                break;
            }
        }
        if ($foundIdx === null) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Konten '{$key}' tidak ditemukan di kalender {$cl->company_name}."];
        }

        $item = $data['contents'][$foundIdx];
        $lu = is_array($item['live_urls'] ?? null) ? $item['live_urls'] : [];
        if (empty($lu) && !empty($item['live_url'])) {
            $lu = ['default' => (string) $item['live_url']];
        }
        $scraper = app(SocialMetricsScraperService::class);
        $pm = is_array($item['platform_metrics'] ?? null) ? $item['platform_metrics'] : [];
        $logs = [];
        foreach ($lu as $pk => $url) {
            $url = trim((string) $url);
            if ($url === '') continue;
            $res = $scraper->fetch($url);
            if (!empty($res['ok'])) {
                $pm[$pk] = [
                    'views'    => (int) ($res['views'] ?? 0),
                    'reach'    => (int) ($res['reach'] ?? 0),
                    'likes'    => (int) ($res['likes'] ?? 0),
                    'comments' => (int) ($res['comments'] ?? 0),
                    'shares'   => (int) ($res['shares'] ?? 0),
                    'saves'    => (int) ($res['saves'] ?? 0),
                ];
                $logs[$pk] = 'ok (' . $pm[$pk]['views'] . ' views)';
            } else {
                $logs[$pk] = (string) ($res['message'] ?? 'gagal');
            }
        }

        $totals = ['views' => 0, 'reach' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0, 'saves' => 0];
        foreach ($pm as $row) {
            if (!is_array($row)) continue;
            foreach ($totals as $tk => $_) {
                $totals[$tk] += (int) ($row[$tk] ?? 0);
            }
        }
        if (!empty($pm)) {
            $data['contents'][$foundIdx]['platform_metrics'] = $pm;
            $data['contents'][$foundIdx]['metrics'] = $totals;
        }

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP AI Planner',
                'updated_at'   => now(),
            ]
        );

        $tTitle = $item['title'] ?? $key;
        $receipt = "Tarik metrik '{$tTitle}': total {$totals['views']} views, {$totals['likes']} likes, {$totals['comments']} comments.";
        $this->audit('fetch_content_metrics', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['logs' => $logs, 'totals' => $totals], $receipt, $ip);
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['totals' => $totals, 'platform_logs' => $logs]];
    }

    private function manageSocialAccounts(array $args, string $ip): array
    {
        $query  = trim((string) ($args['company_name_or_id'] ?? ''));
        $action = strtolower(trim((string) ($args['action'] ?? 'get')));
        $plat   = strtolower(trim((string) ($args['platform'] ?? '')));
        $validPlats = ['instagram', 'tiktok', 'facebook', 'youtube', 'threads'];

        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media."];
        }

        $data = $tr['data'];
        $accs = is_array($data['social_accounts'] ?? null) ? $data['social_accounts'] : [];

        if ($action === 'get') {
            return [
                'ok'      => true,
                'status'  => 'ok',
                'receipt' => "Akses login sosmed #{$cl->client_id} {$cl->company_name} berhasil diambil.",
                'data'    => ['social_accounts' => $accs],
            ];
        }

        if (!in_array($plat, $validPlats, true)) {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Platform wajib diisi: instagram, tiktok, facebook, youtube, atau threads.'];
        }

        if ($action === 'delete') {
            unset($accs[$plat]);
            $verb = 'dihapus';
        } else {
            $cur = is_array($accs[$plat] ?? null) ? $accs[$plat] : ['username' => '', 'password' => '', 'url' => ''];
            foreach (['username', 'password', 'url'] as $f) {
                if (isset($args[$f])) $cur[$f] = trim((string) $args[$f]);
            }
            $accs[$plat] = $cur;
            $verb = 'disimpan';
        }

        $data['social_accounts'] = $accs;
        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP AI Planner',
                'updated_at'   => now(),
            ]
        );

        $receipt = "Akses login {$plat} ({$cl->company_name}) berhasil {$verb}.";
        $this->audit('manage_social_accounts', $action === 'delete' ? 'delete' : 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['platform' => $plat], $receipt, $ip);
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['social_accounts' => $accs]];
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

    private function updateInvoice(array $args, string $ip): array
    {
        $q = trim((string) ($args['inv_no_or_id'] ?? ''));
        $inv = Invoice::where('id', $q)->orWhere('inv_no', $q)->first();
        if (!$inv) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Invoice '{$q}' tidak ditemukan."];
        }

        $old = $inv->toArray();
        $updates = [];
        if (isset($args['status']) && trim((string) $args['status']) !== '') {
            $updates['status'] = trim((string) $args['status']);
        }
        if (isset($args['service_label']) && trim((string) $args['service_label']) !== '') {
            $updates['service_label'] = trim((string) $args['service_label']);
        }
        if (isset($args['due_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $args['due_date']))) {
            $updates['due_date'] = trim((string) $args['due_date']);
        }

        $items = json_decode((string) ($inv->items_json ?? '[]'), true);
        if (!is_array($items)) $items = [];
        $itemsDirty = false;

        if (isset($args['amount'])) {
            $amount = max(0, (float) $args['amount']);
            if ($amount <= 0) {
                return ['ok' => false, 'status' => 'error', 'receipt' => 'Nominal invoice harus > 0.'];
            }
            $updates['subtotal'] = $amount;
            $updates['total']    = $amount + (float) ($inv->ppn ?? 0) - (float) ($inv->pph ?? 0);
            if (count($items) <= 1) {
                $first = $items[0] ?? ['desc' => $updates['service_label'] ?? $inv->service_label, 'subs' => '', 'qty' => 1];
                $first['qty'] = 1;
                $first['price'] = $amount;
                $items = [$first];
                $itemsDirty = true;
            }
        }
        if (isset($args['service_label']) && isset($items[0])) {
            $items[0]['desc'] = trim((string) $args['service_label']);
            $itemsDirty = true;
        }
        if (isset($args['description'])) {
            if (empty($items)) {
                $items = [['desc' => $updates['service_label'] ?? $inv->service_label, 'subs' => '', 'qty' => 1, 'price' => (float) ($updates['subtotal'] ?? $inv->subtotal)]];
            }
            $items[0]['subs'] = trim((string) $args['description']);
            $itemsDirty = true;
        }
        if ($itemsDirty) {
            $updates['items_json'] = json_encode($items, JSON_UNESCAPED_UNICODE);
        }

        if (!empty($updates)) {
            $inv->update($updates);
        }

        $receipt = "Invoice {$inv->inv_no} ({$inv->client_name}) diperbarui => Total: Rp " . number_format((float) $inv->total, 0, ',', '.') . " | Status: {$inv->status} | Due: {$inv->due_date}.";
        $this->audit('update_invoice', 'update', 'invoices', (string) $inv->id, 'success', $old, $updates, $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'invoice_id' => $inv->id, 'inv_no' => $inv->inv_no, 'receipt' => $receipt, 'data' => $inv->fresh()->toArray()];
    }

    private function buildPublicReportUrl(Client $cl, array $service, string $token): string
    {
        $baseUrl = rtrim((string) env('REPORT_BASE_URL', 'https://report.hvmdigital.id'), '/');
        $companySlug = \Illuminate\Support\Str::slug((string) ($cl->company_name ?: 'client'), '') ?: 'client';
        $serviceSlug = \Illuminate\Support\Str::slug((string) ($service['type'] ?? $service['name'] ?? 'service')) ?: 'service';
        return $baseUrl . '/' . $companySlug . '/' . $serviceSlug . '/' . $token;
    }

    private function findExistingPublicReportUrl(Client $cl, array $service, string $svcId): string
    {
        if ($svcId === '' || !\Illuminate\Support\Facades\Schema::hasTable('public_report_links')) {
            return '';
        }
        $row = DB::table('public_report_links')
            ->where('client_id', $cl->client_id)
            ->where('service_id', $svcId)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();
        return $row ? $this->buildPublicReportUrl($cl, $service, (string) $row->token) : '';
    }

    private function ensurePublicReportUrl(Client $cl, array $service, string $svcId): string
    {
        if ($svcId === '' || !\Illuminate\Support\Facades\Schema::hasTable('public_report_links')) {
            return '';
        }
        $existing = DB::table('public_report_links')
            ->where('client_id', $cl->client_id)
            ->where('service_id', $svcId)
            ->orderByDesc('id')
            ->first();
        if ($existing) {
            if (empty($existing->is_active)) {
                DB::table('public_report_links')->where('id', $existing->id)->update([
                    'is_active'  => true,
                    'updated_at' => now(),
                ]);
            }
            return $this->buildPublicReportUrl($cl, $service, (string) $existing->token);
        }
        $token = bin2hex(random_bytes(8));
        DB::table('public_report_links')->insert([
            'token'      => $token,
            'client_id'  => $cl->client_id,
            'service_id' => $svcId,
            'is_active'  => true,
            'created_by' => 'MCP',
            'view_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $this->buildPublicReportUrl($cl, $service, $token);
    }

    private function triggerPdfReport(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $svcFilter = mb_strtolower(trim((string) ($args['service_name_or_type'] ?? '')));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            $receipt = $match['status'] === 'ambiguous'
                ? 'Ditemukan beberapa client mirip: ' . implode(', ', array_map(fn($c) => "#{$c['client_id']} {$c['company_name']}", $match['candidates']))
                : "Client '{$query}' tidak ditemukan.";
            return ['ok' => false, 'status' => $match['status'], 'receipt' => $receipt];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        if (empty($services)) {
            return ['ok' => false, 'status' => 'no_service', 'receipt' => "Client #{$cl->client_id} {$cl->company_name} belum memiliki layanan aktif."];
        }

        $reports = [];
        $matchedSvc = null;
        $matchedIdx = 0;
        foreach ($services as $idx => $s) {
            $svcId = (string) ($s['id'] ?? ('svc_' . $idx));
            $label = strtolower(trim((string) (($s['type'] ?? '') . ' ' . ($s['name'] ?? ''))));
            if ($svcFilter !== '' && str_contains($label, $svcFilter)) {
                $matchedSvc = $s;
                $matchedIdx = $idx;
            }
            $reports[] = [
                'service_id'   => $svcId,
                'service_name' => (string) ($s['name'] ?? ($s['type'] ?? 'Layanan')),
                'service_type' => (string) ($s['type'] ?? 'Service'),
                'public_url'   => $this->ensurePublicReportUrl($cl, $s, $svcId),
            ];
        }

        if ($matchedSvc === null) {
            $matchedSvc = $services[0];
            $matchedIdx = 0;
        }
        $primaryUrl = $reports[$matchedIdx]['public_url'] ?? '';
        $receiptLines = array_map(fn($r) => "- {$r['service_name']}: {$r['public_url']}", $reports);
        $receipt = "Link Report Publik siap diakses: #{$cl->client_id} | {$cl->company_name}\n" . implode("\n", $receiptLines);
        $this->audit('trigger_pdf_report', 'report', 'clients', (string) $cl->client_id, 'success', null, ['url' => $primaryUrl], $receipt, $ip);
        return [
            'ok'         => true,
            'status'     => 'ready',
            'url'        => $primaryUrl,
            'public_url' => $primaryUrl,
            'reports'    => $reports,
            'receipt'    => $receipt,
        ];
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

    private function updateSeoVisitors(array $args, string $ip): array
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
        $seoSvc = null;
        foreach ($services as $idx => $s) {
            if (str_contains(strtolower((string) ($s['type'] ?? '')), 'seo')) {
                $seoSvc = $s;
                if (empty($seoSvc['id'])) $seoSvc['id'] = 'svc_' . $idx;
                break;
            }
        }
        if (!$seoSvc) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} tidak memiliki layanan SEO aktif."];
        }

        $svcId = (string) $seoSvc['id'];
        $row = DB::table('client_service_trackers')->where('client_id', $cl->client_id)->where('service_id', $svcId)->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];

        $mode = ($args['mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge';
        $existing = ($mode === 'merge' && is_array($data['visitors'] ?? null)) ? $data['visitors'] : [];
        $byKey = [];
        foreach ($existing as $ex) {
            $lbl = trim((string) ($ex['label'] ?? ''));
            if ($lbl !== '') {
                $byKey[strtolower($lbl)] = ['label' => $lbl, 'count' => max(0, (int) ($ex['count'] ?? 0))];
            }
        }

        $incoming = is_array($args['visitors'] ?? null) ? $args['visitors'] : [];
        $updatedCount = 0;
        foreach ($incoming as $v) {
            $lbl = trim((string) ($v['label'] ?? ''));
            if ($lbl === '') continue;
            $byKey[strtolower($lbl)] = ['label' => $lbl, 'count' => max(0, (int) ($v['count'] ?? 0))];
            $updatedCount++;
        }

        if ($updatedCount === 0) {
            return ['ok' => false, 'status' => 'error', 'receipt' => 'Data visitors kosong atau label bulan tidak valid.'];
        }

        $data['visitors'] = array_values($byKey);
        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $svcId],
            [
                'service_type' => mb_substr((string) ($seoSvc['type'] ?? 'SEO'), 0, 80),
                'progress_pct' => (int) ($row->progress_pct ?? 0),
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP Visitor Sync',
                'updated_at'   => now(),
                'created_at'   => $row->created_at ?? now(),
            ]
        );

        $receipt = "Data visitor SEO #{$cl->client_id} {$cl->company_name} berhasil diperbarui ({$updatedCount} bulan, total " . count($data['visitors']) . " bulan tercatat).";
        $this->audit('update_seo_visitors', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['visitors_count' => count($data['visitors'])], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'visitors' => $data['visitors'], 'receipt' => $receipt];
    }

    private function matchKeywordIndex(array $keywords, string $source): ?int
    {
        $clean = trim((string) preg_replace('#^https?://[^/]+#i', '', $source));
        $clean = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', ' ', $clean)));
        if ($clean === '') return null;

        $srcTokens = array_values(array_filter(explode(' ', $clean), fn($t) => strlen($t) >= 2));
        $bestIdx = null;
        $bestScore = 0;

        foreach ($keywords as $idx => $kwObj) {
            $kw = strtolower(trim((string) ($kwObj['keyword'] ?? '')));
            if ($kw === '') continue;
            if ($kw === $clean) return $idx;
            $score = 0;
            if (str_contains($kw, $clean) || str_contains($clean, $kw)) {
                $score += 50;
            }
            $kwTokens = array_values(array_filter(explode(' ', (string) preg_replace('/[^a-z0-9]+/i', ' ', $kw)), fn($t) => strlen($t) >= 2));
            $overlap = count(array_intersect($srcTokens, $kwTokens));
            $score += $overlap * 10;
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $idx;
            }
        }

        return $bestScore >= 10 ? $bestIdx : null;
    }

    private function updateSeoLeadsAndDevices(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $seoSvc = null;
        foreach ($services as $idx => $s) {
            if (str_contains(strtolower((string) ($s['type'] ?? '')), 'seo')) {
                $seoSvc = $s;
                if (empty($seoSvc['id'])) $seoSvc['id'] = 'svc_' . $idx;
                break;
            }
        }
        if (!$seoSvc) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} tidak memiliki layanan SEO aktif."];
        }

        $svcId = (string) $seoSvc['id'];
        $row = DB::table('client_service_trackers')->where('client_id', $cl->client_id)->where('service_id', $svcId)->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $keywords = is_array($data['keywords'] ?? null) ? $data['keywords'] : [];

        $matchedLeads = 0;
        $matchedMap = [];
        foreach ((array) ($args['leads_by_source'] ?? []) as $ls) {
            $src = trim((string) ($ls['source'] ?? ''));
            $cnt = max(0, (int) ($ls['leads'] ?? 0));
            if ($src === '') continue;
            $kIdx = $this->matchKeywordIndex($keywords, $src);
            if ($kIdx !== null) {
                $keywords[$kIdx]['leads'] = $cnt;
                $matchedLeads += $cnt;
                $matchedMap[] = $keywords[$kIdx]['keyword'] . ': ' . $cnt;
            }
        }
        $data['keywords'] = $keywords;

        if (is_array($args['devices'] ?? null)) {
            $data['devices'] = [
                'mobile'  => max(0, (float) ($args['devices']['mobile'] ?? 0)),
                'desktop' => max(0, (float) ($args['devices']['desktop'] ?? 0)),
                'tablet'  => max(0, (float) ($args['devices']['tablet'] ?? 0)),
            ];
        }

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $svcId],
            [
                'service_type' => mb_substr((string) ($seoSvc['type'] ?? 'SEO'), 0, 80),
                'progress_pct' => (int) ($row->progress_pct ?? 0),
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP Analytics Sync',
                'updated_at'   => now(),
                'created_at'   => $row->created_at ?? now(),
            ]
        );

        $receipt = "Data Leads & Device SEO #{$cl->client_id} {$cl->company_name} diperbarui"
            . ($matchedMap ? ' (' . implode(', ', $matchedMap) . ')' : '') . '.';
        $this->audit('update_seo_leads_and_devices', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['matched' => $matchedMap], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'matched_leads' => $matchedLeads, 'matched' => $matchedMap, 'receipt' => $receipt];
    }

    private function updateAdsReport(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }

        $cl = $match['client'];
        $services = json_decode((string) ($cl->services_data ?? '[]'), true) ?: [];
        $adsSvc = null;
        foreach ($services as $idx => $s) {
            $low = strtolower((string) ($s['type'] ?? ''));
            if (str_contains($low, 'ads') || str_contains($low, 'perform')) {
                $adsSvc = $s;
                if (empty($adsSvc['id'])) $adsSvc['id'] = 'svc_' . $idx;
                break;
            }
        }
        if (!$adsSvc) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} tidak memiliki layanan Ads aktif."];
        }

        $svcId = (string) $adsSvc['id'];
        $row = DB::table('client_service_trackers')->where('client_id', $cl->client_id)->where('service_id', $svcId)->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];

        if (is_array($args['ads_platforms'] ?? null)) {
            $validPlats = ['google_ads', 'meta_ads', 'tiktok_ads', 'youtube_ads', 'linkedin_ads'];
            $chosen = array_values(array_intersect($validPlats, array_map('strval', $args['ads_platforms'])));
            if ($chosen) $data['ads_platforms'] = $chosen;
        }
        if (is_array($args['summary'] ?? null)) {
            $s = $args['summary'];
            $data['ads_summary'] = [
                'spend'       => max(0, (float) ($s['spend'] ?? ($data['ads_summary']['spend'] ?? 0))),
                'impressions' => max(0, (int) ($s['impressions'] ?? ($data['ads_summary']['impressions'] ?? 0))),
                'clicks'      => max(0, (int) ($s['clicks'] ?? ($data['ads_summary']['clicks'] ?? 0))),
                'ctr'         => isset($s['ctr']) ? (float) $s['ctr'] : ($data['ads_summary']['ctr'] ?? ''),
                'avg_cpc'     => isset($s['avg_cpc']) ? (float) $s['avg_cpc'] : ($data['ads_summary']['avg_cpc'] ?? ''),
                'leads'       => max(0, (int) ($s['leads'] ?? ($data['ads_summary']['leads'] ?? 0))),
            ];
        }

        if (is_array($args['devices'] ?? null)) {
            $data['devices'] = [
                'mobile'  => max(0, (float) ($args['devices']['mobile'] ?? 0)),
                'desktop' => max(0, (float) ($args['devices']['desktop'] ?? 0)),
                'tablet'  => max(0, (float) ($args['devices']['tablet'] ?? 0)),
            ];
        }

        if (is_array($args['keywords'] ?? null)) {
            $kwList = [];
            foreach ($args['keywords'] as $kw) {
                $name = trim((string) ($kw['keyword'] ?? ''));
                if ($name === '') continue;
                $kwList[] = [
                    'keyword'     => $name,
                    'clicks'      => max(0, (int) ($kw['clicks'] ?? 0)),
                    'impressions' => max(0, (int) ($kw['impressions'] ?? 0)),
                    'ctr'         => isset($kw['ctr']) ? (float) $kw['ctr'] : '',
                    'avg_cpc'     => isset($kw['avg_cpc']) ? (float) $kw['avg_cpc'] : '',
                    'spend'       => max(0, (float) ($kw['spend'] ?? 0)),
                    'leads'       => max(0, (int) ($kw['leads'] ?? 0)),
                ];
            }
            $data['ads_keywords'] = $kwList;
        }

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $svcId],
            [
                'service_type' => mb_substr((string) ($adsSvc['type'] ?? 'Google Ads'), 0, 80),
                'progress_pct' => max(10, (int) ($row->progress_pct ?? 100)),
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP Ads Sync',
                'updated_at'   => now(),
                'created_at'   => $row->created_at ?? now(),
            ]
        );

        $kwCnt = count((array) ($data['ads_keywords'] ?? []));
        $leadsTot = (int) ($data['ads_summary']['leads'] ?? 0);
        $receipt = "Report Ads #{$cl->client_id} {$cl->company_name} diperbarui ({$kwCnt} keyword, {$leadsTot} leads).";
        $this->audit('update_ads_report', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['keywords' => $kwCnt, 'leads' => $leadsTot], $receipt, $ip);
        return ['ok' => true, 'status' => 'updated', 'keywords_count' => $kwCnt, 'leads' => $leadsTot, 'receipt' => $receipt];
    }

    private function bulkFetchMetrics(array $args, string $ip): array
    {
        $query = trim((string) ($args['company_name_or_id'] ?? ''));
        $month = trim((string) ($args['month'] ?? ''));
        $match = $this->fuzzyFindClient($query);
        if ($match['status'] !== 'matched') {
            return ['ok' => false, 'status' => $match['status'], 'receipt' => "Client '{$query}' tidak ditemukan atau ambigu."];
        }
        $cl = $match['client'];
        $tr = $this->resolveSocialTracker($cl);
        if (!$tr['found']) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Client {$cl->company_name} belum memiliki layanan Social Media."];
        }

        $data = $tr['data'];
        $scraper = app(SocialMetricsScraperService::class);
        $updatedItems = 0;
        $okLinks = 0;
        $failLinks = 0;

        foreach ($data['contents'] as $idx => $item) {
            if ($month !== '' && !str_starts_with((string) ($item['publish_date'] ?? ''), $month)) {
                continue;
            }
            $lu = is_array($item['live_urls'] ?? null) ? array_filter($item['live_urls']) : [];
            if (empty($lu) && !empty($item['live_url'])) {
                $lu = ['default' => (string) $item['live_url']];
            }
            if (empty($lu)) continue;

            $pm = is_array($item['platform_metrics'] ?? null) ? $item['platform_metrics'] : [];
            $changed = false;
            foreach ($lu as $pk => $url) {
                $url = trim((string) $url);
                if ($url === '') continue;
                $res = $scraper->fetch($url);
                if (!empty($res['ok'])) {
                    $pm[$pk] = [
                        'views'    => (int) ($res['views'] ?? ($pm[$pk]['views'] ?? 0)),
                        'reach'    => (int) ($res['reach'] ?? ($pm[$pk]['reach'] ?? 0)),
                        'likes'    => (int) ($res['likes'] ?? ($pm[$pk]['likes'] ?? 0)),
                        'comments' => (int) ($res['comments'] ?? ($pm[$pk]['comments'] ?? 0)),
                        'shares'   => (int) ($res['shares'] ?? ($pm[$pk]['shares'] ?? 0)),
                        'saves'    => (int) ($res['saves'] ?? ($pm[$pk]['saves'] ?? 0)),
                    ];
                    $changed = true;
                    $okLinks++;
                } else {
                    $failLinks++;
                }
            }
            if ($changed) {
                $totals = ['views' => 0, 'reach' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0, 'saves' => 0];
                foreach ($pm as $row) {
                    if (!is_array($row)) continue;
                    foreach ($totals as $tk => $_) $totals[$tk] += (int) ($row[$tk] ?? 0);
                }
                $data['contents'][$idx]['platform_metrics'] = $pm;
                $data['contents'][$idx]['metrics'] = $totals;
                $updatedItems++;
            }
        }

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $cl->client_id, 'service_id' => $tr['service_id']],
            [
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => 'MCP Bulk Fetch',
                'updated_at'   => now(),
            ]
        );

        $receipt = "Bulk fetch {$cl->company_name}" . ($month !== '' ? " ({$month})" : '') . ": {$updatedItems} konten diperbarui ({$okLinks} link sukses, {$failLinks} gagal/dilewati).";
        $this->audit('bulk_fetch_metrics', 'update', 'client_service_trackers', (string) $cl->client_id, 'success', null, ['updated_items' => $updatedItems, 'ok_links' => $okLinks], $receipt, $ip);
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['updated_items' => $updatedItems, 'ok_links' => $okLinks, 'fail_links' => $failLinks]];
    }

    private function listOverdueInvoices(array $args): array
    {
        $daysAhead = max(0, min(30, (int) ($args['days_ahead'] ?? 3)));
        $limit = max(1, min(50, (int) ($args['limit'] ?? 30)));
        $cutoff = date('Y-m-d', strtotime("+{$daysAhead} days"));
        $today = date('Y-m-d');

        $rows = Invoice::whereNotIn('status', ['Lunas', 'Paid'])
            ->whereNotNull('due_date')
            ->where('due_date', '<=', $cutoff)
            ->orderBy('due_date')
            ->limit($limit)
            ->get()
            ->map(function ($inv) use ($today) {
                $diff = (int) round((strtotime((string) $inv->due_date) - strtotime($today)) / 86400);
                $badge = $diff < 0 ? ('Overdue ' . abs($diff) . ' hari') : ($diff === 0 ? 'Jatuh tempo hari ini' : "H-{$diff}");
                $nom = 'Rp ' . number_format((float) $inv->total, 0, ',', '.');
                $wa = '';
                if (!empty($inv->client_ref_id)) {
                    $c = Client::where('client_id', $inv->client_ref_id)->first(['whatsapp', 'phone', 'pic_name']);
                    if ($c) $wa = $c->whatsapp ?: $c->phone ?: '';
                }
                $tpl = "Halo {$inv->client_name}, izin mengingatkan tagihan invoice *{$inv->inv_no}* ({$inv->service_label}) sebesar *{$nom}* dengan jatuh tempo *{$inv->due_date}* ({$badge}). Terima kasih.";
                return [
                    'id'          => $inv->id,
                    'inv_no'      => $inv->inv_no,
                    'client_name' => $inv->client_name,
                    'service'     => $inv->service_label,
                    'total'       => (float) $inv->total,
                    'status'      => $inv->status,
                    'due_date'    => $inv->due_date,
                    'urgency'     => $badge,
                    'whatsapp'    => $wa,
                    'wa_template' => $tpl,
                ];
            })->toArray();

        $lines = array_map(fn($r) => "- {$r['inv_no']} | {$r['client_name']} | Rp " . number_format($r['total'], 0, ',', '.') . " | {$r['urgency']}", $rows);
        $receipt = "Tagihan H-{$daysAhead} / Jatuh Tempo / Overdue (" . count($rows) . "):\n" . ($lines ? implode("\n", $lines) : 'Tidak ada tagihan mendesak.');
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['invoices' => $rows]];
    }

    private function sendInvoiceWaReminder(array $args, string $ip): array
    {
        $q = trim((string) ($args['inv_no_or_id'] ?? ''));
        $inv = Invoice::where('id', $q)->orWhere('inv_no', $q)->first();
        if (!$inv) {
            return ['ok' => false, 'status' => 'not_found', 'receipt' => "Invoice '{$q}' tidak ditemukan."];
        }
        $res = app(WhatsAppCloudService::class)->sendInvoiceReminder($inv, 'mcp-' . date('Y-m-d'));
        $this->audit('send_invoice_wa_reminder', 'send', 'invoices', (string) $inv->id, !empty($res['ok']) ? 'success' : 'failed', null, ['to' => $res['to'] ?? ''], (string) $res['message'], $ip);
        return ['ok' => !empty($res['ok']), 'status' => !empty($res['ok']) ? 'sent' : 'error', 'receipt' => (string) $res['message']];
    }

    private function getAuditLogs(array $args): array
    {
        $tool   = trim((string) ($args['tool_name'] ?? ''));
        $target = trim((string) ($args['target_id'] ?? ''));
        $limit  = max(1, min(50, (int) ($args['limit'] ?? 25)));

        $q = McpAuditLog::orderByDesc('id');
        if ($tool !== '') $q->where('tool_name', $tool);
        if ($target !== '') $q->where('target_id', $target);
        $logs = $q->limit($limit)->get(['id', 'tool_name', 'action_type', 'target_table', 'target_id', 'status', 'old_value', 'new_value', 'receipt_text', 'client_ip', 'created_at'])->toArray();

        $lines = array_map(fn($l) => '- [' . ($l['created_at'] ?? '-') . '] ' . ($l['tool_name'] ?? '-') . ' (' . ($l['target_id'] ?? '-') . '): ' . ($l['receipt_text'] ?? '-'), $logs);
        $receipt = "Audit Logs (" . count($logs) . "):\n" . ($lines ? implode("\n", $lines) : 'Belum ada riwayat.');
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['logs' => $logs]];
    }

    private function manageRecurringExpenses(array $args, string $ip): array
    {
        $action = strtolower(trim((string) ($args['action'] ?? 'list')));
        $raw = DB::table('ai_settings')->where('setting_key', 'recurring_expenses_json')->value('setting_value');
        $items = $raw ? (json_decode((string) $raw, true) ?: []) : [];
        if (!is_array($items)) $items = [];

        if ($action === 'list') {
            $tot = array_sum(array_map(fn($x) => ($x['status'] ?? 'Active') === 'Active' ? (float) ($x['amount'] ?? 0) : 0, $items));
            $lines = array_map(fn($x) => "- [{$x['id']}] {$x['name']} ({$x['category']}) | Rp " . number_format((float) $x['amount'], 0, ',', '.') . " | Tgl {$x['billing_day']} | {$x['status']}", $items);
            $receipt = "Pengeluaran Rutin Bulanan (" . count($items) . " item, Total Aktif: Rp " . number_format($tot, 0, ',', '.') . "):\n" . ($lines ? implode("\n", $lines) : 'Belum ada catatan.');
            return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['monthly_total' => $tot, 'items' => $items]];
        }

        $id = trim((string) ($args['id'] ?? ''));
        if ($action === 'add') {
            $name = trim((string) ($args['name'] ?? ''));
            $amt  = max(0, (float) ($args['amount'] ?? 0));
            if ($name === '' || $amt <= 0) return ['ok' => false, 'status' => 'error', 'receipt' => 'Nama dan nominal (> 0) wajib diisi.'];
            $items[] = [
                'id'          => 'rec_' . substr(md5(uniqid('', true)), 0, 8),
                'name'        => $name,
                'category'    => trim((string) ($args['category'] ?? 'Operasional')) ?: 'Operasional',
                'amount'      => $amt,
                'billing_day' => max(1, min(31, (int) ($args['billing_day'] ?? 1))),
                'status'      => trim((string) ($args['status'] ?? 'Active')) ?: 'Active',
                'notes'       => trim((string) ($args['notes'] ?? '')),
            ];
            $verb = 'ditambahkan';
        } else {
            $foundIdx = null;
            foreach ($items as $i => $x) {
                if ((string) ($x['id'] ?? '') === $id || ($id === '' && !empty($args['name']) && stripos((string) ($x['name'] ?? ''), (string) $args['name']) !== false)) {
                    $foundIdx = $i;
                    break;
                }
            }
            if ($foundIdx === null) return ['ok' => false, 'status' => 'not_found', 'receipt' => "Item pengeluaran rutin '{$id}' tidak ditemukan."];
            if ($action === 'delete') {
                array_splice($items, $foundIdx, 1);
                $verb = 'dihapus';
            } else {
                foreach (['name', 'category', 'status', 'notes'] as $f) {
                    if (isset($args[$f])) $items[$foundIdx][$f] = trim((string) $args[$f]);
                }
                if (isset($args['amount'])) $items[$foundIdx]['amount'] = max(0, (float) $args['amount']);
                if (isset($args['billing_day'])) $items[$foundIdx]['billing_day'] = max(1, min(31, (int) $args['billing_day']));
                $verb = 'diperbarui';
            }
        }

        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'recurring_expenses_json'],
            ['setting_value' => json_encode(array_values($items), JSON_UNESCAPED_UNICODE)]
        );
        $tot = array_sum(array_map(fn($x) => ($x['status'] ?? 'Active') === 'Active' ? (float) ($x['amount'] ?? 0) : 0, $items));
        $receipt = "Pengeluaran rutin berhasil {$verb}. Total aktif bulanan: Rp " . number_format($tot, 0, ',', '.') . '.';
        $this->audit('manage_recurring_expenses', $action === 'delete' ? 'delete' : 'update', 'ai_settings', 'recurring_expenses_json', 'success', null, ['monthly_total' => $tot], $receipt, $ip);
        return ['ok' => true, 'status' => 'ok', 'receipt' => $receipt, 'data' => ['monthly_total' => $tot, 'items' => $items]];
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

        if ($status === 'success' && in_array(strtolower($action), ['create', 'update', 'delete', 'archive'], true)) {
            $modMap = [
                'payments'                => 'Payment In',
                'spendings'               => 'Payment Expense',
                'clients'                 => 'Client',
                'events'                  => 'Meeting',
                'invoices'                => 'Invoice',
                'client_service_trackers' => 'Tracker',
            ];
            $tKey = strtolower((string) $table);
            if (isset($modMap[$tKey])) {
                $actLabel = match (strtolower($action)) {
                    'create'  => 'menambah',
                    'delete'  => 'menghapus',
                    'archive' => 'mengarsipkan',
                    default   => 'mengedit',
                };
                SuperAdminNotifier::notify(
                    'MCP AI Agent',
                    'MCP ' . $modMap[$tKey],
                    $actLabel,
                    mb_substr(trim(preg_replace('/\s+/', ' ', $receipt)), 0, 180),
                    $targetId,
                    $old,
                    $new,
                    false
                );
            }
        }
    }
}
