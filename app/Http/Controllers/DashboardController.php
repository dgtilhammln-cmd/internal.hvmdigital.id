<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\Spending;
use App\Models\Team;
use App\Support\PageAccess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $userName = (string) $request->session()->get('admin', 'Admin');
        $role     = (string) $request->session()->get('role', 'admin');
        $isSuper  = ($role === 'super_admin');

        $selectedMonth = is_numeric($request->query('m')) ? sprintf('%02d', max(1, min(12, (int) $request->query('m')))) : date('m');
        $selectedYear  = is_numeric($request->query('y')) ? (int) $request->query('y') : (int) date('Y');

        $monthNames = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];
        $monthLabel = $monthNames[$selectedMonth] ?? date('F');

        $allowedClientIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = Team::allowedClientCompaniesForSession($request);
        $payScope = function ($query) use ($allowedCompanies) {
            if ($allowedCompanies !== null) {
                empty($allowedCompanies) ? $query->whereRaw('1 = 0') : $query->whereIn('company_name', $allowedCompanies);
            }
            return $query;
        };
        $clientScope = function ($query) use ($allowedClientIds) {
            if ($allowedClientIds !== null) {
                empty($allowedClientIds) ? $query->whereRaw('1 = 0') : $query->whereIn('client_id', $allowedClientIds);
            }
            return $query;
        };

        $monthlyTarget = 40000000.0;
        $achieved = (float) $payScope(Payment::whereYear('payment_date', $selectedYear)
            ->whereMonth('payment_date', (int) $selectedMonth))
            ->sum('amount');

        $prevDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->subMonth();
        $prevAchieved = (float) $payScope(Payment::whereYear('payment_date', $prevDate->year)
            ->whereMonth('payment_date', $prevDate->month))
            ->sum('amount');
        $revDiffPct = $prevAchieved > 0
            ? round((($achieved - $prevAchieved) / $prevAchieved) * 100, 2)
            : ($achieved > 0 ? 100.0 : 0.0);

        $userPhoto = null;
        if (Schema::hasTable('teams')) {
            $teamId = $request->session()->get('team_id');
            $userPhoto = $teamId
                ? Team::where('team_id', $teamId)->value('photo')
                : Team::where('name', $userName)->value('photo');
        }
        $notifications = ($isSuper && Schema::hasTable('notifications'))
            ? DB::table('notifications')->orderByDesc('notif_id')->limit(8)->get()
            : collect();

        $expenseMonth = $allowedClientIds !== null
            ? 0.0
            : (float) Spending::whereYear('spending_date', $selectedYear)
                ->whereMonth('spending_date', (int) $selectedMonth)
                ->sum('amount');

        $targetPct = min(100, $monthlyTarget > 0 ? round(($achieved / $monthlyTarget) * 100, 1) : 0);
        $targetGap = max(0, $monthlyTarget - $achieved);

        if ($achieved < 10000000) {
            $levelLabel = 'BELOW TARGET';
            $levelTone  = 'warn';
            $levelMsg   = 'Perlu akselerasi closing untuk mengejar target bulan ini.';
        } elseif ($achieved < 40000000) {
            $levelLabel = 'ON PROGRESS';
            $levelTone  = 'info';
            $levelMsg   = 'Progres berjalan baik (On Track). Pertahankan ritme.';
        } else {
            $levelLabel = 'TARGET REACHED';
            $levelTone  = 'good';
            $levelMsg   = 'Target bulanan Rp 40jt telah tercapai.';
        }

        // Clients & Deals
        $newClients = $clientScope(Client::whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', (int) $selectedMonth))
            ->count();

        $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);
        $ownProspectsOnly = Team::isOwnProspectsOnly($request);

        $prospectDeals = 0;
        if (Schema::hasTable('prospects')) {
            $pq = DB::table('prospects')
                ->where(function ($q) {
                    $q->where('status', 'Deal')->orWhere('deal_status', 'Deal');
                })
                ->whereYear('updated_at', $selectedYear)
                ->whereMonth('updated_at', (int) $selectedMonth);
            if ($ownProspectsOnly) {
                $pq->where('pic_team', $userName);
            }
            if (!empty($hiddenCompanies)) {
                $pq->whereNotIn('company_name', $hiddenCompanies);
            }
            $prospectDeals = $pq->count();
        }
        $dealsCount = max($newClients, $prospectDeals);

        // Meetings & Calendar Events
        $meetingsDone     = 0;
        $upcomingMeetings = collect();
        $calendarEvents   = [];

        $applyEventScope = function ($query) use ($isSuper, $allowedCompanies, $hiddenCompanies, $userName) {
            if ($isSuper) {
                return $query;
            }
            if (!empty($hiddenCompanies)) {
                $query->where(function ($q) use ($hiddenCompanies) {
                    $q->whereNull('target_name')->orWhereNotIn('target_name', $hiddenCompanies);
                });
            }
            // Fail-closed whitelist for non-super_admin: ONLY meetings involving this user OR matching an explicitly allowed client
            $query->where(function ($q) use ($allowedCompanies, $userName) {
                $hasCondition = false;
                if ($userName !== '') {
                    $q->whereRaw("FIND_IN_SET(?, REPLACE(COALESCE(teams_involved, ''), ', ', ',')) > 0", [$userName]);
                    $hasCondition = true;
                }
                if (is_array($allowedCompanies) && !empty($allowedCompanies)) {
                    $method = $hasCondition ? 'orWhereIn' : 'whereIn';
                    $q->$method('target_name', $allowedCompanies);
                    $hasCondition = true;
                }
                if (!$hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            });
            return $query;
        };

        if (Schema::hasTable('events')) {
            $meetingsDone = $applyEventScope(DB::table('events')
                ->whereYear('event_date', $selectedYear)
                ->whereMonth('event_date', (int) $selectedMonth))
                ->count();

            $dateFrom = date('Y-m-d', strtotime('-1 day'));
            $dateTo   = date('Y-m-d', strtotime('+14 days'));
            $evCols   = Schema::getColumnListing('events');
            $select   = array_values(array_intersect(
                ['id', 'title', 'target_name', 'event_date', 'time_start', 'meeting_mode', 'location'],
                $evCols
            ));
            $upcomingMeetings = $applyEventScope(DB::table('events')
                ->whereBetween('event_date', [$dateFrom, $dateTo]))
                ->orderBy('event_date')
                ->orderBy('time_start')
                ->limit(4)
                ->get($select);

            $calendarEvents = $applyEventScope(DB::table('events'))
                ->orderBy('event_date')
                ->orderBy('time_start')
                ->get()
                ->toArray();
        }

        $expiringClients = $clientScope(Client::whereNotNull('contract_end'))
            ->get(['client_id', 'company_name', 'contract_end'])
            ->toArray();

        $clientsList   = $clientScope(Client::orderBy('company_name'))->get(['client_id', 'company_name']);
        $prospectsList = Schema::hasTable('prospects')
            ? (!$isSuper
                ? Prospect::where(function ($sub) use ($userName) {
                    $sub->where('visibility_scope', 'shared')->orWhere('pic_team', $userName);
                })->orderBy('company_name')->get(['id', 'company_name'])
                : Prospect::orderBy('company_name')->get(['id', 'company_name']))
            : collect();
        $teamsList     = Schema::hasTable('teams')
            ? Team::when(!$isSuper, fn ($q) => $q->where('team_id', '!=', '0001'))
                ->orderBy('name')->get(['team_id', 'name', 'position', 'role', 'photo', 'id_card', 'whatsapp', 'email'])
            : collect();

        $meetingTarget  = 12;
        $meetingPct     = min(100, round(($meetingsDone / $meetingTarget) * 100, 1));
        $conversionRate = $meetingsDone > 0 ? min(100, round(($dealsCount / $meetingsDone) * 100, 1)) : 0;

        // Active Services Breakdown
        $activeClientsTotal = $clientScope(Client::where('status', 'Active'))->count();
        $services = [
            ['label' => 'Web Dev',      'count' => $clientScope(Client::where('status', 'Active')->where('contract_type', 'like', '%Web%'))->count(),     'icon' => 'fa-code'],
            ['label' => 'Social Media', 'count' => $clientScope(Client::where('status', 'Active')->where('contract_type', 'like', '%Social%'))->count(),  'icon' => 'fa-hashtag'],
            ['label' => 'SEO',          'count' => $clientScope(Client::where('status', 'Active')->where('contract_type', 'like', '%SEO%'))->count(),     'icon' => 'fa-magnifying-glass-chart'],
            ['label' => 'Content',      'count' => $clientScope(Client::where('status', 'Active')->where('contract_type', 'like', '%Content%'))->count(), 'icon' => 'fa-clapperboard'],
        ];

        // 7-day trend for mini Bento progress chart
        $endDay = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->endOfMonth();
        if ($endDay->isFuture()) {
            $endDay = Carbon::today();
        }
        $startDay = $endDay->copy()->subDays(6);

        $dailyIn = $payScope(Payment::whereBetween('payment_date', [$startDay->format('Y-m-d'), $endDay->format('Y-m-d')]))
            ->selectRaw('payment_date AS d, COALESCE(SUM(amount), 0) AS total')
            ->groupBy('payment_date')
            ->pluck('total', 'd');

        $dailyOut = $allowedClientIds !== null
            ? collect()
            : Spending::whereBetween('spending_date', [$startDay->format('Y-m-d'), $endDay->format('Y-m-d')])
                ->selectRaw('spending_date AS d, COALESCE(SUM(amount), 0) AS total')
                ->groupBy('spending_date')
                ->pluck('total', 'd');

        $trendLabels = $trendIn = $trendOut = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $endDay->copy()->subDays($i);
            $ds = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $trendIn[]     = (float) ($dailyIn[$ds] ?? 0);
            $trendOut[]    = (float) ($dailyOut[$ds] ?? 0);
        }

        $canSeeFinance = PageAccess::canAccess($request, 'payment') || PageAccess::canAccess($request, 'performance');
        if ($canSeeFinance) {
            $recentPayments = $payScope(Payment::query())->orderByDesc('payment_date')->limit(5)->get();
        } else {
            $monthlyTarget = 0;
            $achieved = 0;
            $prevAchieved = 0;
            $revDiffPct = 0;
            $expenseMonth = 0;
            $targetPct = 0;
            $targetGap = 0;
            $trendIn = array_fill(0, count($trendLabels), 0);
            $trendOut = array_fill(0, count($trendLabels), 0);
            $recentPayments = collect();
        }

        return view('dashboard.index', compact(
            'userName', 'isSuper', 'selectedMonth', 'selectedYear', 'monthNames', 'monthLabel',
            'monthlyTarget', 'achieved', 'prevAchieved', 'revDiffPct', 'userPhoto', 'notifications',
            'expenseMonth', 'targetPct', 'targetGap',
            'levelLabel', 'levelTone', 'levelMsg',
            'dealsCount', 'newClients', 'meetingsDone', 'meetingTarget', 'meetingPct', 'conversionRate',
            'upcomingMeetings', 'activeClientsTotal', 'services',
            'trendLabels', 'trendIn', 'trendOut', 'recentPayments',
            'calendarEvents', 'expiringClients', 'clientsList', 'prospectsList', 'teamsList'
        ));
    }

    public function mapMeetings(Request $request): JsonResponse
    {
        if (!Schema::hasTable('events')) {
            return response()->json([]);
        }

        $m = (int) $request->query('m', date('m'));
        $y = (int) $request->query('y', date('Y'));
        $isGallery = $request->query('gallery') === '1';

        $q = DB::table('events')
            ->whereYear('event_date', $y)
            ->whereMonth('event_date', $m);

        $isSuperEv = $request->session()->get('role') === 'super_admin';
        if (!$isSuperEv) {
            $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);
            $allowedCompanies = Team::allowedClientCompaniesForSession($request);
            $actor = trim((string) $request->session()->get('admin', ''));
            if (!empty($hiddenCompanies)) {
                $q->where(function ($sub) use ($hiddenCompanies) {
                    $sub->whereNull('target_name')->orWhereNotIn('target_name', $hiddenCompanies);
                });
            }
            $q->where(function ($sub) use ($allowedCompanies, $actor) {
                $hasCond = false;
                if ($actor !== '') {
                    $sub->whereRaw("FIND_IN_SET(?, REPLACE(COALESCE(teams_involved, ''), ', ', ',')) > 0", [$actor]);
                    $hasCond = true;
                }
                if (is_array($allowedCompanies) && !empty($allowedCompanies)) {
                    $method = $hasCond ? 'orWhereIn' : 'whereIn';
                    $sub->$method('target_name', $allowedCompanies);
                    $hasCond = true;
                }
                if (!$hasCond) {
                    $sub->whereRaw('1 = 0');
                }
            });
        }

        if (!$isGallery) {
            $q->whereNotNull('location')->whereRaw("TRIM(location) != ''");
        }

        $rows = $q->orderByDesc('event_date')
            ->orderByDesc('time_start')
            ->get(['id', 'title', 'target_name', 'location', 'lat', 'lng', 'coords_raw', 'event_date', 'time_start', 'meeting_type', 'meeting_mode', 'log_hasil', 'photos', 'teams_involved']);

        return response()->json($rows);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $meetType   = trim((string) $request->input('meeting_type', ''));
        $meetMode   = trim((string) $request->input('meeting_mode', 'Online'));
        $targetType = trim((string) $request->input('target_type', ''));
        $targetName = trim((string) $request->input('target_name', ''));
        $targetId   = (int) $request->input('target_id', 0);
        $title      = trim((string) $request->input('event_title', ''));

        if ($meetType !== '' && $targetName !== '') {
            $title = "Meeting $meetType $targetName";
        } elseif ($title === '') {
            $title = $targetName !== '' ? "Meeting $targetName" : 'Meeting HVM';
        }

        $location  = trim((string) $request->input('location', ''));
        $coordsRaw = trim((string) $request->input('coords', ''));
        $lat = null;
        $lng = null;
        if ($coordsRaw !== '') {
            $parts = explode(',', $coordsRaw);
            if (count($parts) >= 2 && is_numeric(trim($parts[0])) && is_numeric(trim($parts[1]))) {
                $lat = (float) trim($parts[0]);
                $lng = (float) trim($parts[1]);
            }
        }

        $teamsRaw = $request->input('teams_involved', []);
        $teamsStr = is_array($teamsRaw) ? implode(',', $teamsRaw) : '';

        $photos = [];
        if ($request->hasFile('event_photos')) {
            $dir = public_path('uploads/visits');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            foreach ($request->file('event_photos') as $file) {
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    $base = 'visit_' . time() . '_' . rand(100, 999);
                    if (in_array($ext, ['heic', 'heif'], true) && extension_loaded('imagick')) {
                        try {
                            $im = new \Imagick($file->getRealPath());
                            $im->setImageFormat('jpeg');
                            $im->setImageCompressionQuality(92);
                            $fn = $base . '.jpg';
                            $im->writeImage($dir . DIRECTORY_SEPARATOR . $fn);
                            $im->clear();
                            $im->destroy();
                            $photos[] = '/dashboard/visits-media/' . $fn;
                            continue;
                        } catch (\Throwable $e) {
                        }
                    }
                    $fn = $base . '.' . $ext;
                    $file->move($dir, $fn);
                    $photos[] = '/dashboard/visits-media/' . $fn;
                }
            }
        }

        $detail = "[$meetMode] $title" . ($location !== '' ? " | Lokasi: $location" : '');

        $eventPayload = [
            'title'          => $title,
            'detail'         => $detail,
            'event_date'     => $request->input('event_date') ?: date('Y-m-d'),
            'time_start'     => $request->input('time_start') ?: '09:00',
            'color'          => $request->input('event_color', 'green'),
            'meeting_type'   => $meetType ?: null,
            'meeting_mode'   => $meetMode,
            'target_type'    => $targetType ?: null,
            'target_name'    => $targetName ?: null,
            'target_id'      => $targetId ?: null,
            'location'       => $location ?: null,
            'lat'            => $lat,
            'lng'            => $lng,
            'coords_raw'     => $coordsRaw ?: null,
            'photos'         => !empty($photos) ? json_encode($photos) : null,
            'teams_involved' => $teamsStr ?: null,
        ];

        DB::table('events')->insert($eventPayload);
        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Meeting',
            'menambah',
            (string) ($eventPayload['title'] ?? $eventPayload['target_name'] ?? 'Meeting'),
            null
        );

        try {
            app(\App\Services\InvoiceMailService::class)->notifyMeetingPic($eventPayload);
        } catch (\Throwable $e) {
        }

        if ($request->wantsJson() || $request->input('redirect_to') === 'back') {
            return $request->wantsJson()
                ? redirect()->back()->with('popup', 'Meeting berhasil ditambahkan!')
                : redirect()->back()->with('popup', 'Meeting berhasil ditambahkan!');
        }

        return redirect()->route('dashboard')->with('popup', 'Meeting berhasil ditambahkan!');
    }

    public function updateEvent(Request $request, int $id): RedirectResponse
    {
        if (!Schema::hasTable('events')) {
            return redirect()->route('dashboard');
        }
        $ev = DB::table('events')->where('id', $id)->first();
        if (!$ev) {
            return redirect()->route('dashboard')->with('popup_err', 'Meeting tidak ditemukan.');
        }

        $title = trim((string) $request->input('title', $ev->title));
        $meetMode = trim((string) $request->input('meeting_mode', $ev->meeting_mode ?: 'Online'));
        $location = trim((string) $request->input('location', ''));
        $coordsRaw = trim((string) $request->input('coords_raw', $ev->coords_raw ?? ''));
        $lat = $ev->lat;
        $lng = $ev->lng;
        if ($coordsRaw !== '' && preg_match('/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/', $coordsRaw, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
        }

        $existingPhotos = json_decode((string) ($ev->photos ?? '[]'), true);
        if (!is_array($existingPhotos)) {
            $existingPhotos = [];
        }
        $keepPhotos = $request->input('keep_photos');
        if (is_array($keepPhotos)) {
            $existingPhotos = array_values(array_intersect($existingPhotos, $keepPhotos));
        }

        if ($request->hasFile('event_photos')) {
            $dir = public_path('uploads/visits');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            foreach ($request->file('event_photos') as $file) {
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    $base = 'visit_' . time() . '_' . rand(100, 999);
                    if (in_array($ext, ['heic', 'heif'], true) && extension_loaded('imagick')) {
                        try {
                            $im = new \Imagick($file->getRealPath());
                            $im->setImageFormat('jpeg');
                            $im->setImageCompressionQuality(92);
                            $fn = $base . '.jpg';
                            $im->writeImage($dir . DIRECTORY_SEPARATOR . $fn);
                            $im->clear();
                            $im->destroy();
                            $existingPhotos[] = '/dashboard/visits-media/' . $fn;
                            continue;
                        } catch (\Throwable $e) {
                        }
                    }
                    $fn = $base . '.' . $ext;
                    $file->move($dir, $fn);
                    $existingPhotos[] = '/dashboard/visits-media/' . $fn;
                }
            }
        }

        $teamsRaw = $request->input('teams_involved');
        $teamsStr = is_array($teamsRaw) ? implode(',', $teamsRaw) : trim((string) ($teamsRaw ?? $ev->teams_involved ?? ''));

        DB::table('events')->where('id', $id)->update([
            'title'          => $title ?: $ev->title,
            'event_date'     => $request->input('event_date') ?: $ev->event_date,
            'time_start'     => $request->input('time_start') ?: ($ev->time_start ?: '09:00'),
            'meeting_mode'   => $meetMode,
            'location'       => $location ?: null,
            'lat'            => $lat,
            'lng'            => $lng,
            'coords_raw'     => $coordsRaw ?: null,
            'log_hasil'      => trim((string) $request->input('log_hasil', '')),
            'teams_involved' => $teamsStr ?: null,
            'photos'         => !empty($existingPhotos) ? json_encode(array_values($existingPhotos)) : null,
        ]);

        if ($request->input('redirect_to') === 'back') {
            return redirect()->back()->with('popup', 'Meeting berhasil diperbarui!');
        }

        \App\Services\SuperAdminNotifier::notify(
            \App\Services\SuperAdminNotifier::actorName($request),
            'Meeting',
            'mengedit',
            "Meeting #{$id}",
            (string) $id
        );
        return redirect()->route('dashboard')->with('popup', 'Meeting berhasil diperbarui!');
    }

    public function serveVisitPhoto(string $file)
    {
        $safe = basename($file);
        $candidates = [
            public_path('uploads/visits/' . $safe),
            base_path('../public_html/uploads/visits/' . $safe),
        ];
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $candidates[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') . '/uploads/visits/' . $safe;
        }
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return response()->file($path);
            }
        }
        abort(404);
    }

    public function updateEventLog(Request $request): JsonResponse
    {
        $id  = (int) $request->input('event_id', 0);
        $log = trim((string) $request->input('log_hasil', ''));
        if ($id > 0 && Schema::hasTable('events')) {
            DB::table('events')->where('id', $id)->update(['log_hasil' => $log]);
            return response()->json(['ok' => true]);
        }
        return response()->json(['ok' => false], 400);
    }

    public function updateEventCoords(Request $request): JsonResponse
    {
        $id  = (int) $request->input('event_id', 0);
        $lat = (float) $request->input('lat', 0);
        $lng = (float) $request->input('lng', 0);
        if ($id > 0 && ($lat != 0 || $lng != 0) && Schema::hasTable('events')) {
            DB::table('events')->where('id', $id)->update(['lat' => $lat, 'lng' => $lng]);
        }
        return response()->json(['ok' => true]);
    }

    public function destroyEvent(Request $request, int $id): RedirectResponse
    {
        if (Schema::hasTable('events')) {
            $ev = DB::table('events')->where('id', $id)->first();
            DB::table('events')->where('id', $id)->delete();
            \App\Services\SuperAdminNotifier::notify(
                \App\Services\SuperAdminNotifier::actorName($request),
                'Meeting',
                'menghapus',
                (string) ($ev->title ?? $ev->target_name ?? "Meeting #{$id}"),
                (string) $id
            );
        }
        return redirect()->route('dashboard')->with('popup', 'Meeting berhasil dihapus.');
    }
}
