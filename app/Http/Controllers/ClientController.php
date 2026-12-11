<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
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

        $q = Client::query();
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('company_name', 'like', "%$search%")
                    ->orWhere('pic_name', 'like', "%$search%")
                    ->orWhere('city', 'like', "%$search%")
                    ->orWhere('client_id', 'like', "%$search%");
            });
        }
        if ($status !== '') {
            $q->where('status', $status);
        }

        $clients = $q->orderByDesc('created_at')->get();

        $totalClients  = Client::count();
        $activeClients = Client::where('status', 'Active')->count();
        $expiringSoon  = Client::where('status', 'Active')
            ->whereNotNull('contract_end')
            ->whereBetween('contract_end', [date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))])
            ->count();
        $suspendedClients = Client::where('status', '!=', 'Active')->count();

        return view('clients.index', compact(
            'clients', 'search', 'status', 'isSuper',
            'totalClients', 'activeClients', 'expiringSoon', 'suspendedClients'
        ));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $client  = Client::findOrFail($id);

        $history = [];
        $totalAll = 0.0;
        $invoices = [];

        if ($isSuper) {
            $payments = Payment::where(function ($q) use ($client) {
                if (!empty($client->email)) {
                    $q->where('email', $client->email);
                }
                if (!empty($client->company_name)) {
                    $q->orWhere('company_name', $client->company_name);
                }
            })->orderByDesc('payment_date')->limit(20)->get();

            foreach ($payments as $p) {
                $totalAll += (float) $p->amount;
                $history[] = [
                    'date'    => $p->payment_date ? date('d M Y', strtotime($p->payment_date)) : '-',
                    'amount'  => number_format((float) $p->amount, 0, ',', '.'),
                    'desc'    => $p->payment_id ? '#' . $p->payment_id : 'Manual',
                    'service' => $p->service_type ?: 'General',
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
            $sel = array_values(array_intersect(['id', 'title', 'event_date', 'time_start', 'meeting_mode', 'location'], $evCols));
            if (in_array('target_id', $evCols, true)) {
                $meetings = DB::table('events')
                    ->where('target_id', $id)
                    ->orderByDesc('event_date')
                    ->limit(10)
                    ->get($sel)
                    ->toArray();
            }
        }

        return response()->json([
            'data'             => $client,
            'history'          => $history,
            'total_all'        => $totalAll,
            'invoices'         => $invoices,
            'meetings'         => $meetings,
            'legal_docs'       => json_decode((string) ($client->legal_docs ?? '[]'), true) ?: [],
            'services_data'    => json_decode((string) ($client->services_data ?? '[]'), true) ?: [],
            'credentials_data' => json_decode((string) ($client->credentials_data ?? '[]'), true) ?: [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
        $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        $logoPath = null;
        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $dir = public_path('uploads/client_logos');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $ext = strtolower($request->file('logo')->getClientOriginalExtension());
            $fn  = 'logo_' . $newId . '_' . time() . '.' . $ext;
            $request->file('logo')->move($dir, $fn);
            $logoPath = '/uploads/client_logos/' . $fn;
        }

        Client::create([
            'client_id'      => $newId,
            'company_name'   => trim((string) $request->input('company_name')),
            'email'          => trim((string) $request->input('email', '')),
            'city'           => trim((string) $request->input('city', '')),
            'address'        => trim((string) $request->input('address', '')),
            'sector'         => trim((string) $request->input('sector', '')),
            'contract_start' => $request->input('contract_start') ?: null,
            'contract_end'   => $request->input('contract_end') ?: null,
            'contract_type'  => trim((string) $request->input('contract_type', '')),
            'service_type'   => trim((string) $request->input('contract_type', '')),
            'pic_name'       => trim((string) $request->input('pic_name', '')),
            'pic_position'   => trim((string) $request->input('pic_position', '')),
            'whatsapp'       => trim((string) $request->input('whatsapp', '')),
            'phone'          => trim((string) $request->input('phone', '')),
            'link_website'   => trim((string) $request->input('link_website', '')),
            'link_drive'     => trim((string) $request->input('link_drive', '')),
            'link_planner'   => trim((string) $request->input('link_planner', '')),
            'link_design'    => trim((string) $request->input('link_design', '')),
            'status'         => $request->input('status', 'Active'),
            'notes'          => trim((string) $request->input('notes', '')),
            'logo_path'      => $logoPath,
        ]);

        return redirect()->route('clients.index')->with('popup', 'Client baru berhasil ditambahkan!');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $client = Client::findOrFail($id);

        $data = [
            'company_name'   => trim((string) $request->input('company_name')),
            'email'          => trim((string) $request->input('email', '')),
            'city'           => trim((string) $request->input('city', '')),
            'address'        => trim((string) $request->input('address', '')),
            'sector'         => trim((string) $request->input('sector', '')),
            'contract_start' => $request->input('contract_start') ?: null,
            'contract_end'   => $request->input('contract_end') ?: null,
            'contract_type'  => trim((string) $request->input('contract_type', '')),
            'service_type'   => trim((string) $request->input('contract_type', '')),
            'pic_name'       => trim((string) $request->input('pic_name', '')),
            'pic_position'   => trim((string) $request->input('pic_position', '')),
            'whatsapp'       => trim((string) $request->input('whatsapp', '')),
            'phone'          => trim((string) $request->input('phone', '')),
            'link_website'   => trim((string) $request->input('link_website', '')),
            'link_drive'     => trim((string) $request->input('link_drive', '')),
            'link_planner'   => trim((string) $request->input('link_planner', '')),
            'link_design'    => trim((string) $request->input('link_design', '')),
            'status'         => $request->input('status', 'Active'),
            'notes'          => trim((string) $request->input('notes', '')),
        ];

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $dir = public_path('uploads/client_logos');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $ext = strtolower($request->file('logo')->getClientOriginalExtension());
            $fn  = 'logo_' . $id . '_' . time() . '.' . $ext;
            $request->file('logo')->move($dir, $fn);
            $data['logo_path'] = '/uploads/client_logos/' . $fn;
        }

        $client->update($data);

        return redirect()->route('clients.index')->with('popup', 'Data client berhasil diperbarui!');
    }

    public function destroy(string $id): RedirectResponse
    {
        Client::where('client_id', $id)->delete();
        return redirect()->route('clients.index')->with('popup', 'Client berhasil dihapus.');
    }
}
