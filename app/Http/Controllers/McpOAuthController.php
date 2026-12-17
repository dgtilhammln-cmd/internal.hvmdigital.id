<?php

namespace App\Http\Controllers;

use App\Services\McpToolExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class McpOAuthController extends Controller
{
    public function protectedResourceMetadata(Request $request, McpToolExecutor $mcp): JsonResponse
    {
        $cfg = $mcp->getConfig();
        $base = rtrim(url('/'), '/');
        $resource = $cfg['slug'] !== '' ? ($base . '/api/gw/' . $cfg['slug']) : $base;

        return response()->json([
            'resource'                 => $resource,
            'authorization_servers'    => [$base],
            'bearer_methods_supported' => ['header'],
            'scopes_supported'         => ['mcp:tools'],
        ]);
    }

    public function authorizationServerMetadata(): JsonResponse
    {
        $base = rtrim(url('/'), '/');

        return response()->json([
            'issuer'                                => $base,
            'authorization_endpoint'                => $base . '/oauth/authorize',
            'token_endpoint'                        => $base . '/api/oauth/token',
            'registration_endpoint'                 => $base . '/api/oauth/register',
            'response_types_supported'              => ['code'],
            'grant_types_supported'                 => ['authorization_code'],
            'token_endpoint_auth_methods_supported' => ['none', 'client_secret_post'],
            'code_challenge_methods_supported'      => ['S256', 'plain'],
            'scopes_supported'                      => ['mcp:tools'],
        ]);
    }

    public function registerClient(Request $request): JsonResponse
    {
        $clientName   = trim((string) $request->input('client_name', 'MCP Client'));
        $redirectUris = (array) $request->input('redirect_uris', []);

        return response()->json([
            'client_id'                  => 'hvm_mcp_' . bin2hex(random_bytes(12)),
            'client_name'                => $clientName,
            'redirect_uris'              => $redirectUris,
            'token_endpoint_auth_method' => 'none',
            'grant_types'                => ['authorization_code'],
            'response_types'             => ['code'],
        ], 201);
    }

    public function authorizeForm(Request $request): View
    {
        $role = (string) $request->session()->get('role', '');
        if ($role !== 'super_admin') {
            abort(403, 'Akses ditolak. Hanya role Super Admin yang dapat menghubungkan Voice-to-MCP.');
        }

        $redirectUri         = (string) $request->query('redirect_uri', '');
        if ($redirectUri !== '' && !$this->isAllowedRedirectUri($redirectUri)) {
            abort(400, 'Redirect URI tidak diizinkan.');
        }
        $state               = (string) $request->query('state', '');
        $clientId            = (string) $request->query('client_id', 'MCP Client');
        $codeChallenge       = (string) $request->query('code_challenge', '');
        $codeChallengeMethod = (string) $request->query('code_challenge_method', 'S256');
        $adminName           = (string) $request->session()->get('admin', 'Super Admin');

        return view('mcp.authorize', compact(
            'redirectUri',
            'state',
            'clientId',
            'codeChallenge',
            'codeChallengeMethod',
            'adminName'
        ));
    }

    public function approve(Request $request): View
    {
        $role   = (string) $request->session()->get('role', '');
        $teamId = (string) $request->session()->get('team_id', '');
        if ($role !== 'super_admin' || $teamId === '') {
            abort(403, 'Hanya Super Admin yang dapat mengotorisasi koneksi MCP.');
        }

        $redirectUri         = trim((string) $request->input('redirect_uri', ''));
        $state               = (string) $request->input('state', '');
        $clientId            = trim((string) $request->input('client_id', 'MCP Client'));
        $codeChallenge       = trim((string) $request->input('code_challenge', ''));
        $codeChallengeMethod = trim((string) $request->input('code_challenge_method', 'S256'));

        if ($redirectUri === '' || !$this->isAllowedRedirectUri($redirectUri)) {
            abort(400, 'Invalid or untrusted redirect_uri');
        }

        $rawCode = 'hvmcode_' . bin2hex(random_bytes(24));
        DB::table('mcp_oauth_codes')->insert([
            'code_hash'             => hash('sha256', $rawCode),
            'team_id'               => $teamId,
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,
            'code_challenge'        => $codeChallenge ?: null,
            'code_challenge_method' => in_array($codeChallengeMethod, ['S256', 'plain'], true) ? $codeChallengeMethod : 'S256',
            'expires_at'            => now()->addMinutes(10),
        ]);

        $sep = str_contains($redirectUri, '?') ? '&' : '?';
        $target = $redirectUri . $sep . http_build_query(array_filter([
            'code'  => $rawCode,
            'state' => $state !== '' ? $state : null,
        ], fn($v) => $v !== null));

        return view('mcp.callback_redirect', compact('target'));
    }

    public function token(Request $request): JsonResponse
    {
        $grantType    = (string) $request->input('grant_type', '');
        $rawCode      = (string) $request->input('code', '');
        $redirectUri  = (string) $request->input('redirect_uri', '');
        $codeVerifier = (string) $request->input('code_verifier', '');

        if ($grantType !== 'authorization_code' || $rawCode === '') {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $row = DB::table('mcp_oauth_codes')
            ->where('code_hash', hash('sha256', $rawCode))
            ->whereNull('used_at')
            ->first();

        if (!$row || now()->isAfter($row->expires_at)) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }

        if ($redirectUri !== '' && $row->redirect_uri !== $redirectUri) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }

        if (!empty($row->code_challenge)) {
            if ($codeVerifier === '') {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'Missing code_verifier'], 400);
            }
            $computed = $row->code_challenge_method === 'plain'
                ? $codeVerifier
                : rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
            if (!hash_equals((string) $row->code_challenge, $computed)) {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'PKCE verification failed'], 400);
            }
        }

        $team = DB::table('teams')->where('team_id', $row->team_id)->first();
        if (!$team || (isset($team->status) && strtolower((string) $team->status) !== 'active') || strtolower((string) $team->role) !== 'super_admin') {
            return response()->json(['error' => 'access_denied', 'error_description' => 'Super Admin role required'], 403);
        }

        DB::table('mcp_oauth_codes')->where('id', $row->id)->update(['used_at' => now()]);

        $accessToken = 'hvmoauth_' . bin2hex(random_bytes(28));
        DB::table('mcp_oauth_tokens')->insert([
            'token_hash'  => hash('sha256', $accessToken),
            'team_id'     => $row->team_id,
            'role'        => 'super_admin',
            'client_name' => $row->client_id,
            'expires_at'  => now()->addDays(90),
        ]);

        return response()->json([
            'access_token' => $accessToken,
            'token_type'   => 'Bearer',
            'expires_in'   => 90 * 86400,
            'scope'        => 'mcp:tools',
        ]);
    }

    private function isAllowedRedirectUri(string $uri): bool
    {
        $parts = parse_url($uri);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        $host   = strtolower($parts['host']);

        if (in_array($host, ['localhost', '127.0.0.1'], true) && in_array($scheme, ['http', 'https'], true)) {
            return true;
        }
        if ($scheme !== 'https') {
            return false;
        }

        $allowedDomains = [
            'claude.ai',
            'anthropic.com',
            'chatgpt.com',
            'openai.com',
            'gemini.google.com',
            'google.com',
            'cursor.sh',
            'hvmdigital.id',
        ];
        foreach ($allowedDomains as $dom) {
            if ($host === $dom || str_ends_with($host, '.' . $dom)) {
                return true;
            }
        }
        return false;
    }
}
