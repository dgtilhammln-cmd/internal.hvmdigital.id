<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use App\Models\Spending;
use Carbon\Carbon;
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

        $monthlyTarget = 40000000.0;
        $achieved = (float) Payment::whereYear('payment_date', $selectedYear)
            ->whereMonth('payment_date', (int) $selectedMonth)
            ->sum('amount');

        $expenseMonth = (float) Spending::whereYear('spending_date', $selectedYear)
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
        $newClients = Client::whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', (int) $selectedMonth)
            ->count();

        $prospectDeals = 0;
        if (Schema::hasTable('prospects')) {
            $prospectDeals = DB::table('prospects')
                ->where(function ($q) {
                    $q->where('status', 'Deal')->orWhere('deal_status', 'Deal');
                })
                ->whereYear('updated_at', $selectedYear)
                ->whereMonth('updated_at', (int) $selectedMonth)
                ->count();
        }
        $dealsCount = max($newClients, $prospectDeals);

        // Meetings
        $meetingsDone = 0;
        $upcomingMeetings = collect();
        if (Schema::hasTable('events')) {
            $meetingsDone = DB::table('events')
                ->whereYear('event_date', $selectedYear)
                ->whereMonth('event_date', (int) $selectedMonth)
                ->count();

            $dateFrom = date('Y-m-d', strtotime('-1 day'));
            $dateTo   = date('Y-m-d', strtotime('+14 days'));
            $evCols   = Schema::getColumnListing('events');
            $select   = array_values(array_intersect(
                ['id', 'title', 'target_name', 'event_date', 'time_start', 'meeting_mode', 'location'],
                $evCols
            ));
            $upcomingMeetings = DB::table('events')
                ->whereBetween('event_date', [$dateFrom, $dateTo])
                ->orderBy('event_date')
                ->orderBy('time_start')
                ->limit(4)
                ->get($select);
        }

        $meetingTarget  = 12;
        $meetingPct     = min(100, round(($meetingsDone / $meetingTarget) * 100, 1));
        $conversionRate = $meetingsDone > 0 ? min(100, round(($dealsCount / $meetingsDone) * 100, 1)) : 0;

        // Active Services Breakdown
        $activeClientsTotal = Client::where('status', 'Active')->count();
        $services = [
            ['label' => 'Web Dev',      'count' => Client::where('status', 'Active')->where('contract_type', 'like', '%Web%')->count(),     'icon' => 'fa-code'],
            ['label' => 'Social Media', 'count' => Client::where('status', 'Active')->where('contract_type', 'like', '%Social%')->count(),  'icon' => 'fa-hashtag'],
            ['label' => 'SEO',          'count' => Client::where('status', 'Active')->where('contract_type', 'like', '%SEO%')->count(),     'icon' => 'fa-magnifying-glass-chart'],
            ['label' => 'Content',      'count' => Client::where('status', 'Active')->where('contract_type', 'like', '%Content%')->count(), 'icon' => 'fa-clapperboard'],
        ];

        // 7-day trend for mini Bento progress chart
        $endDay   = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->endOfMonth();
        if ($endDay->isFuture()) {
            $endDay = Carbon::today();
        }
        $startDay = $endDay->copy()->subDays(6);

        $dailyIn = Payment::whereBetween('payment_date', [$startDay->format('Y-m-d'), $endDay->format('Y-m-d')])
            ->selectRaw('payment_date AS d, COALESCE(SUM(amount), 0) AS total')
            ->groupBy('payment_date')
            ->pluck('total', 'd');

        $dailyOut = Spending::whereBetween('spending_date', [$startDay->format('Y-m-d'), $endDay->format('Y-m-d')])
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

        // Recent 5 transactions
        $recentPayments = Payment::orderByDesc('payment_date')->limit(5)->get();

        return view('dashboard.index', compact(
            'userName', 'isSuper', 'selectedMonth', 'selectedYear', 'monthNames', 'monthLabel',
            'monthlyTarget', 'achieved', 'expenseMonth', 'targetPct', 'targetGap',
            'levelLabel', 'levelTone', 'levelMsg',
            'dealsCount', 'newClients', 'meetingsDone', 'meetingTarget', 'meetingPct', 'conversionRate',
            'upcomingMeetings', 'activeClientsTotal', 'services',
            'trendLabels', 'trendIn', 'trendOut', 'recentPayments'
        ));
    }
}
