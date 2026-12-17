<?php

namespace App\Http\Controllers;

use App\Services\McpToolExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class McpGatewayController extends Controller
{
    public function handle(Request $request, string $slug, McpToolExecutor $mcp): JsonResponse
    {
        $cfg = $mcp->getConfig();
        if (!$cfg['enabled'] || $cfg['slug'] === '' || !hash_equals($cfg['slug'], $slug)) {
            abort(404);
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

            return response()->json([
                'jsonrpc' => '2.0',
                'id'      => $rpcId,
                'result'  => [
                    'isError' => !($res['ok'] ?? false),
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => (string) ($res['receipt'] ?? json_encode($res)),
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
