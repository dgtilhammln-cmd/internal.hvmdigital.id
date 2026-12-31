<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Team;
use App\Support\PageAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
        if (!$isSuper) {
            $q->where('team_id', '!=', '0001');
        }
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
        $pageOptions = PageAccess::PAGES;
        $defaultStaffPages = PageAccess::defaultStaffKeys();
        $allClients = Client::orderBy('company_name')->get(['client_id', 'company_name', 'status']);

        return view('teams.index', compact('teams', 'isSuper', 'nextId', 'search', 'pageOptions', 'defaultStaffPages', 'allClients'));
    }

    public function detail(Request $request, string $teamId): View
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        if (!$isSuper && $teamId === '0001') {
            abort(404);
        }
        $team = Team::where('team_id', $teamId)->firstOrFail();
        $sessTeamId = trim((string) ($request->session()->get('team_id') ?? ''));
        $isOwnSuperProfile = $isSuper && ($sessTeamId === $team->team_id);

        $handledClients = Client::where('pic_team', $team->name)
            ->orderByDesc('client_id')
            ->get(['client_id', 'company_name', 'status', 'sector', 'services_data']);

        $meetings = [];
        if (Schema::hasTable('events')) {
            $cols = Schema::getColumnListing('events');
            if (in_array('teams_involved', $cols, true)) {
                $sel = array_values(array_intersect([
                    'id', 'title', 'event_date', 'time_start', 'meeting_type',
                    'meeting_mode', 'location', 'target_name', 'log_hasil',
                ], $cols));
                $meetings = DB::table('events')
                    ->whereRaw('FIND_IN_SET(?, teams_involved) > 0', [$team->name])
                    ->orderByDesc('event_date')
                    ->limit(30)
                    ->get($sel);
            }
        }

        return view('teams.detail', compact('team', 'isSuper', 'isOwnSuperProfile', 'handledClients', 'meetings'));
    }

    public function impersonate(Request $request, string $teamId): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }
        $target = Team::where('team_id', $teamId)->firstOrFail();
        if (($target->role ?? '') === 'super_admin') {
            return back()->with('popup', 'Tidak perlu impersonate akun Super Admin lain.');
        }

        if (!$request->session()->has('impersonator')) {
            $request->session()->put('impersonator', [
                'admin'   => $request->session()->get('admin'),
                'role'    => $request->session()->get('role'),
                'team_id' => $request->session()->get('team_id'),
            ]);
        }

        $request->session()->put([
            'admin'      => $target->name,
            'role'       => $target->role ?: 'staff',
            'team_id'    => $target->team_id,
            'hvm_locked' => false,
        ]);

        return redirect()->route('dashboard')->with('popup', 'Sekarang melihat sebagai ' . $target->name);
    }

    public function leaveImpersonate(Request $request): RedirectResponse
    {
        $orig = $request->session()->pull('impersonator');
        if (!is_array($orig) || ($orig['role'] ?? '') !== 'super_admin') {
            return redirect()->route('dashboard');
        }

        $request->session()->put([
            'admin'      => $orig['admin'],
            'role'       => $orig['role'],
            'team_id'    => $orig['team_id'] ?? null,
            'hvm_locked' => false,
        ]);

        return redirect()->route('teams.index')->with('popup', 'Kembali ke akun Super Admin.');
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

        $photo  = $this->uploadPhoto($request->file('photo'), 1000);
        $idCard = $this->uploadPhoto($request->file('id_card'), 1600);

        $role   = in_array($request->input('role'), ['staff', 'admin', 'super_admin'], true) ? $request->input('role') : 'admin';
        $status = in_array($request->input('status'), ['active', 'inactive'], true) ? $request->input('status') : 'active';
        $pass   = trim((string) $request->input('password', ''));
        $allowedPages = null;
        if ($role !== 'super_admin' && $request->boolean('allowed_pages_submitted')) {
            $allowedPages = PageAccess::sanitize((array) $request->input('allowed_pages', []));
        }
        $clientScope = ($role !== 'super_admin' && $request->input('client_access_scope') === 'selected') ? 'selected' : 'all';
        $allowedClients = $clientScope === 'selected'
            ? array_values(array_unique(array_filter(array_map('strval', (array) $request->input('allowed_clients', [])))))
            : [];
        $prospectScope = ($role !== 'super_admin' && $request->input('prospect_scope') === 'own') ? 'own' : 'all';

        Team::create([
            'team_id'             => $teamId,
            'name'                => trim((string) $request->input('name')),
            'position'            => trim((string) $request->input('position', '')),
            'phone'               => trim((string) $request->input('phone', '')),
            'jobdesk'             => trim((string) $request->input('jobdesk', '')),
            'education'           => trim((string) $request->input('education', '')),
            'start_date'          => $request->input('start_date') ?: null,
            'end_date'            => $request->input('end_date') ?: null,
            'whatsapp'            => trim((string) $request->input('whatsapp', '')),
            'domicile'            => trim((string) $request->input('domicile', '')),
            'email'               => trim((string) $request->input('email', '')),
            'password'            => Hash::make($pass !== '' ? $pass : 'hvm12345'),
            'role'                => $role,
            'allowed_pages'       => $allowedPages,
            'client_access_scope' => $clientScope,
            'allowed_clients'     => $allowedClients,
            'prospect_scope'      => $prospectScope,
            'status'              => $status,
            'photo'               => $photo,
            'id_card'             => $idCard,
        ]);

        return redirect()->route('teams.index')->with('popup', 'Anggota tim berhasil ditambahkan!');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }

        $team   = Team::findOrFail($id);
        $role   = in_array($request->input('role'), ['staff', 'admin', 'super_admin'], true) ? $request->input('role') : 'admin';
        $status = in_array($request->input('status'), ['active', 'inactive'], true) ? $request->input('status') : 'active';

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
            'role'       => $role,
            'status'     => $status,
        ];

        if ($role === 'super_admin') {
            $data['allowed_pages'] = null;
            $data['client_access_scope'] = 'all';
            $data['allowed_clients'] = [];
            $data['prospect_scope'] = 'all';
        } elseif ($request->boolean('allowed_pages_submitted')) {
            $data['allowed_pages'] = PageAccess::sanitize((array) $request->input('allowed_pages', []));
            $data['client_access_scope'] = $request->input('client_access_scope') === 'selected' ? 'selected' : 'all';
            $data['allowed_clients'] = $data['client_access_scope'] === 'selected'
                ? array_values(array_unique(array_filter(array_map('strval', (array) $request->input('allowed_clients', [])))))
                : [];
            $data['prospect_scope'] = $request->input('prospect_scope') === 'own' ? 'own' : 'all';
        }

        $newPass = trim((string) $request->input('password', ''));
        if ($newPass !== '') {
            $data['password'] = Hash::make($newPass);
        }

        if ($newPass !== '' || $team->role !== $role || $team->status !== $status || ($role !== 'super_admin' && $request->boolean('allowed_pages_submitted'))) {
            $data['token_version'] = (int) ($team->token_version ?? 1) + 1;
            if ($team->team_id === $request->session()->get('team_id')) {
                $request->session()->put('token_version', $data['token_version']);
            }
        }

        $photo = $this->uploadPhoto($request->file('photo'), 1000);
        if ($photo !== null) {
            $data['photo'] = $photo;
        }

        $idCard = $this->uploadPhoto($request->file('id_card'), 1600);
        if ($idCard !== null) {
            $data['id_card'] = $idCard;
        }

        $team->update($data);
        PageAccess::forgetCache($team->team_id);

        return redirect()->route('teams.index')->with('popup', 'Data anggota tim diperbarui!');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        if ($request->session()->get('role') !== 'super_admin') {
            abort(403);
        }
        Team::where('team_id', $id)->delete();
        PageAccess::forgetCache($id);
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

    private function uploadPhoto(?UploadedFile $file, int $maxDim = 1000): ?string
    {
        if (!$file || !$file->isValid()) return null;
        $dir = public_path('uploads/teams');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        $ext  = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $tmp  = $file->getRealPath();

        if (function_exists('imagewebp') && $tmp) {
            $img = null;
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true) || in_array($ext, ['jpg', 'jpeg'], true)) {
                $img = @imagecreatefromjpeg($tmp);
            } elseif ($mime === 'image/png' || $ext === 'png') {
                $img = @imagecreatefrompng($tmp);
                if ($img) {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                }
            } elseif ($mime === 'image/webp' || $ext === 'webp') {
                $img = @imagecreatefromwebp($tmp);
            } elseif ($mime === 'image/gif' || $ext === 'gif') {
                $img = @imagecreatefromgif($tmp);
            }

            if ($img) {
                $w = imagesx($img);
                $h = imagesy($img);
                if ($w > $maxDim) {
                    $nh = (int) round($h * $maxDim / $w);
                    $r  = imagecreatetruecolor($maxDim, $nh);
                    imagealphablending($r, false);
                    imagesavealpha($r, true);
                    imagecopyresampled($r, $img, 0, 0, 0, 0, $maxDim, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $r;
                }
                $fn = time() . '_' . rand(100, 999) . '.webp';
                if (@imagewebp($img, $dir . DIRECTORY_SEPARATOR . $fn, 82)) {
                    imagedestroy($img);
                    return $fn;
                }
                imagedestroy($img);
            }
        }

        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? $ext : 'jpg';
        $fn = time() . '_' . rand(100, 999) . '.' . $safeExt;
        $file->move($dir, $fn);
        return $fn;
    }
}
