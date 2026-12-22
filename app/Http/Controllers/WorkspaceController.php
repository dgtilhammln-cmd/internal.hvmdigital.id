<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Team;
use App\Models\Workspace;
use App\Models\WorkspaceActivity;
use App\Models\WorkspaceDoc;
use App\Models\WorkspaceMap;
use App\Models\WorkspaceTask;
use App\Models\WorkspaceTaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $filterType = in_array($request->query('type'), ['client', 'internal', 'archived'], true)
            ? (string) $request->query('type')
            : 'all';
        $search = trim((string) $request->query('q', ''));
        $allowedIds = Team::allowedClientIdsForSession($request);

        $query = Workspace::with('client')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
                'maps',
                'docs',
            ])
            ->orderByDesc('updated_at');

        if ($allowedIds !== null) {
            $query->where(function ($w) use ($allowedIds) {
                $w->where('type', 'internal');
                if (!empty($allowedIds)) {
                    $w->orWhereIn('client_id', $allowedIds);
                }
            });
        }

        if ($filterType === 'archived') {
            $query->where('status', 'archived');
        } else {
            $query->where('status', 'active');
            if ($filterType !== 'all') {
                $query->where('type', $filterType);
            }
        }

        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $workspaces = $query->get();

        $clientsQ = Client::where('status', 'Active')->orderBy('company_name');
        if ($allowedIds !== null) {
            empty($allowedIds) ? $clientsQ->whereRaw('1 = 0') : $clientsQ->whereIn('client_id', $allowedIds);
        }
        $clientsData = $clientsQ->get(['client_id', 'company_name', 'logo_path']);

        $cloudFolders = Schema::hasTable('company_drive_items')
            ? DB::table('company_drive_items')->where('type', 'folder')->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('workspace.index', compact('workspaces', 'clientsData', 'cloudFolders', 'filterType', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return back()->with('popup_err', 'Nama workspace wajib diisi.');
        }

        $type = $request->input('type') === 'internal' ? 'internal' : 'client';
        $clientId = $type === 'client' ? trim((string) $request->input('client_id', '')) : null;
        if ($clientId === '') {
            $clientId = null;
        }
        if ($clientId !== null && !Team::canAccessClient($request, $clientId)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }

        $folderId = $request->input('cloud_folder_id');
        $slug = Str::slug($name) ?: 'ws';
        $slug = $slug . '-' . Str::lower(Str::random(5));

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $ws = Workspace::create([
            'slug'            => $slug,
            'name'            => $name,
            'description'     => trim((string) $request->input('description', '')),
            'type'            => $type,
            'client_id'       => $clientId,
            'cloud_folder_id' => is_numeric($folderId) ? (int) $folderId : null,
            'status'          => 'active',
            'created_by'      => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'create_workspace', "Membuat workspace {$ws->name}");

        return redirect()->route('workspace.show', $ws->id)->with('popup', 'Workspace berhasil dibuat!');
    }

    public function show(Request $request, int $id): View
    {
        $workspace = $this->findAccessibleWorkspace($request, $id);
        $workspace->load([
            'client',
            'tasks' => fn ($q) => $q->orderBy('position_order')->orderByDesc('id'),
            'tasks.comments',
            'maps' => fn ($q) => $q->orderByDesc('updated_at'),
            'docs' => fn ($q) => $q->orderByDesc('updated_at'),
            'activities' => fn ($q) => $q->limit(25),
        ]);

        $teams = Team::where('status', 'Active')->orderBy('name')->get(['team_id', 'name', 'photo', 'position']);
        $teamsMap = $teams->keyBy('team_id');

        $allCloudFiles = Schema::hasTable('company_drive_items')
            ? DB::table('company_drive_items')->where('type', '!=', 'folder')->orderByDesc('id')->limit(200)->get()
            : collect();

        $cloudFolders = Schema::hasTable('company_drive_items')
            ? DB::table('company_drive_items')->where('type', 'folder')->orderBy('name')->get(['id', 'name'])
            : collect();

        $workspaceCloudFiles = $workspace->cloud_folder_id
            ? $allCloudFiles->where('parent_id', $workspace->cloud_folder_id)->values()
            : $allCloudFiles->take(40)->values();

        $notulens = collect();
        if (Schema::hasTable('meeting_ai_insights')) {
            $nq = DB::table('meeting_ai_insights as m')
                ->leftJoin('clients as c', 'm.client_id', '=', 'c.client_id')
                ->select('m.*', 'c.company_name as client_name')
                ->orderByDesc('m.id');
            if (!empty($workspace->client_id)) {
                $nq->where(function ($w) use ($workspace) {
                    $w->where('m.client_id', $workspace->client_id)
                      ->orWhereNull('m.client_id');
                });
            }
            $notulens = $nq->limit(25)->get();
        }

        $seoKeywords = [];
        if ($workspace->client && !empty($workspace->client->services_data)) {
            $svcs = json_decode((string) $workspace->client->services_data, true) ?: [];
            foreach ($svcs as $sv) {
                if (str_contains(strtolower((string) ($sv['type'] ?? '')), 'seo')) {
                    $raw = trim((string) ($sv['keywords'] ?? $sv['notes'] ?? ''));
                    if ($raw !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $raw) ?: [])));
                        $seoKeywords = array_merge($seoKeywords, $parts);
                    }
                }
            }
            $seoKeywords = array_values(array_unique($seoKeywords));
        }

        $allowedIds = Team::allowedClientIdsForSession($request);
        $clientsQ = Client::where('status', 'Active')->orderBy('company_name');
        if ($allowedIds !== null) {
            empty($allowedIds) ? $clientsQ->whereRaw('1 = 0') : $clientsQ->whereIn('client_id', $allowedIds);
        }
        $clientsData = $clientsQ->get(['client_id', 'company_name']);

        return view('workspace.show', compact(
            'workspace',
            'teams',
            'teamsMap',
            'allCloudFiles',
            'workspaceCloudFiles',
            'cloudFolders',
            'notulens',
            'seoKeywords',
            'clientsData'
        ));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $type = $request->input('type') === 'internal' ? 'internal' : 'client';
        $clientId = $type === 'client' ? trim((string) $request->input('client_id', '')) : null;
        if ($clientId === '') {
            $clientId = null;
        }
        if ($clientId !== null && !Team::canAccessClient($request, $clientId)) {
            abort(403, 'Anda tidak memiliki akses ke client ini.');
        }

        $ws->update([
            'name'            => trim((string) $request->input('name', $ws->name)) ?: $ws->name,
            'description'     => trim((string) $request->input('description', '')),
            'type'            => $type,
            'client_id'       => $clientId,
            'cloud_folder_id' => is_numeric($request->input('cloud_folder_id')) ? (int) $request->input('cloud_folder_id') : null,
            'status'          => in_array($request->input('status'), ['active', 'archived'], true) ? $request->input('status') : $ws->status,
        ]);

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $this->logActivity($ws->id, $actor, 'update_workspace', "Memperbarui info workspace {$ws->name}");

        return redirect()->route('workspace.show', $ws->id)->with('popup', 'Workspace berhasil diperbarui!');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $ws->delete();
        return redirect()->route('workspace.index')->with('popup', 'Workspace diarsipkan/dihapus.');
    }

    public function storeTask(Request $request, int $id): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'Judul task wajib diisi.'], 422);
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $task = WorkspaceTask::create([
            'workspace_id'     => $ws->id,
            'title'            => $title,
            'description'      => trim((string) $request->input('description', '')),
            'status'           => $this->validTaskStatus($request->input('status')),
            'priority'         => $this->validPriority($request->input('priority')),
            'service_label'    => trim((string) $request->input('service_label', '')) ?: null,
            'assignee_team_id' => trim((string) $request->input('assignee_team_id', '')) ?: null,
            'due_date'         => $request->input('due_date') ?: null,
            'checklist_json'   => is_array($request->input('checklist_json')) ? $request->input('checklist_json') : [],
            'cloud_file_ids'   => is_array($request->input('cloud_file_ids')) ? array_values(array_map('intval', $request->input('cloud_file_ids'))) : [],
            'created_by'       => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'create_task', "Menambah task: {$task->title}");

        return response()->json(['ok' => true, 'task' => $task->load('comments')]);
    }

    public function updateTask(Request $request, int $id, int $taskId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $task = WorkspaceTask::where('workspace_id', $ws->id)->findOrFail($taskId);

        $data = [];
        if ($request->has('title')) {
            $t = trim((string) $request->input('title', ''));
            if ($t !== '') $data['title'] = $t;
        }
        if ($request->has('description')) $data['description'] = trim((string) $request->input('description', ''));
        if ($request->has('status')) $data['status'] = $this->validTaskStatus($request->input('status'));
        if ($request->has('priority')) $data['priority'] = $this->validPriority($request->input('priority'));
        if ($request->has('service_label')) $data['service_label'] = trim((string) $request->input('service_label', '')) ?: null;
        if ($request->has('assignee_team_id')) $data['assignee_team_id'] = trim((string) $request->input('assignee_team_id', '')) ?: null;
        if ($request->has('due_date')) $data['due_date'] = $request->input('due_date') ?: null;
        if ($request->has('checklist_json')) $data['checklist_json'] = is_array($request->input('checklist_json')) ? $request->input('checklist_json') : [];
        if ($request->has('cloud_file_ids')) $data['cloud_file_ids'] = is_array($request->input('cloud_file_ids')) ? array_values(array_map('intval', $request->input('cloud_file_ids'))) : [];

        $oldStatus = $task->status;
        $task->update($data);

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        if (isset($data['status']) && $data['status'] !== $oldStatus) {
            $this->logActivity($ws->id, $actor, 'move_task', "Memindahkan task '{$task->title}' ke " . strtoupper(str_replace('_', ' ', $data['status'])));
        } else {
            $this->logActivity($ws->id, $actor, 'update_task', "Memperbarui task: {$task->title}");
        }

        return response()->json(['ok' => true, 'task' => $task->fresh('comments')]);
    }

    public function destroyTask(Request $request, int $id, int $taskId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $task = WorkspaceTask::where('workspace_id', $ws->id)->findOrFail($taskId);
        $title = $task->title;
        $task->delete();

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $this->logActivity($ws->id, $actor, 'delete_task', "Menghapus task: {$title}");

        return response()->json(['ok' => true]);
    }

    public function storeComment(Request $request, int $id, int $taskId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $task = WorkspaceTask::where('workspace_id', $ws->id)->findOrFail($taskId);
        $body = trim((string) $request->input('body', ''));
        if ($body === '') {
            return response()->json(['ok' => false, 'message' => 'Komentar kosong.'], 422);
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $comment = WorkspaceTaskComment::create([
            'task_id'     => $task->id,
            'team_id'     => $request->session()->get('team_id'),
            'author_name' => $actor,
            'body'        => $body,
        ]);

        return response()->json(['ok' => true, 'comment' => $comment]);
    }

    public function storeMap(Request $request, int $id): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $title = trim((string) $request->input('title', '')) ?: 'Mapping Baru';
        $mapType = in_array($request->input('map_type'), ['mindmap', 'sitemap', 'seo_cluster', 'funnel', 'flowchart'], true)
            ? (string) $request->input('map_type')
            : 'mindmap';

        $starterNodes = [
            ['id' => 'n_root', 'label' => $title, 'x' => 360, 'y' => 180, 'color' => '#a1ff5a', 'notes' => 'Node utama', 'cloud_file_id' => null, 'linked_task_id' => null],
        ];
        $actor = (string) $request->session()->get('admin', 'Tim HVM');

        $map = WorkspaceMap::create([
            'workspace_id' => $ws->id,
            'title'        => $title,
            'map_type'     => $mapType,
            'nodes_json'   => $starterNodes,
            'edges_json'   => [],
            'created_by'   => $actor,
            'updated_by'   => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'create_map', "Membuat mapping: {$map->title}");

        return response()->json(['ok' => true, 'map' => $map]);
    }

    public function saveMap(Request $request, int $id, int $mapId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $map = WorkspaceMap::where('workspace_id', $ws->id)->findOrFail($mapId);

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $map->update([
            'title'      => trim((string) $request->input('title', $map->title)) ?: $map->title,
            'nodes_json' => is_array($request->input('nodes_json')) ? $request->input('nodes_json') : ($map->nodes_json ?? []),
            'edges_json' => is_array($request->input('edges_json')) ? $request->input('edges_json') : ($map->edges_json ?? []),
            'updated_by' => $actor,
        ]);

        return response()->json(['ok' => true, 'map' => $map]);
    }

    public function destroyMap(Request $request, int $id, int $mapId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $map = WorkspaceMap::where('workspace_id', $ws->id)->findOrFail($mapId);
        $map->delete();

        return response()->json(['ok' => true]);
    }

    public function nodeToTask(Request $request, int $id, int $mapId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $map = WorkspaceMap::where('workspace_id', $ws->id)->findOrFail($mapId);
        $nodeId = trim((string) $request->input('node_id', ''));
        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'Label node kosong.'], 422);
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $cloudId = $request->input('cloud_file_id');
        $task = WorkspaceTask::create([
            'workspace_id'   => $ws->id,
            'title'          => $title,
            'description'    => trim((string) $request->input('notes', '')) ?: "Dibuat dari Mapping: {$map->title}",
            'status'         => 'todo',
            'priority'       => 'medium',
            'cloud_file_ids' => is_numeric($cloudId) ? [(int) $cloudId] : [],
            'map_node_id'    => $nodeId ?: null,
            'created_by'     => $actor,
        ]);

        // Link back on map node if found
        $nodes = $map->nodes_json ?? [];
        foreach ($nodes as $idx => $n) {
            if (($n['id'] ?? '') === $nodeId) {
                $nodes[$idx]['linked_task_id'] = $task->id;
            }
        }
        $map->update(['nodes_json' => $nodes, 'updated_by' => $actor]);
        $this->logActivity($ws->id, $actor, 'node_to_task', "Mengubah node '{$title}' menjadi Task #{$task->id}");

        return response()->json(['ok' => true, 'task' => $task->load('comments'), 'nodes_json' => $nodes]);
    }

    public function storeDoc(Request $request, int $id): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'Judul dokumen wajib diisi.'], 422);
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $doc = WorkspaceDoc::create([
            'workspace_id' => $ws->id,
            'title'        => $title,
            'category'     => trim((string) $request->input('category', 'brief')) ?: 'brief',
            'content'      => (string) $request->input('content', ''),
            'created_by'   => $actor,
            'updated_by'   => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'create_doc', "Membuat dokumen: {$doc->title}");

        return response()->json(['ok' => true, 'doc' => $doc]);
    }

    public function updateDoc(Request $request, int $id, int $docId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $doc = WorkspaceDoc::where('workspace_id', $ws->id)->findOrFail($docId);

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $doc->update([
            'title'      => trim((string) $request->input('title', $doc->title)) ?: $doc->title,
            'category'   => trim((string) $request->input('category', $doc->category)) ?: $doc->category,
            'content'    => (string) $request->input('content', ''),
            'updated_by' => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'update_doc', "Memperbarui dokumen: {$doc->title}");

        return response()->json(['ok' => true, 'doc' => $doc]);
    }

    public function destroyDoc(Request $request, int $id, int $docId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $doc = WorkspaceDoc::where('workspace_id', $ws->id)->findOrFail($docId);
        $doc->delete();

        return response()->json(['ok' => true]);
    }

    public function generateTasksFromNotulen(Request $request, int $id, int $notulenId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $insight = DB::table('meeting_ai_insights')->where('id', $notulenId)->first();
        if (!$insight) {
            return response()->json(['ok' => false, 'message' => 'Notulen tidak ditemukan.'], 404);
        }

        $items = $this->extractActionItems($insight);
        if (empty($items)) {
            $items = ['Tindak lanjut hasil meeting: ' . ($insight->title ?: 'Notulen #' . $notulenId)];
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $created = [];
        foreach ($items as $itemText) {
            $task = WorkspaceTask::create([
                'workspace_id' => $ws->id,
                'title'        => Str::limit($itemText, 190, ''),
                'description'  => "Sumber AI Notulen: " . ($insight->title ?? ('#' . $notulenId)),
                'status'       => 'todo',
                'priority'     => 'medium',
                'notulen_id'   => $notulenId,
                'created_by'   => $actor,
            ]);
            $created[] = $task->load('comments');
        }

        $this->logActivity($ws->id, $actor, 'notulen_tasks', "Generate " . count($created) . " task dari AI Notulen");

        return response()->json(['ok' => true, 'tasks' => $created, 'count' => count($created)]);
    }

    public function generateMapFromNotulen(Request $request, int $id, int $notulenId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $insight = DB::table('meeting_ai_insights')->where('id', $notulenId)->first();
        if (!$insight) {
            return response()->json(['ok' => false, 'message' => 'Notulen tidak ditemukan.'], 404);
        }

        $rootTitle = trim((string) ($insight->title ?: 'Meeting #' . $notulenId));
        $items = $this->extractActionItems($insight);
        if (empty($items)) {
            $items = ['Ringkasan Pembahasan', 'Action Plan Tim', 'Follow-up Client'];
        }

        $nodes = [
            ['id' => 'n_root', 'label' => Str::limit($rootTitle, 48), 'x' => 360, 'y' => 60, 'color' => '#a1ff5a', 'notes' => Str::limit(strip_tags((string) ($insight->notulen ?? '')), 300), 'cloud_file_id' => null, 'linked_task_id' => null],
        ];
        $edges = [];
        $count = min(8, count($items));
        $startX = max(40, 360 - (($count - 1) * 115));

        foreach (array_slice($items, 0, 8) as $idx => $txt) {
            $nid = 'n_' . ($idx + 1);
            $nodes[] = [
                'id'             => $nid,
                'label'          => Str::limit($txt, 46),
                'x'              => $startX + ($idx * 220),
                'y'              => 220 + (($idx % 2) * 70),
                'color'          => '#38bdf8',
                'notes'          => $txt,
                'cloud_file_id'  => null,
                'linked_task_id' => null,
            ];
            $edges[] = ['from' => 'n_root', 'to' => $nid];
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $map = WorkspaceMap::create([
            'workspace_id' => $ws->id,
            'title'        => 'Map: ' . Str::limit($rootTitle, 80),
            'map_type'     => 'mindmap',
            'nodes_json'   => $nodes,
            'edges_json'   => $edges,
            'notulen_id'   => $notulenId,
            'created_by'   => $actor,
            'updated_by'   => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'notulen_map', "Generate Mapping '{$map->title}' dari AI Notulen");

        return response()->json(['ok' => true, 'map' => $map]);
    }

    public function importDocFromNotulen(Request $request, int $id, int $notulenId): JsonResponse
    {
        $ws = $this->findAccessibleWorkspace($request, $id);
        $insight = DB::table('meeting_ai_insights')->where('id', $notulenId)->first();
        if (!$insight) {
            return response()->json(['ok' => false, 'message' => 'Notulen tidak ditemukan.'], 404);
        }

        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $body = trim((string) ($insight->notulen ?? $insight->transcript ?? ''));
        $doc = WorkspaceDoc::create([
            'workspace_id' => $ws->id,
            'title'        => 'Notulen: ' . ($insight->title ?: 'Meeting #' . $notulenId),
            'category'     => 'meeting_summary',
            'content'      => $body,
            'notulen_id'   => $notulenId,
            'created_by'   => $actor,
            'updated_by'   => $actor,
        ]);

        $this->logActivity($ws->id, $actor, 'notulen_doc', "Menyimpan AI Notulen ke Docs: {$doc->title}");

        return response()->json(['ok' => true, 'doc' => $doc]);
    }

    private function findAccessibleWorkspace(Request $request, int $id): Workspace
    {
        $ws = Workspace::findOrFail($id);
        if ($ws->type === 'client' && !empty($ws->client_id) && !Team::canAccessClient($request, $ws->client_id)) {
            abort(403, 'Anda tidak memiliki akses ke workspace client ini.');
        }
        return $ws;
    }

    private function validTaskStatus(?string $status): string
    {
        return in_array($status, ['backlog', 'todo', 'in_progress', 'review', 'done'], true) ? $status : 'todo';
    }

    private function validPriority(?string $priority): string
    {
        return in_array($priority, ['low', 'medium', 'high', 'urgent'], true) ? $priority : 'medium';
    }

    private function extractActionItems(object $insight): array
    {
        $raw = $insight->action_items ?? '';
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $out = [];
                foreach ($decoded as $item) {
                    if (is_string($item) && trim($item) !== '') {
                        $out[] = trim($item);
                    } elseif (is_array($item)) {
                        $txt = trim((string) ($item['task'] ?? $item['action'] ?? $item['title'] ?? $item['item'] ?? ''));
                        if ($txt !== '') $out[] = $txt;
                    }
                }
                if (!empty($out)) return array_slice($out, 0, 12);
            }
            $lines = preg_split('/\r?\n+/', $raw) ?: [];
            $clean = array_values(array_filter(array_map(fn ($l) => trim(preg_replace('/^[\-\*\d\.\)\s]+/', '', $l)), $lines)));
            if (!empty($clean)) return array_slice($clean, 0, 12);
        }

        $notulen = trim((string) ($insight->notulen ?? ''));
        if ($notulen !== '') {
            $lines = preg_split('/\r?\n+/', $notulen) ?: [];
            $bullets = [];
            foreach ($lines as $l) {
                $t = trim($l);
                if (preg_match('/^[\-\*\•\d\.]/', $t)) {
                    $c = trim(preg_replace('/^[\-\*\•\d\.\)\s]+/', '', $t));
                    if (mb_strlen($c) >= 5) $bullets[] = $c;
                }
            }
            if (!empty($bullets)) return array_slice($bullets, 0, 10);
        }

        return [];
    }

    private function logActivity(int $workspaceId, string $actor, string $action, string $summary): void
    {
        try {
            WorkspaceActivity::create([
                'workspace_id' => $workspaceId,
                'actor_name'   => mb_substr($actor, 0, 120),
                'action'       => mb_substr($action, 0, 60),
                'summary'      => mb_substr($summary, 0, 255),
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
        }
    }
}

