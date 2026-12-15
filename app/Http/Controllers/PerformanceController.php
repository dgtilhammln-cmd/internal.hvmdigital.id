<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use App\Models\Spending;
use App\Models\Team;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $startM = is_numeric($request->query('start_m')) ? sprintf('%02d', (int) $request->query('start_m')) : date('m', strtotime('-5 months'));
        $startY = is_numeric($request->query('start_y')) ? (int) $request->query('start_y') : (int) date('Y', strtotime('-5 months'));
        $endM   = is_numeric($request->query('end_m')) ? sprintf('%02d', (int) $request->query('end_m')) : date('m', strtotime('+1 month'));
        $endY   = is_numeric($request->query('end_y')) ? (int) $request->query('end_y') : (int) date('Y', strtotime('+1 month'));

        $startDate = "$startY-$startM-01";
        $endDate   = date('Y-m-t', strtotime("$endY-$endM-01"));

        if (strtotime($startDate) > strtotime($endDate)) {
            $startM    = date('m', strtotime('-5 months'));
            $startY    = (int) date('Y', strtotime('-5 months'));
            $endM      = date('m', strtotime('+1 month'));
            $endY      = (int) date('Y', strtotime('+1 month'));
            $startDate = "$startY-$startM-01";
            $endDate   = date('Y-m-t', strtotime("$endY-$endM-01"));
        }

        $allowedIds = Team::allowedClientIdsForSession($request);
        $allowedCompanies = Team::allowedClientCompaniesForSession($request);
        $payScope = function ($query) use ($allowedCompanies) {
            if ($allowedCompanies !== null) {
                empty($allowedCompanies) ? $query->whereRaw('1 = 0') : $query->whereIn('company_name', $allowedCompanies);
            }
            return $query;
        };
        $clientScope = function ($query) use ($allowedIds) {
            if ($allowedIds !== null) {
                empty($allowedIds) ? $query->whereRaw('1 = 0') : $query->whereIn('client_id', $allowedIds);
            }
            return $query;
        };

        // Aggregated monthly queries (6 queries total instead of 4 * N months)
        $payMonthly = $payScope(Payment::whereBetween('payment_date', [$startDate, $endDate]))
            ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $payTypes = $payScope(Payment::whereBetween('payment_date', [$startDate, $endDate]))
            ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') AS ym, payment_type, COUNT(*) AS cnt")
            ->groupBy('ym', 'payment_type')
            ->get()
            ->groupBy('ym');

        $expQuery = Spending::whereBetween('spending_date', [$startDate, $endDate]);
        if ($allowedIds !== null) {
            $expQuery->whereRaw('1 = 0');
        }
        $expMonthly = $expQuery
            ->selectRaw("DATE_FORMAT(spending_date, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $clientMonthly = $clientScope(Client::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt")
            ->groupBy('ym')
            ->pluck('cnt', 'ym');

        $labels = $chartProfit = $chartExpense = $chartIncome = $tableData = [];
        $totalOmzet = $totalExpense = $newClients = 0;
        $bestMonth  = ['label' => '-', 'profit' => null];
        $worstMonth = ['label' => '-', 'profit' => null];

        $period = new DatePeriod(
            new DateTime($startDate),
            new DateInterval('P1M'),
            new DateTime($endDate . ' +1 day')
        );

        foreach ($period as $dt) {
            $ym  = $dt->format('Y-m');
            $inc = (float) ($payMonthly[$ym] ?? 0);
            $exp = (float) ($expMonthly[$ym] ?? 0);
            $nc  = (int) ($clientMonthly[$ym] ?? 0);

            $dp = [];
            if (isset($payTypes[$ym])) {
                foreach ($payTypes[$ym] as $ptRow) {
                    $dp[] = $ptRow->cnt . ' ' . ($ptRow->payment_type ?: 'Lainnya');
                }
            }
            $desc = $dp ? implode(', ', $dp) : '—';

            $prof   = $inc - $exp;
            $margin = $inc > 0 ? round(($prof / $inc) * 100, 1) : 0;

            $labels[]       = $dt->format("M'y");
            $chartIncome[]  = $inc;
            $chartProfit[]  = $prof;
            $chartExpense[] = $exp;
            $tableData[]    = [
                'period'  => $dt->format('M Y'),
                'income'  => $inc,
                'expense' => $exp,
                'profit'  => $prof,
                'margin'  => $margin,
                'nc'      => $nc,
                'desc'    => $desc,
            ];

            $totalOmzet   += $inc;
            $totalExpense += $exp;
            $newClients   += $nc;

            if ($bestMonth['profit'] === null || $prof > $bestMonth['profit']) {
                $bestMonth = ['label' => $dt->format('M Y'), 'profit' => $prof];
            }
            if ($worstMonth['profit'] === null || $prof < $worstMonth['profit']) {
                $worstMonth = ['label' => $dt->format('M Y'), 'profit' => $prof];
            }
        }

        $rtActive  = $clientScope(Client::where('status', 'Active'))->count();
        $rtSuspend = $clientScope(Client::where(function ($q) {
            $q->where('status', 'Suspended')->orWhere('contract_end', '<', now());
        }))->count();

        $totalProfit  = $totalOmzet - $totalExpense;
        $avgMargin    = $totalOmzet > 0 ? round(($totalProfit / $totalOmzet) * 100, 1) : 0;
        $totalClients = $rtActive + $rtSuspend;
        $retentionPct = $totalClients > 0 ? round(($rtActive / $totalClients) * 100) : 0;
        $avgMonthly   = count($chartProfit) > 0 ? array_sum($chartProfit) / count($chartProfit) : 0;

        $monthNames = [
            '01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'May','06'=>'Jun',
            '07'=>'Jul','08'=>'Aug','09'=>'Sep','10'=>'Oct','11'=>'Nov','12'=>'Dec',
        ];

        return view('performance.index', compact(
            'startM', 'startY', 'endM', 'endY', 'monthNames',
            'labels', 'chartIncome', 'chartProfit', 'chartExpense', 'tableData',
            'totalOmzet', 'totalExpense', 'totalProfit', 'avgMargin',
            'newClients', 'rtActive', 'rtSuspend', 'totalClients', 'retentionPct',
            'bestMonth', 'worstMonth', 'avgMonthly'
        ));
    }
}
