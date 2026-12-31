<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $search  = trim((string) $request->query('q', ''));
        $status  = trim((string) $request->query('status', ''));
        $picFilter = trim((string) $request->query('pic', ''));

        $allowedIds = Team::allowedClientIdsForSession($request);

        $q = Client::query();
        if ($allowedIds !== null) {
            if (empty($allowedIds)) {
                $q->whereRaw('1 = 0');
            } else {
                $q->whereIn('client_id', $allowedIds);
            }
        }
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('company_name', 'like', "%$search%")
                    ->orWhere('pic_name', 'like', "%$search%")
                    ->orWhere('pic_team', 'like', "%$search%")
                    ->orWhere('city', 'like', "%$search%")
                    ->orWhere('client_id', 'like', "%$search%")
                    ->orWhere('contract_type', 'like', "%$search%");
            });
        }
        if ($status !== '') {
            $q->where('status', $status);
        }
        if ($picFilter !== '') {
            $q->where('pic_team', $picFilter);
        }

        $clients = $q->orderByDesc('created_at')->get();

        $baseStats = Client::query();
        if ($allowedIds !== null) {
            if (empty($allowedIds)) {
                $baseStats->whereRaw('1 = 0');
            } else {
                $baseStats->whereIn('client_id', $allowedIds);
            }
        }

        $totalClients     = (clone $baseStats)->count();
        $activeClients    = (clone $baseStats)->where('status', 'Active')->count();
        $expiringSoon     = (clone $baseStats)->where('status', 'Active')
            ->whereNotNull('contract_end')
            ->where('contract_end', '!=', '0000-00-00')
            ->whereBetween('contract_end', [date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))])
            ->count();
        $suspendedClients = (clone $baseStats)->where('status', '!=', 'Active')->count();

        if ($isSuper) {
            foreach ($clients as $c) {
                $c->display_id = $c->client_id;
            }
            $maxId  = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
            $autoId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            // Non-super_admin sees local sequential display IDs (0001, 0002, ...) so real total client count never leaks
            $visAsc = $clients->sortBy('client_id')->values();
            $displayMap = [];
            foreach ($visAsc as $idx => $vc) {
                $displayMap[$vc->client_id] = str_pad($idx + 1, 4, '0', STR_PAD_LEFT);
            }
            foreach ($clients as $c) {
                $c->display_id = $displayMap[$c->client_id] ?? '0001';
            }
            $autoId = str_pad($totalClients + 1, 4, '0', STR_PAD_LEFT);
        }

        $prospectOpts = [];
        if (Schema::hasTable('prospects')) {
            Team::ensureVisibilityScopeColumn();
            $pq = DB::table('prospects')->where('status', 'Deal');
            if (!$isSuper) {
                $pq->where(function ($sub) use ($request) {
                    $sub->where('visibility_scope', 'shared')
                        ->orWhere('pic_team', (string) $request->session()->get('admin', ''));
                });
            }
            $prospectOpts = $pq->orderByDesc('id')
                ->get(['id', 'company_name', 'pic', 'jabatan', 'wa', 'alamat', 'domain'])
                ->toArray();
        }

        $teams = Schema::hasTable('teams')
            ? Team::when(!$isSuper, fn ($q) => $q->where('team_id', '!=', '0001'))
                ->orderBy('name')->get(['team_id', 'name', 'position'])
            : collect();

        return view('clients.index', compact(
            'clients', 'search', 'status', 'picFilter', 'isSuper',
            'totalClients', 'activeClients', 'expiringSoon', 'suspendedClients',
            'autoId', 'prospectOpts', 'teams'
        ));
    }

    public function detailPage(Request $request, string $id): View
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        $detail = $this->buildClientDetailData($request, $id);
        $detail['isSuper'] = $request->session()->get('role') === 'super_admin';
        $detail['teams'] = Team::when(!$detail['isSuper'], fn ($q) => $q->where('team_id', '!=', '0001'))
            ->orderBy('name')->pluck('name')->all();
        $picName = trim((string) ($detail['data']->pic_team ?? ''));
        $photo = $picName !== '' ? Team::where('name', $picName)->value('photo') : null;
        $detail['picTeamPhoto'] = $photo ? (str_starts_with($photo, '/') || str_starts_with($photo, 'http') ? $photo : '/uploads/teams/' . ltrim($photo, '/')) : null;
        $detail['restrictedTeams'] = $detail['isSuper']
            ? Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->orderBy('name')->get(['team_id', 'name', 'allowed_clients'])
            : collect();
        return view('clients.detail', $detail);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        return response()->json($this->buildClientDetailData($request, $id));
    }

    private function buildClientDetailData(Request $request, string $id): array
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $client  = Client::findOrFail($id);

        $history     = [];
        $totalAll    = 0.0;
        $periodTotal = 0.0;
        $breakdown   = [];
        $invoices    = [];

        if ($isSuper) {
            $payments = Payment::where(function ($q) use ($client) {
                if (!empty($client->email)) {
                    $q->where('email', $client->email);
                }
                if (!empty($client->company_name)) {
                    $q->orWhere('company_name', $client->company_name);
                }
            })->orderByDesc('payment_date')->limit(30)->get();

            $cStart = $client->contract_start ?: null;
            $cEnd   = $client->contract_end ?: null;

            foreach ($payments as $p) {
                $amt = (float) $p->amount;
                $totalAll += $amt;
                if ($cStart && $cEnd && $p->payment_date >= $cStart && $p->payment_date <= $cEnd) {
                    $periodTotal += $amt;
                }
                $svc = $p->service_type ?: 'General';
                $breakdown[$svc] = ($breakdown[$svc] ?? 0.0) + $amt;

                $history[] = [
                    'date'    => $p->payment_date ? date('d M Y', strtotime($p->payment_date)) : '-',
                    'amount'  => number_format($amt, 0, ',', '.'),
                    'desc'    => $p->payment_id ? '#' . $p->payment_id : 'Manual',
                    'service' => $svc,
                    'type'    => $p->payment_type ?: 'Payment',
                ];
            }

            if (Schema::hasTable('invoices')) {
                $invoices = Invoice::where('client_ref_id', $id)
                    ->where('client_ref_type', 'Client')
                    ->orderByDesc('inv_date')
                    ->limit(20)
                    ->get(['id', 'inv_no', 'service_label', 'inv_date', 'total', 'status'])
                    ->toArray();
            }
        }

        $meetings = [];
        if (Schema::hasTable('events')) {
            $evCols = Schema::getColumnListing('events');
            $sel = array_values(array_intersect([
                'id', 'title', 'event_date', 'time_start', 'meeting_mode',
                'location', 'log_hasil', 'teams_involved', 'photos',
            ], $evCols));
            if (!empty($sel)) {
                $mq = DB::table('events');
                $mq->where(function ($w) use ($id, $client, $evCols) {
                    if (in_array('target_id', $evCols, true) && in_array('target_type', $evCols, true)) {
                        $w->where(function ($c) use ($id) {
                            $c->where('target_type', 'Client')
                              ->where(function ($ci) use ($id) {
                                  $ci->where('target_id', $id)->orWhere('target_id', (int) $id);
                              });
                        });
                    }
                    if (!empty($client->company_name)) {
                        if (in_array('target_name', $evCols, true)) {
                            $w->orWhere('target_name', $client->company_name);
                        }
                        $w->orWhere('title', 'like', '%' . $client->company_name . '%');
                    }
                });
                $meetings = $mq->orderByDesc('event_date')
                    ->orderByDesc('id')
                    ->limit(25)
                    ->get($sel)
                    ->toArray();
            }
        }

        $servicesData = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
        foreach ($servicesData as $idx => &$svcItem) {
            if (empty($svcItem['id'])) {
                $svcItem['id'] = 'svc_' . $idx;
            }
        }
        unset($svcItem);

        $trackersMap = \Illuminate\Support\Facades\Schema::hasTable('client_service_trackers')
            ? \Illuminate\Support\Facades\DB::table('client_service_trackers')
                ->where('client_id', $id)
                ->pluck('progress_pct', 'service_id')
                ->toArray()
            : [];

        return [
            'data'             => $client,
            'history'          => $history,
            'total_all'        => $totalAll,
            'period_total'     => $periodTotal,
            'breakdown'        => $breakdown,
            'invoices'         => $invoices,
            'meetings'         => $meetings,
            'legal_docs'       => json_decode((string) ($client->legal_docs ?? '[]'), true) ?: [],
            'services_data'    => $servicesData,
            'trackers_map'     => $trackersMap,
            'credentials_data' => json_decode((string) ($client->credentials_data ?? '{}'), true) ?: [],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
        $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        Team::ensureVisibilityScopeColumn();
        $payload = $this->buildClientPayload($request);
        $payload['client_id'] = $newId;
        $isSuperCreator = $request->session()->get('role') === 'super_admin';
        $payload['visibility_scope'] = $isSuperCreator ? 'core' : 'shared';
        if (!$isSuperCreator && empty($payload['pic_team'])) {
            $payload['pic_team'] = trim((string) $request->session()->get('admin', '')) ?: null;
        }

        $logoPath = $this->handleLogoUpload($request, $newId);
        if ($logoPath !== null) {
            $payload['logo_path'] = $logoPath;
        }

        Client::create($payload);

        // If a non-super_admin with restricted client scope creates a client, auto-grant them access to it
        if (!$isSuperCreator) {
            $creatorTeamId = trim((string) ($request->session()->get('team_id') ?? ''));
            if ($creatorTeamId !== '') {
                $creatorTeam = Team::where('team_id', $creatorTeamId)->first();
                if ($creatorTeam && $creatorTeam->client_access_scope === 'selected') {
                    $curAllowed = is_array($creatorTeam->allowed_clients)
                        ? $creatorTeam->allowed_clients
                        : (json_decode((string) ($creatorTeam->allowed_clients ?? '[]'), true) ?: []);
                    if (!in_array($newId, $curAllowed, true)) {
                        $curAllowed[] = $newId;
                        $creatorTeam->allowed_clients = array_values(array_unique(array_map('strval', $curAllowed)));
                        $creatorTeam->save();
                    }
                }
            }
        }

        try {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'type'    => 'info',
                'title'   => 'Client Baru',
                'message' => ($payload['company_name'] ?? 'Client') . ' (#'.$newId.') ditambahkan.',
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }

        return redirect()->route('clients.index')->with('popup', 'Client baru berhasil ditambahkan!');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        $client  = Client::findOrFail($id);
        $payload = $this->buildClientPayload($request);

        $logoPath = $this->handleLogoUpload($request, $id, $client->logo_path);
        if ($logoPath !== null) {
            $payload['logo_path'] = $logoPath;
        }

        $client->update($payload);

        if ($request->session()->get('role') === 'super_admin' && $request->boolean('visible_teams_submitted')) {
            $grantIds = array_map('strval', (array) $request->input('visible_to_teams', []));
            $restricted = Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->get();
            foreach ($restricted as $rt) {
                $cur = is_array($rt->allowed_clients) ? array_map('strval', $rt->allowed_clients) : [];
                if (in_array((string) $rt->team_id, $grantIds, true)) {
                    if (!in_array((string) $id, $cur, true)) $cur[] = (string) $id;
                } else {
                    $cur = array_values(array_filter($cur, fn($cid) => $cid !== (string) $id));
                }
                $rt->update(['allowed_clients' => array_values(array_unique($cur))]);
            }
        }

        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Client',
            'mengedit',
            "Client #{$id}" . (isset($client) && $client ? " ({$client->company_name})" : ''),
            $id
        );

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('clients.detail', $id)->with('popup', 'Data client berhasil diperbarui!');
        }

        return redirect()->route('clients.index')->with('popup', 'Data client berhasil diperbarui!');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        $client = Client::find($id);
        if ($client && !empty($client->logo_path)) {
            $fp = public_path(ltrim($client->logo_path, '/'));
            if (is_file($fp)) {
                @unlink($fp);
            }
        }
        $deletedName = $client ? (string) $client->company_name : "#{$id}";
        Client::where('client_id', $id)->delete();
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Client',
            'menghapus',
            "Client #{$id} ({$deletedName})",
            $id
        );
        return redirect()->route('clients.index')->with('popup', 'Client berhasil dihapus.');
    }

    public function sendReminder(Request $request, string $id, \App\Services\InvoiceMailService $mailer): JsonResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $client = Client::findOrFail($id);
        $email = trim((string) ($client->email ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Email client belum diisi atau tidak valid.'], 422);
        }

        $endDate = $client->contract_end ? date('d M Y', strtotime((string) $client->contract_end)) : '14 hari ke depan';
        $svcLabel = trim((string) ($client->service_type ?: $client->contract_type ?: 'Layanan Digital'));
        $waLink = 'https://wa.me/6285179982373?text=' . rawurlencode("Halo HVM Digital, kami ingin konfirmasi perpanjangan layanan {$svcLabel} untuk {$client->company_name}.");

        $res = $mailer->sendReminder14d([
            'to'         => $email,
            'subject'    => "Pengingat Layanan - {$client->company_name}",
            'heading'    => 'Pengingat Layanan Berkala',
            'bodyText'   => "Halo {$client->company_name}, sekadar pengingat ringan terkait layanan {$svcLabel} (periode {$endDate}). Kami infokan lebih awal agar website, domain, dan operasional digital Anda tetap berjalan lancar tanpa kendala.",
            'clientName' => $client->company_name,
            'ctaUrl'     => $waLink,
            'ctaLabel'   => 'Konfirmasi & Perpanjang Layanan',
        ]);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function addLegalDoc(Request $request, string $id): JsonResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        $client = Client::findOrFail($id);
        $docs   = json_decode((string) ($client->legal_docs ?? '[]'), true);
        if (!is_array($docs)) $docs = [];

        $dtype = trim((string) $request->input('doc_type', 'Other'));
        $dname = trim((string) $request->input('doc_name', ''));
        $dlink = trim((string) $request->input('doc_link', ''));

        $doc = [
            'id'   => uniqid('doc_'),
            'type' => $dtype ?: 'Other',
            'name' => $dname ?: ($dtype . ' ' . date('d/m/Y')),
            'date' => date('Y-m-d'),
            'link' => '',
            'file' => '',
        ];

        if ($request->hasFile('doc_file') && $request->file('doc_file')->isValid()) {
            $file = $request->file('doc_file');
            $ext  = strtolower($file->getClientOriginalExtension());
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'];
            if (!in_array($ext, $allowed, true)) {
                return response()->json(['ok' => false, 'msg' => 'Format file tidak didukung!'], 422);
            }
            if ($file->getSize() > 10 * 1024 * 1024) {
                return response()->json(['ok' => false, 'msg' => 'Max ukuran file 10MB!'], 422);
            }
            $dir = public_path('uploads/client_docs');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $fn = 'doc_' . $id . '_' . uniqid() . '.' . $ext;
            $file->move($dir, $fn);
            $doc['file'] = '/uploads/client_docs/' . $fn;
            if ($dname === '') {
                $doc['name'] = $file->getClientOriginalName();
            }
        } elseif ($dlink !== '') {
            if (!preg_match('~^(?:f|ht)tps?://~i', $dlink)) {
                $dlink = 'https://' . $dlink;
            }
            $doc['link'] = $dlink;
        } else {
            return response()->json(['ok' => false, 'msg' => 'Upload file atau masukkan link!'], 422);
        }

        $docs[] = $doc;
        $client->update(['legal_docs' => json_encode($docs, JSON_UNESCAPED_UNICODE)]);

        return response()->json(['ok' => true, 'doc' => $doc]);
    }

    public function deleteLegalDoc(Request $request, string $id, string $docId): JsonResponse
    {
        if (!Team::canAccessClient($request, $id)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }
        $client = Client::findOrFail($id);
        $docs   = json_decode((string) ($client->legal_docs ?? '[]'), true);
        if (!is_array($docs)) $docs = [];

        foreach ($docs as $i => $d) {
            if (($d['id'] ?? '') === $docId) {
                if (!empty($d['file'])) {
                    $fp = public_path(ltrim($d['file'], '/'));
                    if (is_file($fp)) @unlink($fp);
                }
                array_splice($docs, $i, 1);
                break;
            }
        }

        $client->update(['legal_docs' => json_encode(array_values($docs), JSON_UNESCAPED_UNICODE)]);
        return response()->json(['ok' => true]);
    }

    private function buildClientPayload(Request $request): array
    {
        $svcTypes = $request->input('svc_type', []);
        $svcArr   = [];
        $svcNames = [];

        if (is_array($svcTypes)) {
            $svcIds      = $request->input('svc_id', []);
            $svcStarts   = $request->input('svc_start', []);
            $svcEnds     = $request->input('svc_end', []);
            $svcStatuses = $request->input('svc_status', []);
            $svcPrices   = $request->input('svc_price', []);
            $svcKeywords = $request->input('svc_keywords', []);
            $svcNotes    = $request->input('svc_notes', []);

            foreach ($svcTypes as $i => $t) {
                $t = trim((string) $t);
                if ($t === '') continue;
                $svcId = trim((string) ($svcIds[$i] ?? ''));
                $prDigits = preg_replace('/\D+/', '', (string) ($svcPrices[$i] ?? ''));
                $fmtPrice = $prDigits !== '' ? number_format((float) $prDigits, 0, ',', '.') : '';
                $svcArr[] = [
                    'id'       => $svcId !== '' ? $svcId : uniqid('svc_'),
                    'type'     => $t,
                    'start'    => (string) ($svcStarts[$i] ?? ''),
                    'end'      => (string) ($svcEnds[$i] ?? ''),
                    'status'   => (string) ($svcStatuses[$i] ?? 'Active'),
                    'price'    => $fmtPrice,
                    'keywords' => (string) ($svcKeywords[$i] ?? ''),
                    'notes'    => (string) ($svcNotes[$i] ?? ''),
                ];
                if (!in_array($t, $svcNames, true)) {
                    $svcNames[] = $t;
                }
            }
        }

        $startDates = array_filter(array_column($svcArr, 'start'));
        $endDates   = array_filter(array_column($svcArr, 'end'));

        $contractType  = !empty($svcNames) ? implode(', ', $svcNames) : trim((string) $request->input('contract_type', ''));
        $contractStart = !empty($startDates) ? min($startDates) : ($request->input('contract_start') ?: null);
        $contractEnd   = !empty($endDates) ? max($endDates) : ($request->input('contract_end') ?: null);

        $vault = [
            'domain_registrar' => trim((string) $request->input('vault_domain', '')),
            'domain_expiry'    => trim((string) $request->input('vault_expiry', '')),
            'server_ip'        => trim((string) $request->input('vault_server', '')),
            'cpanel_login'     => trim((string) $request->input('vault_cpanel', '')),
            'wp_login'         => trim((string) $request->input('vault_wp', '')),
        ];

        $payload = [
            'company_name'     => trim((string) $request->input('company_name')),
            'email'            => trim((string) $request->input('email', '')),
            'city'             => trim((string) $request->input('city', '')),
            'address'          => trim((string) $request->input('address', '')),
            'sector'           => trim((string) $request->input('sector', '')),
            'contract_start'   => $contractStart,
            'contract_end'     => $contractEnd,
            'contract_type'    => $contractType,
            'service_type'     => $contractType,
            'pic_name'         => trim((string) $request->input('pic_name', '')),
            'pic_position'     => trim((string) $request->input('pic_position', '')),
            'pic_team'         => trim((string) $request->input('pic_team', '')) ?: null,
            'whatsapp'         => trim((string) $request->input('whatsapp', '')),
            'phone'            => trim((string) $request->input('phone', '')),
            'link_website'     => trim((string) $request->input('link_website', '')),
            'link_social'      => trim((string) $request->input('link_social', '')),
            'link_drive'       => trim((string) $request->input('link_drive', '')),
            'link_planner'     => trim((string) $request->input('link_planner', '')),
            'link_design'      => trim((string) $request->input('link_design', '')),
            'link_artikel'     => trim((string) $request->input('link_artikel', '')),
            'link_thumbnail'   => trim((string) $request->input('link_thumbnail', '')),
            'link_other'       => trim((string) $request->input('link_other', '')),
            'cred_instagram'   => trim((string) $request->input('cred_instagram', '')),
            'cred_tiktok'      => trim((string) $request->input('cred_tiktok', '')),
            'cred_youtube'     => trim((string) $request->input('cred_youtube', '')),
            'status'           => $request->input('status', 'Active'),
            'notes'            => trim((string) $request->input('notes', '')),
            'services_data'    => json_encode($svcArr, JSON_UNESCAPED_UNICODE),
            'credentials_data' => json_encode($vault, JSON_UNESCAPED_UNICODE),
        ];

        if ($request->boolean('client_character_submitted') || is_array($request->input('client_character'))) {
            $ccIn = is_array($request->input('client_character')) ? $request->input('client_character') : [];
            $ccClean = [];
            foreach (['gaya_komunikasi', 'kecepatan_respons', 'pengambilan_keputusan', 'poin_sensitif', 'preferensi_konten', 'pola_pembayaran'] as $k) {
                $ccClean[$k] = trim((string) ($ccIn[$k] ?? ''));
            }
            $payload['client_character'] = $ccClean;
        }
        if ($request->boolean('teamwork_notes_submitted') || is_array($request->input('teamwork_notes'))) {
            $twIn = is_array($request->input('teamwork_notes')) ? $request->input('teamwork_notes') : [];
            $twClean = [];
            foreach (['kepatuhan_sla', 'qc_internal', 'koordinasi_lapangan', 'pembagian_pic', 'catatan_handover'] as $k) {
                $twClean[$k] = trim((string) ($twIn[$k] ?? ''));
            }
            $payload['teamwork_notes'] = $twClean;
        }

        return $payload;
    }

    private function handleLogoUpload(Request $request, string $id, ?string $oldPath = null): ?string
    {
        $file = $request->file('logo') ?? $request->file('logo_file');
        if (!$file || !$file->isValid()) {
            return null;
        }
        $dir = public_path('uploads/client_logos');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if ($oldPath) {
            $oldFp = public_path(ltrim($oldPath, '/'));
            if (is_file($oldFp)) @unlink($oldFp);
        }
        $ext = strtolower($file->getClientOriginalExtension());
        $fn  = 'logo_' . $id . '_' . time() . '.' . $ext;
        $file->move($dir, $fn);
        return '/uploads/client_logos/' . $fn;
    }
}
