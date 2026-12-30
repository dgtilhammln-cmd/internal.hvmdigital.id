<?php

namespace App\Http\Controllers;

use App\Services\McpToolExecutor;
use App\Support\SecurityAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class McpGatewayController extends Controller
{
    public function handle(Request $request, string $slug, McpToolExecutor $mcp): JsonResponse
    {
        $cfg = $mcp->getConfig();
        if (!$cfg['enabled'] || $cfg['slug'] === '' || !hash_equals($cfg['slug'], $slug)) {
            abort(404);
        }

        $ip = (string) $request->ip();
        $lockKey = 'mcp_401_lock:' . $ip;
        if (Cache::has($lockKey)) {
            return response()->json(['error' => 'Too Many Requests', 'message' => 'IP locked temporarily due to repeated invalid tokens.'], 429);
        }

        $authHeader = (string) $request->header('Authorization', '');
        $bearer = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : '';

        $authorized = false;
        if ($bearer !== '' && $cfg['token'] !== '' && hash_equals($cfg['token'], $bearer)) {
            $authorized = true;
        } elseif ($bearer !== '' && str_starts_with($bearer, 'hvmoauth_')) {
            $tok = DB::table('mcp_oauth_tokens')
                ->where('token_hash', hash('sha256', $bearer))
                ->whereNull('revoked_at')
                ->first();
            if ($tok && !now()->isAfter($tok->expires_at)) {
                $team = DB::table('teams')->where('team_id', $tok->team_id)->first();
                if ($team && (!isset($team->status) || strtolower((string) $team->status) === 'active') && strtolower((string) $team->role) === 'super_admin') {
                    $authorized = true;
                    DB::table('mcp_oauth_tokens')->where('id', $tok->id)->update(['last_used_at' => now()]);
                }
            }
        }

        if (!$authorized) {
            if ($bearer !== '') {
                $cntKey = 'mcp_401_cnt:' . $ip;
                $fails = (int) Cache::get($cntKey, 0) + 1;
                Cache::put($cntKey, $fails, now()->addMinutes(15));
                SecurityAudit::log('mcp_invalid_token', null, 'MCP Gateway', '/api/gw/' . substr($slug, 0, 8) . '...', "Token MCP tidak valid (percobaan #{$fails})", $request);
                if ($fails >= 10) {
                    Cache::put($lockKey, true, now()->addMinutes(15));
                    SecurityAudit::log('mcp_ip_lockout', null, 'MCP Gateway', '/api/gw/' . substr($slug, 0, 8) . '...', 'IP diblokir 15 menit karena brute-force token MCP.', $request);
                }
            }
            $metaUrl = url('/.well-known/oauth-protected-resource');
            return response()
                ->json(['error' => 'Unauthorized', 'message' => 'Login Super Admin required'], 401)
                ->header('WWW-Authenticate', 'Bearer resource_metadata="' . $metaUrl . '"');
        }

        if ($request->isMethod('get')) {
            return response()->json([
                'name'     => 'hvm-digital-internal-mcp',
                'version'  => '1.0.0',
                'protocol' => '2024-11-05',
                'status'   => 'ready',
            ]);
        }

        $rpcId  = $request->input('id');
        $method = (string) $request->input('method', '');
        $params = (array) $request->input('params', []);

        if ($method === 'initialize') {
            return response()->json([
                'jsonrpc' => '2.0',
                'id'      => $rpcId,
                'result'  => [
                    'protocolVersion' => '2024-11-05',
                    'capabilities'    => ['tools' => ['listChanged' => false]],
                    'serverInfo'      => ['name' => 'hvm-digital-mcp', 'version' => '1.0.0'],
                ],
            ]);
        }

        if ($method === 'notifications/initialized' || $method === 'ping') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $rpcId, 'result' => (object) []]);
        }

        if ($method === 'tools/list') {
            return response()->json([
                'jsonrpc' => '2.0',
                'id'      => $rpcId,
                'result'  => ['tools' => $mcp->toolsSchema()],
            ]);
        }

        if ($method === 'tools/call') {
            $toolName = (string) ($params['name'] ?? '');
            $args     = (array) ($params['arguments'] ?? []);
            $res      = $mcp->execute($toolName, $args, (string) $request->ip());

            $text = (string) ($res['receipt'] ?? '');
            if (isset($res['data'])) {
                $jsonData = json_encode($res['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $text = ($text !== '' ? $text . "\n\n" : '') . $jsonData;
            } elseif ($text === '') {
                $text = (string) json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            return response()->json([
                'jsonrpc' => '2.0',
                'id'      => $rpcId,
                'result'  => [
                    'isError' => !($res['ok'] ?? false),
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $text,
                        ],
                    ],
                    'structuredContent' => $res,
                ],
            ]);
        }

        return response()->json([
            'jsonrpc' => '2.0',
            'id'      => $rpcId,
            'error'   => ['code' => -32601, 'message' => "Method '{$method}' not found"],
        ], 400);
    }
}
