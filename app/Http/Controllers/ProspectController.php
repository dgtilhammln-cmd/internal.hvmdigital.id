<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Prospect;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        $search     = trim((string) $request->query('q', ''));
        $status     = trim((string) $request->query('status', ''));
        $tier       = trim((string) $request->query('tier', ''));
        $teamFilter = trim((string) $request->query('team', ''));

        $ownOnly = Team::isOwnProspectsOnly($request);
        $actorName = (string) $request->session()->get('admin', '');
        $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);

        $q = Prospect::query();
        if ($ownOnly) {
            $q->where('pic_team', $actorName);
        }
        if (!empty($hiddenCompanies)) {
            $q->whereNotIn('company_name', $hiddenCompanies);
        }
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('company_name', 'like', "%$search%")
                    ->orWhere('pic', 'like', "%$search%")
                    ->orWhere('domain', 'like', "%$search%")
                    ->orWhere('pic_team', 'like', "%$search%");
            });
        }
        if ($status !== '')     $q->where('status', $status);
        if ($tier !== '')       $q->where('tier', $tier);
        if ($teamFilter !== '') $q->where('pic_team', $teamFilter);

        $prospects = $q->orderByDesc('updated_at')->get();

        $baseStats = Prospect::query();
        if ($ownOnly) {
            $baseStats->where('pic_team', $actorName);
        }
        if (!empty($hiddenCompanies)) {
            $baseStats->whereNotIn('company_name', $hiddenCompanies);
        }
        $totalProspects = (clone $baseStats)->count();
        $negotiating    = (clone $baseStats)->whereIn('status', ['Follow Up', 'Negotiation'])->count();
        $deals          = (clone $baseStats)->where('status', 'Deal')->count();
        $synced         = (clone $baseStats)->where('is_synced', true)->count();

        $teams = Team::orderBy('name')->get(['name', 'photo']);
        $teamPhotos = [];
        foreach ($teams as $tm) {
            if (!empty($tm->photo)) {
                $teamPhotos[$tm->name] = (str_starts_with($tm->photo, '/') || str_starts_with($tm->photo, 'http'))
                    ? $tm->photo
                    : '/uploads/teams/' . ltrim($tm->photo, '/');
            }
        }

        return view('prospects.index', compact(
            'prospects', 'search', 'status', 'tier', 'teamFilter',
            'totalProspects', 'negotiating', 'deals', 'synced',
            'teams', 'teamPhotos'
        ));
    }

    public function detailPage(Request $request, int $id): View
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403, 'Anda tidak memiliki akses ke prospek ini.');
        }
        $teams = Team::orderBy('name')->pluck('name')->all();
        $picName = trim((string) ($prospect->pic_team ?? ''));
        $photo = $picName !== '' ? Team::where('name', $picName)->value('photo') : null;
        $picTeamPhoto = $photo
            ? (str_starts_with($photo, '/') || str_starts_with($photo, 'http') ? $photo : '/uploads/teams/' . ltrim($photo, '/'))
            : null;

        $meetings = collect();
        if (Schema::hasTable('events')) {
            $meetings = DB::table('events')
                ->where(function ($q) use ($prospect) {
                    $q->where('target_name', $prospect->company_name)
                      ->orWhere('title', 'like', '%' . $prospect->company_name . '%');
                })
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->get();
        }

        return view('prospects.detail', compact('prospect', 'teams', 'picTeamPhoto', 'meetings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $picTeam = trim((string) $request->input('pic_team', '')) ?: null;
        if (Team::isOwnProspectsOnly($request)) {
            $picTeam = (string) $request->session()->get('admin', '');
        }
        Prospect::create([
            'company_name' => trim((string) $request->input('company_name')),
            'pic'          => trim((string) $request->input('pic', '')),
            'jabatan'      => trim((string) $request->input('jabatan', '')),
            'pic_team'     => $picTeam,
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
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403, 'Anda tidak memiliki akses ke prospek ini.');
        }
        $prospect->update([
            'company_name' => trim((string) $request->input('company_name')),
            'pic'          => trim((string) $request->input('pic', '')),
            'jabatan'      => trim((string) $request->input('jabatan', '')),
            'pic_team'     => trim((string) $request->input('pic_team', '')) ?: null,
            'wa'           => trim((string) $request->input('wa', '')),
            'alamat'       => trim((string) $request->input('alamat', '')),
            'domain'       => trim((string) $request->input('domain', '')),
            'link_deck'    => trim((string) $request->input('link_deck', '')),
            'catatan'      => trim((string) $request->input('catatan', '')),
            'tier'         => $request->input('tier', 'UMKM'),
            'status'       => $request->input('status', 'Prospecting'),
            'deal_status'  => $request->input('deal_status') ?: null,
        ]);

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('prospects.detail', $id)->with('popup', 'Data prospek berhasil diperbarui!');
        }

        return redirect()->route('prospects.index')->with('popup', 'Data prospek berhasil diperbarui!');
    }

    public function syncToClient(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }

        if (!$prospect->is_synced) {
            $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
            $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

            Client::create([
                'client_id'    => $newId,
                'company_name' => $prospect->company_name,
                'pic_name'     => $prospect->pic,
                'pic_position' => $prospect->jabatan,
                'pic_team'     => $prospect->pic_team,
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

    public function storeMeeting(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }
        if (!Schema::hasTable('events')) {
            return redirect()->route('prospects.detail', $id)->with('popup', 'Tabel kalender events belum tersedia.');
        }

        $meetType = trim((string) $request->input('meeting_type', 'Prospecting'));
        $meetMode = trim((string) $request->input('meeting_mode', 'Online'));
        $date     = trim((string) ($request->input('event_date') ?: date('Y-m-d')));
        $time     = trim((string) ($request->input('time_start') ?: '10:00'));
        $location = trim((string) $request->input('location', ''));
        $logHasil = trim((string) $request->input('log_hasil', ''));
        $teamsIn  = trim((string) ($request->input('teams_involved') ?: ($prospect->pic_team ?: $request->session()->get('admin', 'Tim HVM'))));
        $title    = 'Meeting ' . ($meetType !== '' ? ($meetType . ' ') : '') . $prospect->company_name;

        $photosArr = [];
        if ($request->hasFile('meeting_photos')) {
            $dir = public_path('uploads/meetings');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            foreach ((array) $request->file('meeting_photos') as $file) {
                if (!$file || !$file->isValid()) continue;
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
                $fn = 'meet_p' . $id . '_' . uniqid() . '.' . $ext;
                $file->move($dir, $fn);
                $photosArr[] = '/uploads/meetings/' . $fn;
            }
        }

        DB::table('events')->insert([
            'title'          => $title,
            'target_name'    => $prospect->company_name,
            'event_date'     => $date,
            'time_start'     => $time,
            'meeting_type'   => $meetType ?: 'Prospecting',
            'meeting_mode'   => $meetMode ?: 'Online',
            'location'       => $location,
            'log_hasil'      => $logHasil,
            'teams_involved' => $teamsIn,
            'photos'         => count($photosArr) ? json_encode($photosArr) : null,
            'created_at'     => now(),
        ]);

        return redirect()->route('prospects.detail', $id)->with('popup', 'Meeting prospek berhasil dijadwalkan & tersinkron ke Kalender Dashboard!');
    }

    public function destroyMeeting(int $id, int $eventId): RedirectResponse
    {
        if (Schema::hasTable('events')) {
            DB::table('events')->where('id', $eventId)->delete();
        }
        return redirect()->route('prospects.detail', $id)->with('popup', 'Jadwal/dokumentasi meeting dihapus.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }
        $prospect->delete();
        return redirect()->route('prospects.index')->with('popup', 'Prospek berhasil dihapus.');
    }

    private function canAccessProspect(Request $request, Prospect $prospect): bool
    {
        if (Team::isOwnProspectsOnly($request) && $prospect->pic_team !== (string) $request->session()->get('admin', '')) {
            return false;
        }
        $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);
        if (!empty($hiddenCompanies) && in_array((string) $prospect->company_name, $hiddenCompanies, true)) {
            return false;
        }
        return true;
    }
}
