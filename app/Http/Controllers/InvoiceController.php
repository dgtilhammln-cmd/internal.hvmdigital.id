<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Prospect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $q = Invoice::query();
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

        $invoices = $q->orderByDesc('inv_date')->orderByDesc('created_at')->get();
        $banks    = BankAccount::orderBy('id')->get();
        $clients  = Client::orderBy('company_name')->get(['client_id', 'company_name', 'email']);
        $prospects = Prospect::orderBy('company_name')->get(['id', 'company_name']);

        $totalInvoices = Invoice::count();
        $unpaidTotal   = (int) Invoice::whereIn('status', ['Pending', 'Overdue'])->sum('total');
        $paidTotal     = (int) Invoice::where('status', 'Lunas')->sum('total');
        $dpCount       = Invoice::whereIn('status', ['DP', 'Pelunasan'])->count();

        $nextNo = $this->generateNextNo(date('Y-m-d'));

        return view('invoice.index', compact(
            'invoices', 'banks', 'clients', 'prospects', 'search', 'status',
            'totalInvoices', 'unpaidTotal', 'paidTotal', 'dpCount', 'nextNo'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $invDate = $request->input('inv_date') ?: date('Y-m-d');
        $invNo   = trim((string) $request->input('inv_no', '')) ?: $this->generateNextNo($invDate);
        $id      = trim((string) $request->input('invoice_id', '')) ?: ('inv_' . substr(md5(uniqid('', true)), 0, 12));

        $itemsRaw = json_decode((string) $request->input('items_json', '[]'), true) ?: [];
        $subtotal = 0;
        foreach ($itemsRaw as $it) {
            $subtotal += ((int) ($it['qty'] ?? 1)) * ((int) ($it['price'] ?? 0));
        }

        $ppn       = (float) $request->input('ppn', 0);
        $ppnBearer = (string) $request->input('ppn_bearer', 'client');
        $pph       = (float) $request->input('pph', 0);
        $pphBearer = (string) $request->input('pph_bearer', 'hvm');

        $ppnVal = (int) round($subtotal * ($ppn / 100));
        $pphVal = (int) round($subtotal * ($pph / 100));
        $total  = $subtotal;
        if ($ppn > 0) {
            $total += ($ppnBearer === 'client') ? $ppnVal : -$ppnVal;
        }
        if ($pph > 0) {
            $total += ($pphBearer === 'client') ? $pphVal : -$pphVal;
        }

        Invoice::updateOrCreate(
            ['id' => $id],
            [
                'inv_no'          => $invNo,
                'client_name'     => trim((string) $request->input('client_name', '')),
                'npwp'            => trim((string) $request->input('npwp', '')),
                'hvm_npwp'        => trim((string) $request->input('hvm_npwp', '')),
                'client_ref_type' => (string) $request->input('client_ref_type', ''),
                'client_ref_id'   => (string) $request->input('client_ref_id', ''),
                'service_label'   => trim((string) $request->input('service_label', '')),
                'inv_date'        => $invDate,
                'due_date'        => $request->input('due_date') ?: null,
                'subtotal'        => $subtotal,
                'ppn'             => $ppn,
                'ppn_bearer'      => $ppnBearer,
                'pph'             => $pph,
                'pph_bearer'      => $pphBearer,
                'total'           => $total,
                'status'          => (string) $request->input('status', 'Pending'),
                'bank'            => trim((string) $request->input('bank', '')),
                'rekening'        => trim((string) $request->input('rekening', '')),
                'atas_nama'       => trim((string) $request->input('atas_nama', '')),
                'pay_type'        => (string) $request->input('pay_type', 'Lunas'),
                'dp1_pct'         => (int) $request->input('dp1_pct', 100),
                'sig_name'        => trim((string) $request->input('sig_name', 'Ilham Maulana')),
                'sig_role'        => trim((string) $request->input('sig_role', 'Managing Director')),
                'contact'         => trim((string) $request->input('contact', '')),
                'email'           => trim((string) $request->input('email', '')),
                'note'            => trim((string) $request->input('note', '')),
                'items_json'      => json_encode($itemsRaw),
            ]
        );

        return redirect()->route('invoice.index')->with('popup', "Invoice $invNo berhasil disimpan!");
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $inv = Invoice::findOrFail($id);
        $inv->update(['status' => (string) $request->input('status', 'Pending')]);
        return redirect()->route('invoice.index')->with('popup', "Status invoice {$inv->inv_no} diperbarui!");
    }

    public function destroy(string $id): RedirectResponse
    {
        Invoice::where('id', $id)->delete();
        return redirect()->route('invoice.index')->with('popup', 'Invoice dihapus.');
    }

    public function pdf(string $id): View
    {
        $invoice = Invoice::findOrFail($id);
        $items   = json_decode((string) ($invoice->items_json ?? '[]'), true) ?: [];
        return view('invoice.pdf', compact('invoice', 'items'));
    }

    public function duplicate(Request $request, string $id): RedirectResponse
    {
        $src  = Invoice::findOrFail($id);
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

    public function export(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = Invoice::orderByDesc('inv_date')->get();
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
}
