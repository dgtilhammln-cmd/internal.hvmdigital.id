<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $search  = trim((string) $request->query('q', ''));

        $q = Team::query();
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%$search%")
                    ->orWhere('team_id', 'like', "%$search%")
                    ->orWhere('position', 'like', "%$search%");
            });
        }

        $teams  = $q->orderByDesc('team_id')->get();
        $maxId  = Team::selectRaw('MAX(CAST(team_id AS UNSIGNED)) AS m')->value('m');
        $nextId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        return view('teams.index', compact('teams', 'isSuper', 'nextId', 'search'));
    }

    public function meetings(Request $request): JsonResponse
    {
        $name = trim((string) $request->query('name', ''));
        $meetings = [];

        if ($name !== '' && Schema::hasTable('events')) {
            $cols = Schema::getColumnListing('events');
            if (in_array('teams_involved', $cols, true)) {
                $sel = array_values(array_intersect([
                    'id', 'title', 'event_date', 'time_start', 'meeting_type',
                    'meeting_mode', 'location', 'target_name', 'target_type',
                    'teams_involved', 'log_hasil',
                ], $cols));
                $meetings = DB::table('events')
                    ->whereRaw('FIND_IN_SET(?, teams_involved) > 0', [$name])
                    ->orderByDesc('event_date')
                    ->limit(25)
                    ->get($sel)
                    ->toArray();
            }
        }

        return response()->json(['count' => count($meetings), 'meetings' => $meetings]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }

        $maxId  = Team::selectRaw('MAX(CAST(team_id AS UNSIGNED)) AS m')->value('m');
        $teamId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        $photo  = $this->uploadPhoto($request->file('photo'));
        $idCard = $this->uploadPhoto($request->file('id_card'));

        Team::create([
            'team_id'    => $teamId,
            'name'       => trim((string) $request->input('name')),
            'position'   => trim((string) $request->input('position', '')),
            'phone'      => trim((string) $request->input('phone', '')),
            'jobdesk'    => trim((string) $request->input('jobdesk', '')),
            'education'  => trim((string) $request->input('education', '')),
            'start_date' => $request->input('start_date') ?: null,
            'end_date'   => $request->input('end_date') ?: null,
            'whatsapp'   => trim((string) $request->input('whatsapp', '')),
            'domicile'   => trim((string) $request->input('domicile', '')),
            'email'      => trim((string) $request->input('email', '')),
            'password'   => Hash::make((string) $request->input('password', 'hvm12345')),
            'role'       => $request->input('role', 'admin'),
            'status'     => $request->input('status', 'active'),
            'photo'      => $photo,
            'id_card'    => $idCard,
        ]);

        return redirect()->route('teams.index')->with('popup', 'Anggota tim berhasil ditambahkan!');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }

        $team = Team::findOrFail($id);
        $data = [
            'name'       => trim((string) $request->input('name')),
            'position'   => trim((string) $request->input('position', '')),
            'phone'      => trim((string) $request->input('phone', '')),
            'jobdesk'    => trim((string) $request->input('jobdesk', '')),
            'education'  => trim((string) $request->input('education', '')),
            'start_date' => $request->input('start_date') ?: null,
            'end_date'   => $request->input('end_date') ?: null,
            'whatsapp'   => trim((string) $request->input('whatsapp', '')),
            'domicile'   => trim((string) $request->input('domicile', '')),
            'email'      => trim((string) $request->input('email', '')),
            'role'       => $request->input('role', 'admin'),
            'status'     => $request->input('status', 'active'),
        ];

        $newPass = (string) $request->input('password', '');
        if ($newPass !== '') {
            $data['password'] = Hash::make($newPass);
        }

        $photo = $this->uploadPhoto($request->file('photo'));
        if ($photo !== null) {
            $data['photo'] = $photo;
        }

        $idCard = $this->uploadPhoto($request->file('id_card'));
        if ($idCard !== null) {
            $data['id_card'] = $idCard;
        }

        $team->update($data);

        return redirect()->route('teams.index')->with('popup', 'Data anggota tim diperbarui!');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }
        Team::where('team_id', $id)->delete();
        return redirect()->route('teams.index')->with('popup', 'Anggota tim dihapus.');
    }

    public function broadcast(Request $request): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }

        $target  = trim((string) $request->input('target', 'all'));
        $message = trim((string) $request->input('message', ''));
        if ($message !== '' && Schema::hasTable('notifications')) {
            if ($target === 'all') {
                $finalMsg = '[BROADCAST] ' . $message;
            } else {
                $tName    = Team::where('team_id', $target)->value('name') ?? $target;
                $finalMsg = "[TO: $tName] " . $message;
            }
            try {
                DB::table('notifications')->insert([
                    'type'    => 'info',
                    'title'   => 'Broadcast Tim',
                    'message' => $finalMsg,
                ]);
            } catch (\Throwable $e) {
            }
        }

        return redirect()->route('teams.index')->with('popup', 'Broadcast berhasil dikirim!');
    }

    private function uploadPhoto($file): ?string
    {
        if (!$file || !$file->isValid()) return null;
        $dir = public_path('uploads/teams');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $ext = strtolower($file->getClientOriginalExtension());
        $fn  = time() . '_' . rand(100, 999) . '.' . $ext;
        $file->move($dir, $fn);
        return $fn;
    }
}
