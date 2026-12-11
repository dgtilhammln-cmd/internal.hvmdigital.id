<?php

namespace App\Http\Controllers;

use App\Models\BalanceSheetRecord;
use App\Models\Payment;
use App\Models\Spending;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NeracaController extends Controller
{
    private const QUARTER_MONTHS = [
        'q1' => [1, 3],
        'q2' => [4, 6],
        'q3' => [7, 9],
        'q4' => [10, 12],
    ];

    public function index(Request $request): View
    {
        $selectedYear = is_numeric($request->query('year')) ? (int) $request->query('year') : (int) date('Y');
        $selectedType = in_array($request->query('type'), ['annual', 'q1', 'q2', 'q3', 'q4'], true)
            ? $request->query('type')
            : 'annual';

        [$unpaidInvoicesTotal, $currentNetProfit] = $this->computeLiveMetrics($selectedYear, $selectedType);

        // Seed baseline if empty for selected period
        $count = BalanceSheetRecord::where('period_year', $selectedYear)
            ->where('period_type', $selectedType)
            ->count();

        if ($count === 0) {
            $this->seedBaseline($selectedYear, $selectedType, $unpaidInvoicesTotal, $currentNetProfit);
        }

        $records = BalanceSheetRecord::where('period_year', $selectedYear)
            ->where('period_type', $selectedType)
            ->orderBy('id')
            ->get()
            ->groupBy('account_category');

        $totalAssetCurrent     = (float) ($records->get('asset_current')?->sum('amount') ?? 0);
        $totalAssetFixed       = (float) ($records->get('asset_fixed')?->sum('amount') ?? 0);
        $totalAssets           = $totalAssetCurrent + $totalAssetFixed;

        $totalLiabilityCurrent = (float) ($records->get('liability_current')?->sum('amount') ?? 0);
        $totalLiabilityLong    = (float) ($records->get('liability_long')?->sum('amount') ?? 0);
        $totalLiabilities      = $totalLiabilityCurrent + $totalLiabilityLong;

        $totalEquity           = (float) ($records->get('equity')?->sum('amount') ?? 0);
        $totalPasiva           = $totalLiabilities + $totalEquity;
        $diffBalance           = abs($totalAssets - $totalPasiva);
        $isBalanced            = ($diffBalance < 1);

        $hasCurrentLiab    = ($totalLiabilityCurrent > 0);
        $currentRatio      = $hasCurrentLiab ? round($totalAssetCurrent / $totalLiabilityCurrent, 2) : null;
        $debtToEquity      = ($totalEquity > 0) ? round($totalLiabilities / $totalEquity, 2) : 0;
        $netWorkingCapital = $totalAssetCurrent - $totalLiabilityCurrent;

        if ($currentRatio === null) {
            $crDisplay = ($totalAssetCurrent > 0) ? '∞' : '0x';
            $crStatus  = ($totalAssetCurrent > 0) ? 'Tanpa Utang Lancar' : 'Belum Ada Data';
            $crColor   = 'var(--neon-main)';
            $crBarW    = ($totalAssetCurrent > 0) ? 100 : 0;
        } else {
            $crDisplay = $currentRatio . 'x';
            if ($currentRatio >= 1.5) {
                $crStatus = 'Likuiditas Aman';
                $crColor  = 'var(--neon-main)';
            } elseif ($currentRatio >= 1.0) {
                $crStatus = 'Perlu Perhatian';
                $crColor  = 'var(--neon-orange)';
            } else {
                $crStatus = 'Risiko Likuiditas';
                $crColor  = 'var(--neon-red)';
            }
            $crBarW = min(100, max(5, $currentRatio * 35));
        }

        $derColor = ($debtToEquity <= 0.5) ? 'var(--neon-main)' : (($debtToEquity <= 1.0) ? 'var(--neon-orange)' : 'var(--neon-red)');
        $derBarW  = min(100, max(5, $debtToEquity * 50));

        $nwcColor = ($netWorkingCapital >= 0) ? 'var(--neon-sec)' : 'var(--neon-red)';
        $nwcBarW  = ($totalAssetCurrent > 0)
            ? min(100, max(10, round(($netWorkingCapital / max(1, $totalAssetCurrent)) * 100)))
            : 0;

        $periodTitles = [
            'annual' => 'Tahunan (Annual)',
            'q1'     => 'Kuartal I (Q1)',
            'q2'     => 'Kuartal II (Q2)',
            'q3'     => 'Kuartal III (Q3)',
            'q4'     => 'Kuartal IV (Q4)',
        ];

        return view('performance.neraca', compact(
            'selectedYear', 'selectedType', 'periodTitles',
            'records', 'currentNetProfit',
            'totalAssetCurrent', 'totalAssetFixed', 'totalAssets',
            'totalLiabilityCurrent', 'totalLiabilityLong', 'totalLiabilities',
            'totalEquity', 'totalPasiva', 'diffBalance', 'isBalanced',
            'currentRatio', 'crDisplay', 'crStatus', 'crColor', 'crBarW',
            'debtToEquity', 'derColor', 'derBarW',
            'netWorkingCapital', 'nwcColor', 'nwcBarW'
        ));
    }

    public function save(Request $request): RedirectResponse
    {
        $recId    = (int) $request->input('record_id', 0);
        $yr       = (int) $request->input('period_year', date('Y'));
        $ptype    = (string) $request->input('period_type', 'annual');
        $rawName  = trim((string) $request->input('account_name', ''));
        $rawCode  = trim((string) $request->input('account_code', ''));
        if ($rawCode === '' && $rawName !== '') {
            $rawCode = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $rawName), '_'));
        }
        $category = trim((string) $request->input('account_category', ''));
        $amount   = $this->parseNeracaAmount($request->input('amount', 0));
        $notes    = trim((string) $request->input('notes', ''));

        $validCats = ['asset_current', 'asset_fixed', 'liability_current', 'liability_long', 'equity'];
        if ($rawCode === '' || $rawName === '' || !in_array($category, $validCats, true)) {
            return redirect()->route('performance.neraca', ['year' => $yr, 'type' => $ptype])
                ->with('msg_error', 'Mohon lengkapi nama, kode, dan kategori akun yang valid.');
        }

        if ($recId > 0) {
            BalanceSheetRecord::where('id', $recId)->update([
                'account_code'     => $rawCode,
                'account_name'     => $rawName,
                'account_category' => $category,
                'amount'           => $amount,
                'notes'            => $notes,
            ]);
        } else {
            BalanceSheetRecord::updateOrCreate(
                [
                    'period_year'  => $yr,
                    'period_type'  => $ptype,
                    'account_code' => $rawCode,
                ],
                [
                    'account_name'     => $rawName,
                    'account_category' => $category,
                    'amount'           => $amount,
                    'notes'            => $notes,
                ]
            );
        }

        return redirect()->route('performance.neraca', ['year' => $yr, 'type' => $ptype])
            ->with('msg_success', "Akun neraca '$rawName' berhasil disimpan!");
    }

    public function sync(Request $request): RedirectResponse
    {
        $yr    = (int) $request->input('period_year', date('Y'));
        $ptype = in_array($request->input('period_type'), ['annual', 'q1', 'q2', 'q3', 'q4'], true)
            ? $request->input('period_type')
            : 'annual';

        [$unpaidInvoicesTotal, $currentNetProfit] = $this->computeLiveMetrics($yr, $ptype);

        BalanceSheetRecord::updateOrCreate(
            ['period_year' => $yr, 'period_type' => $ptype, 'account_code' => 'piutang_usaha'],
            [
                'account_name'     => 'Piutang Usaha Klien (Unpaid Invoices)',
                'account_category' => 'asset_current',
                'amount'           => $unpaidInvoicesTotal,
                'notes'            => 'Sinkronisasi otomatis dari tagihan Invoice berstatus Pending/Overdue',
                'is_auto'          => true,
            ]
        );

        $periodLabel = $ptype === 'annual' ? "tahun $yr" : strtoupper($ptype) . " $yr";
        BalanceSheetRecord::updateOrCreate(
            ['period_year' => $yr, 'period_type' => $ptype, 'account_code' => 'laba_berjalan'],
            [
                'account_name'     => 'Laba Bersih Tahun Berjalan (Net Income)',
                'account_category' => 'equity',
                'amount'           => $currentNetProfit,
                'notes'            => "Sinkronisasi otomatis dari omzet pembayaran - pengeluaran $periodLabel",
                'is_auto'          => true,
            ]
        );

        return redirect()->route('performance.neraca', ['year' => $yr, 'type' => $ptype])
            ->with('msg_success', 'Data piutang unpaid dan laba berjalan berhasil disinkronkan!');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        BalanceSheetRecord::where('id', $id)->delete();

        return redirect()->route('performance.neraca', [
            'year' => $request->query('year', date('Y')),
            'type' => $request->query('type', 'annual'),
        ]);
    }

    public function panduan(Request $request): View
    {
        $adminName = (string) $request->session()->get('admin', 'Super Admin');
        return view('performance.panduan', compact('adminName'));
    }

    private function computeLiveMetrics(int $year, string $type): array
    {
        $unpaid = 0.0;
        if (Schema::hasTable('invoices')) {
            $unpaid = (float) DB::table('invoices')
                ->whereIn('status', ['Pending', 'Overdue'])
                ->sum('total');
        }

        $payQ = Payment::whereYear('payment_date', $year);
        $expQ = Spending::whereYear('spending_date', $year);

        if (isset(self::QUARTER_MONTHS[$type])) {
            [$m1, $m2] = self::QUARTER_MONTHS[$type];
            $payQ->whereRaw('MONTH(payment_date) BETWEEN ? AND ?', [$m1, $m2]);
            $expQ->whereRaw('MONTH(spending_date) BETWEEN ? AND ?', [$m1, $m2]);
        }

        $inc = (float) $payQ->sum('amount');
        $exp = (float) $expQ->sum('amount');

        return [$unpaid, $inc - $exp];
    }

    private function parseNeracaAmount(mixed $raw): float
    {
        $s = trim((string) $raw);
        if ($s === '') return 0.0;
        if (preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return (float) $s;
        }
        $clean = preg_replace('/[^0-9.,-]/', '', $s);
        $clean = str_replace(['.', ','], ['', '.'], $clean);
        return (float) $clean;
    }

    private function seedBaseline(int $year, string $type, float $unpaid, float $netProfit): void
    {
        $rows = [
            ['kas_bank', 'Kas & Rekening Operasional (BCA/Mandiri)', 'asset_current', 75000000, 'Saldo likuid pada rekening bank perusahaan'],
            ['piutang_usaha', 'Piutang Usaha Klien (Unpaid Invoices)', 'asset_current', $unpaid, 'Tagihan invoice yang belum terbayar oleh klien'],
            ['biaya_dimuka', 'Biaya Dibayar di Muka (Prepaid Server & Tools)', 'asset_current', 12500000, 'Sewa hosting, lisensi software, & tools SEO tahunan'],
            ['kas_kecil', 'Kas Kecil / Petty Cash Operasional', 'asset_current', 5000000, 'Kas darurat operasional kantor HVM'],
            ['peralatan_kantor', 'Perangkat Kerja (MacBook, PC Editing & Studio)', 'asset_fixed', 65000000, 'Nilai perolehan laptop, workstation tim, dan kamera'],
            ['depresiasi', 'Akumulasi Penyusutan Aset Tetap (-)', 'asset_fixed', -15000000, 'Penyusutan nilai perangkat kerja akibat pemakaian'],
            ['aset_digital', 'Aset Digital & Lisensi Lifetime', 'asset_fixed', 25000000, 'Portofolio domain, website resmi, dan lisensi plugin'],
            ['utang_usaha', 'Utang Vendor & Freelancer', 'liability_current', 8500000, 'Kewajiban pembayaran ke freelancer / vendor luar'],
            ['pendapatan_dimuka', 'Pendapatan Diterima di Muka (Unearned Retainer)', 'liability_current', 22000000, 'DP & kontrak berjalan klien yang jasanya belum selesai penuh'],
            ['utang_pajak', 'Estimasi Utang Pajak Usaha (PPh/PPN)', 'liability_current', 4500000, 'Pajak penghasilan dan PPN yang belum disetorkan'],
            ['beban_akrual', 'Beban Akrual (Gaji & Listrik Berjalan)', 'liability_current', 7500000, 'Beban operasional yang jatuh tempo di akhir periode'],
            ['utang_investasi', 'Pinjaman Modal Kerja / Perbankan', 'liability_long', 0, 'Kewajiban jangka panjang dengan tenor > 1 tahun'],
            ['modal_disetor', 'Modal Awal Disetor Pemilik (Founder Capital)', 'equity', 50000000, 'Penyertaan modal awal pendiri HVM Digital'],
            ['laba_ditahan', 'Laba Ditahan Periode Lalu (Retained Earnings)', 'equity', 45000000, 'Akumulasi keuntungan tahun-tahun sebelumnya yang disimpan'],
            ['laba_berjalan', 'Laba Bersih Tahun Berjalan (Net Income)', 'equity', $netProfit, 'Keuntungan bersih tahun berjalan dari modul Finance'],
            ['prive', 'Prive / Penarikan Modal Pemilik (-)', 'equity', 0, 'Penarikan dana oleh founder untuk kepentingan di luar bisnis'],
        ];

        foreach ($rows as [$code, $name, $cat, $amt, $note]) {
            BalanceSheetRecord::firstOrCreate(
                ['period_year' => $year, 'period_type' => $type, 'account_code' => $code],
                ['account_name' => $name, 'account_category' => $cat, 'amount' => $amt, 'notes' => $note]
            );
        }
    }
}
