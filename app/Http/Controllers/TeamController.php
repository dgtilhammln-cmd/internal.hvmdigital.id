<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $teams   = Team::orderBy('name')->get();
        $maxId   = Team::selectRaw('MAX(CAST(team_id AS UNSIGNED)) AS m')->value('m');
        $nextId  = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        return view('teams.index', compact('teams', 'isSuper', 'nextId'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }

        $maxId  = Team::selectRaw('MAX(CAST(team_id AS UNSIGNED)) AS m')->value('m');
        $teamId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

        $photo = $this->uploadPhoto($request->file('photo'));

        Team::create([
            'team_id'   => $teamId,
            'name'      => trim((string) $request->input('name')),
            'position'  => trim((string) $request->input('position', '')),
            'jobdesk'   => trim((string) $request->input('jobdesk', '')),
            'education' => trim((string) $request->input('education', '')),
            'whatsapp'  => trim((string) $request->input('whatsapp', '')),
            'domicile'  => trim((string) $request->input('domicile', '')),
            'email'     => trim((string) $request->input('email', '')),
            'password'  => Hash::make((string) $request->input('password', 'hvm12345')),
            'role'      => $request->input('role', 'admin'),
            'status'    => 'active',
            'photo'     => $photo,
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
            'name'      => trim((string) $request->input('name')),
            'position'  => trim((string) $request->input('position', '')),
            'jobdesk'   => trim((string) $request->input('jobdesk', '')),
            'education' => trim((string) $request->input('education', '')),
            'whatsapp'  => trim((string) $request->input('whatsapp', '')),
            'domicile'  => trim((string) $request->input('domicile', '')),
            'email'     => trim((string) $request->input('email', '')),
            'role'      => $request->input('role', 'admin'),
            'status'    => $request->input('status', 'active'),
        ];

        $newPass = (string) $request->input('password', '');
        if ($newPass !== '') {
            $data['password'] = Hash::make($newPass);
        }

        $photo = $this->uploadPhoto($request->file('photo'));
        if ($photo !== null) {
            $data['photo'] = $photo;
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
