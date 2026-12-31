<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PasskeyController extends Controller
{
    public static function ensureTable(): void
    {
        if (!Schema::hasTable('user_passkeys')) {
            Schema::create('user_passkeys', function (Blueprint $t) {
                $t->id();
                $t->string('team_id', 32)->index();
                $t->string('credential_id', 512)->unique();
                $t->text('public_key_pem');
                $t->unsignedBigInteger('sign_count')->default(0);
                $t->string('device_name', 120)->default('Perangkat Biometrik');
                $t->timestamp('last_used_at')->nullable();
                $t->timestamps();
            });
        }
    }

    private function rpId(Request $request): string
    {
        $host = strtolower((string) $request->getHost());
        return preg_replace('/:\d+$/', '', $host) ?: 'localhost';
    }

    private function b64uEncode(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private function b64uDecode(string $str): string
    {
        $pad = strlen($str) % 4;
        if ($pad) $str .= str_repeat('=', 4 - $pad);
        return (string) base64_decode(strtr($str, '-_', '+/'), true);
    }

    public function list(Request $request): JsonResponse
    {
        self::ensureTable();
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        if ($teamId === '') {
            return response()->json(['ok' => true, 'passkeys' => []]);
        }
        $rows = DB::table('user_passkeys')
            ->where('team_id', $teamId)
            ->orderByDesc('id')
            ->get(['id', 'device_name', 'last_used_at', 'created_at']);
        return response()->json(['ok' => true, 'passkeys' => $rows]);
    }

    public function registerOptions(Request $request): JsonResponse
    {
        self::ensureTable();
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        $name = trim((string) ($request->session()->get('admin') ?? 'User'));
        if ($teamId === '') {
            return response()->json(['ok' => false, 'message' => 'Passkey hanya tersedia untuk akun tim.'], 422);
        }

        $challenge = random_bytes(32);
        $request->session()->put('webauthn_reg_challenge', $this->b64uEncode($challenge));

        $exclude = DB::table('user_passkeys')
            ->where('team_id', $teamId)
            ->pluck('credential_id')
            ->map(fn ($id) => ['type' => 'public-key', 'id' => $id])
            ->values()
            ->all();

        return response()->json([
            'ok'      => true,
            'options' => [
                'challenge' => $this->b64uEncode($challenge),
                'rp'        => ['name' => 'HVM Digital', 'id' => $this->rpId($request)],
                'user'      => [
                    'id'          => $this->b64uEncode('hvm_team_' . $teamId),
                    'name'        => $name,
                    'displayName' => $name,
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7], // ES256 (P-256)
                ],
                'authenticatorSelection' => [
                    'authenticatorAttachment' => 'platform',
                    'userVerification'        => 'required',
                    'residentKey'             => 'preferred',
                ],
                'timeout'            => 60000,
                'attestation'        => 'none',
                'excludeCredentials' => $exclude,
            ],
        ]);
    }

    public function registerVerify(Request $request): JsonResponse
    {
        self::ensureTable();
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        if ($teamId === '') {
            return response()->json(['ok' => false, 'message' => 'Sesi tidak valid.'], 403);
        }

        $expectedChallenge = (string) $request->session()->pull('webauthn_reg_challenge', '');
        if ($expectedChallenge === '') {
            return response()->json(['ok' => false, 'message' => 'Challenge pendaftaran kedaluwarsa.'], 422);
        }

        $clientDataRaw = $this->b64uDecode((string) $request->input('clientDataJSON', ''));
        $clientData = json_decode($clientDataRaw, true);
        if (!is_array($clientData) || ($clientData['type'] ?? '') !== 'webauthn.create') {
            return response()->json(['ok' => false, 'message' => 'Tipe clientData tidak valid.'], 422);
        }
        if (!hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            return response()->json(['ok' => false, 'message' => 'Challenge tidak cocok.'], 422);
        }

        $spkiB64 = (string) $request->input('publicKeySpki', '');
        $spkiBin = $spkiB64 !== '' ? $this->b64uDecode($spkiB64) : '';
        if ($spkiBin === '') {
            return response()->json(['ok' => false, 'message' => 'Browser tidak mengirimkan Public Key SPKI. Gunakan Chrome/Safari/Edge terbaru.'], 422);
        }

        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spkiBin), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $pubRes = @openssl_pkey_get_public($pem);
        if (!$pubRes) {
            return response()->json(['ok' => false, 'message' => 'Public Key tidak valid.'], 422);
        }

        $credId = trim((string) $request->input('credentialId', ''));
        if ($credId === '') {
            return response()->json(['ok' => false, 'message' => 'Credential ID kosong.'], 422);
        }

        $deviceName = trim(strip_tags((string) $request->input('device_name', '')));
        if ($deviceName === '') {
            $ua = (string) $request->userAgent();
            $deviceName = str_contains($ua, 'iPhone') ? 'iPhone Face ID'
                : (str_contains($ua, 'Mac') ? 'Mac Touch ID'
                : (str_contains($ua, 'Android') ? 'Android Fingerprint'
                : (str_contains($ua, 'Windows') ? 'Windows Hello' : 'Perangkat Biometrik')));
        }

        DB::table('user_passkeys')->insert([
            'team_id'        => $teamId,
            'credential_id'  => $credId,
            'public_key_pem' => $pem,
            'sign_count'     => 0,
            'device_name'    => mb_substr($deviceName, 0, 120),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return response()->json(['ok' => true, 'message' => "Passkey biometrik \"{$deviceName}\" berhasil didaftarkan!"]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        self::ensureTable();
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        if ($teamId === '') {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }
        DB::table('user_passkeys')->where('id', $id)->where('team_id', $teamId)->delete();
        return response()->json(['ok' => true, 'message' => 'Passkey berhasil dihapus.']);
    }

    public function loginOptions(Request $request): JsonResponse
    {
        self::ensureTable();
        $challenge = random_bytes(32);
        $request->session()->put('webauthn_auth_challenge', $this->b64uEncode($challenge));

        return response()->json([
            'ok'      => true,
            'options' => [
                'challenge'        => $this->b64uEncode($challenge),
                'rpId'             => $this->rpId($request),
                'userVerification' => 'required',
                'timeout'          => 60000,
            ],
        ]);
    }

    public function loginVerify(Request $request): JsonResponse
    {
        self::ensureTable();
        $expectedChallenge = (string) $request->session()->pull('webauthn_auth_challenge', '');
        if ($expectedChallenge === '') {
            return response()->json(['ok' => false, 'message' => 'Challenge login kedaluwarsa. Coba lagi.'], 422);
        }

        $credId = trim((string) $request->input('credentialId', ''));
        $row = DB::table('user_passkeys')->where('credential_id', $credId)->first();
        if (!$row) {
            return response()->json(['ok' => false, 'message' => 'Perangkat passkey tidak dikenali.'], 404);
        }

        $team = Team::where('team_id', $row->team_id)->first();
        if (!$team || ($team->status ?? 'active') !== 'active') {
            return response()->json(['ok' => false, 'message' => 'Akun tidak aktif.'], 403);
        }

        $clientDataRaw = $this->b64uDecode((string) $request->input('clientDataJSON', ''));
        $clientData = json_decode($clientDataRaw, true);
        if (!is_array($clientData) || ($clientData['type'] ?? '') !== 'webauthn.get') {
            return response()->json(['ok' => false, 'message' => 'Verifikasi biometrik tidak valid.'], 422);
        }
        if (!hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            return response()->json(['ok' => false, 'message' => 'Challenge tidak cocok.'], 422);
        }

        $authDataBin = $this->b64uDecode((string) $request->input('authenticatorData', ''));
        $sigBin      = $this->b64uDecode((string) $request->input('signature', ''));
        if (strlen($authDataBin) < 37 || $sigBin === '') {
            return response()->json(['ok' => false, 'message' => 'Data autentikator tidak lengkap.'], 422);
        }

        // Verify RP ID hash matches this domain (100% anti-phishing)
        $rpHash = substr($authDataBin, 0, 32);
        if (!hash_equals(hash('sha256', $this->rpId($request), true), $rpHash)) {
            return response()->json(['ok' => false, 'message' => 'Domain tidak cocok dengan passkey.'], 403);
        }

        // Verify User Present (bit 0) flag
        $flags = ord($authDataBin[32]);
        if (($flags & 0x01) === 0) {
            return response()->json(['ok' => false, 'message' => 'Verifikasi pengguna tidak terdeteksi.'], 422);
        }

        // Verify cryptographic signature using stored PEM public key
        $signedData = $authDataBin . hash('sha256', $clientDataRaw, true);
        $ok = openssl_verify($signedData, $sigBin, $row->public_key_pem, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            return response()->json(['ok' => false, 'message' => 'Tanda tangan biometrik tidak valid.'], 403);
        }

        // Update monotonic sign_count (replay protection)
        $newCount = unpack('N', substr($authDataBin, 33, 4))[1] ?? 0;
        if ($newCount > 0 && $row->sign_count > 0 && $newCount <= $row->sign_count) {
            return response()->json(['ok' => false, 'message' => 'Potensi kloning passkey terdeteksi.'], 403);
        }
        DB::table('user_passkeys')->where('id', $row->id)->update([
            'sign_count'   => max((int) $row->sign_count, (int) $newCount),
            'last_used_at' => now(),
            'updated_at'   => now(),
        ]);

        // Log user in
        $tv = (int) ($team->token_version ?? 0);
        $request->session()->regenerate();
        $request->session()->put([
            'admin'         => $team->name,
            'role'          => $team->role ?? 'admin',
            'team_id'       => $team->team_id,
            'token_version' => $tv,
            'hvm_locked'    => false,
        ]);
        Cookie::queue('hvm_stay_token', Crypt::encryptString(json_encode([
            'type' => 'team',
            'id'   => $team->team_id,
            'tv'   => $tv,
        ])), 43200, '/', null, $request->isSecure(), true, false, 'lax');

        // Fire Login Alert email if new IP/device
        app(AuthController::class)->maybeSendLoginAlert($request, $team);

        return response()->json(['ok' => true, 'redirect' => route('dashboard')]);
    }
}
