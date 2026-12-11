<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Prospect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $tier   = trim((string) $request->query('tier', ''));

        $q = Prospect::query();
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('company_name', 'like', "%$search%")
                    ->orWhere('pic', 'like', "%$search%")
                    ->orWhere('domain', 'like', "%$search%");
            });
        }
        if ($status !== '') $q->where('status', $status);
        if ($tier !== '')   $q->where('tier', $tier);

        $prospects = $q->orderByDesc('updated_at')->get();

        $totalProspects = Prospect::count();
        $negotiating    = Prospect::whereIn('status', ['Follow Up', 'Negotiation'])->count();
        $deals          = Prospect::where('status', 'Deal')->count();
        $synced         = Prospect::where('is_synced', true)->count();

        return view('prospects.index', compact(
            'prospects', 'search', 'status', 'tier',
            'totalProspects', 'negotiating', 'deals', 'synced'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Prospect::create([
            'company_name' => trim((string) $request->input('company_name')),
            'pic'          => trim((string) $request->input('pic', '')),
            'jabatan'      => trim((string) $request->input('jabatan', '')),
            'wa'           => trim((string) $request->input('wa', '')),
            'alamat'       => trim((string) $request->input('alamat', '')),
            'domain'       => trim((string) $request->input('domain', '')),
            'link_deck'    => trim((string) $request->input('link_deck', '')),
            'catatan'      => trim((string) $request->input('catatan', '')),
            'tier'         => $request->input('tier', 'UMKM'),
            'status'       => $request->input('status', 'Prospecting'),
            'deal_status'  => $request->input('deal_status') ?: null,
        ]);

        try {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'type'    => 'info',
                'title'   => 'Prospek Baru',
                'message' => trim((string) $request->input('company_name')) . ' masuk daftar prospek.',
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }

        return redirect()->route('prospects.index')->with('popup', 'Prospek baru berhasil ditambahkan!');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        $prospect->update([
            'company_name' => trim((string) $request->input('company_name')),
            'pic'          => trim((string) $request->input('pic', '')),
            'jabatan'      => trim((string) $request->input('jabatan', '')),
            'wa'           => trim((string) $request->input('wa', '')),
            'alamat'       => trim((string) $request->input('alamat', '')),
            'domain'       => trim((string) $request->input('domain', '')),
            'link_deck'    => trim((string) $request->input('link_deck', '')),
            'catatan'      => trim((string) $request->input('catatan', '')),
            'tier'         => $request->input('tier', 'UMKM'),
            'status'       => $request->input('status', 'Prospecting'),
            'deal_status'  => $request->input('deal_status') ?: null,
        ]);

        return redirect()->route('prospects.index')->with('popup', 'Data prospek berhasil diperbarui!');
    }

    public function syncToClient(int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);

        if (!$prospect->is_synced) {
            $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
            $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

            Client::create([
                'client_id'    => $newId,
                'company_name' => $prospect->company_name,
                'pic_name'     => $prospect->pic,
                'pic_position' => $prospect->jabatan,
                'whatsapp'     => $prospect->wa,
                'address'      => $prospect->alamat,
                'link_website' => $prospect->domain,
                'notes'        => $prospect->catatan,
                'status'       => 'Active',
                'contract_start' => date('Y-m-d'),
            ]);

            $prospect->update(['status' => 'Deal', 'deal_status' => 'Deal', 'is_synced' => true]);
        }

        return redirect()->route('prospects.index')->with('popup', "Prospek '{$prospect->company_name}' disinkronkan ke Clients!");
    }

    public function destroy(int $id): RedirectResponse
    {
        Prospect::where('id', $id)->delete();
        return redirect()->route('prospects.index')->with('popup', 'Prospek berhasil dihapus.');
    }
}
