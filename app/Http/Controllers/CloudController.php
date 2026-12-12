<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CloudController extends Controller
{
    public function index(): View
    {
        return view('cloud.index');
    }

    public function list(Request $request): JsonResponse
    {
        $parentId = $request->query('parent_id') ? (int) $request->query('parent_id') : null;
        $search = trim((string) $request->query('q', ''));
        $cat = trim((string) $request->query('category', ''));

        $breadcrumbs = [];
        $cur = $parentId;
        $guard = 0;
        while ($cur && $guard++ < 15) {
            $node = DB::table('company_drive_items')->where('id', $cur)->where('type', 'folder')->first(['id', 'parent_id', 'name']);
            if (!$node) break;
            array_unshift($breadcrumbs, ['id' => $node->id, 'name' => $node->name]);
            $cur = $node->parent_id;
        }

        $query = DB::table('company_drive_items')->orderByRaw("type = 'folder' DESC")->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        } else {
            if ($parentId) {
                $query->where('parent_id', $parentId);
            } else {
                $query->whereNull('parent_id');
            }
        }
        if ($cat !== '' && $cat !== 'All') {
            $query->where('category', $cat);
        }

        $items = $query->get();
        $folderIds = $items->where('type', 'folder')->pluck('id')->all();
        $counts = !empty($folderIds)
            ? DB::table('company_drive_items')
                ->select('parent_id', DB::raw('COUNT(*) as total'))
                ->whereIn('parent_id', $folderIds)
                ->groupBy('parent_id')
                ->pluck('total', 'parent_id')
            : collect();

        $teamsMap = DB::table('teams')->get(['name', 'photo', 'position'])->keyBy('name');

        $items = $items->map(function ($it) use ($counts, $teamsMap) {
            $it->child_count = $it->type === 'folder' ? (int) ($counts[$it->id] ?? 0) : 0;
            $tm = $it->created_by ? ($teamsMap[$it->created_by] ?? null) : null;
            $it->creator_photo = $tm->photo ?? null;
            $it->creator_role = $tm->position ?? 'HVM Team';
            if ($it->type === 'file') {
                $it->file_path = route('cloud.file', ['id' => $it->id], false);
            }
            return $it;
        });

        return response()->json([
            'ok'          => true,
            'parent_id'   => $parentId,
            'breadcrumbs' => $breadcrumbs,
            'items'       => $items,
        ]);
    }

    public function createFolder(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'Nama folder wajib diisi.'], 422);
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        $color = trim((string) $request->input('color', '#b8f83b')) ?: '#b8f83b';
        $category = trim((string) $request->input('category', 'Umum')) ?: 'Umum';
        $icon = trim((string) $request->input('icon', 'fa-folder')) ?: 'fa-folder';

        $id = DB::table('company_drive_items')->insertGetId([
            'parent_id'  => $parentId,
            'type'       => 'folder',
            'name'       => mb_substr($name, 0, 200),
            'color'      => mb_substr($color, 0, 32),
            'category'   => mb_substr($category, 0, 60),
            'icon'       => mb_substr($icon, 0, 60),
            'created_by' => (string) $request->session()->get('admin', ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function upload(Request $request): JsonResponse
    {
        $files = $request->file('files');
        if (!$files || !is_array($files)) {
            $single = $request->file('file');
            $files = $single ? [$single] : [];
        }
        if (empty($files)) {
            return response()->json(['ok' => false, 'message' => 'Pilih minimal 1 file untuk diupload.'], 422);
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        $dir = storage_path('app/private/cloud_drive');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'zip', 'mp4', 'mp3'];
        $uploaded = 0;

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) continue;
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) continue;

            $origName = $file->getClientOriginalName();
            $size = (int) $file->getSize();
            $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $file->move($dir, $storedName);

            DB::table('company_drive_items')->insert([
                'parent_id'  => $parentId,
                'type'       => 'file',
                'name'       => mb_substr($origName, 0, 240),
                'file_path'  => 'private:' . $storedName,
                'file_ext'   => $ext,
                'file_size'  => $size,
                'created_by' => (string) $request->session()->get('admin', ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $uploaded++;
        }

        if ($uploaded === 0) {
            return response()->json(['ok' => false, 'message' => 'Format file tidak didukung.'], 422);
        }

        return response()->json(['ok' => true, 'uploaded' => $uploaded]);
    }

    public function rename(Request $request, int $id): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'Nama tidak boleh kosong.'], 422);
        }

        $upd = [
            'name'       => mb_substr($name, 0, 240),
            'updated_at' => now(),
        ];
        if ($request->filled('color')) $upd['color'] = mb_substr(trim((string) $request->input('color')), 0, 32);
        if ($request->filled('category')) $upd['category'] = mb_substr(trim((string) $request->input('category')), 0, 60);
        if ($request->filled('icon')) $upd['icon'] = mb_substr(trim((string) $request->input('icon')), 0, 60);

        DB::table('company_drive_items')->where('id', $id)->update($upd);

        return response()->json(['ok' => true]);
    }

    public function move(Request $request, int $id): JsonResponse
    {
        $targetParentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        if ($targetParentId === $id) {
            return response()->json(['ok' => false, 'message' => 'Tidak bisa memindahkan folder ke dirinya sendiri.'], 422);
        }

        $cur = $targetParentId;
        $guard = 0;
        while ($cur && $guard++ < 20) {
            if ($cur === $id) {
                return response()->json(['ok' => false, 'message' => 'Tidak bisa memindahkan ke subfolder sendiri.'], 422);
            }
            $cur = DB::table('company_drive_items')->where('id', $cur)->value('parent_id');
            $cur = $cur ? (int) $cur : null;
        }

        DB::table('company_drive_items')->where('id', $id)->update([
            'parent_id'  => $targetParentId,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function serve(Request $request, int $id): BinaryFileResponse
    {
        $item = DB::table('company_drive_items')->where('id', $id)->where('type', 'file')->first();
        if (!$item || empty($item->file_path)) {
            abort(404);
        }

        $privateDir = storage_path('app/private/cloud_drive');
        if (!is_dir($privateDir)) {
            @mkdir($privateDir, 0755, true);
        }

        if (str_starts_with((string) $item->file_path, 'private:')) {
            $diskPath = $privateDir . DIRECTORY_SEPARATOR . basename(substr((string) $item->file_path, 8));
        } else {
            $legacyPath = public_path(ltrim((string) $item->file_path, '/'));
            $filename = basename($legacyPath);
            $migratedPath = $privateDir . DIRECTORY_SEPARATOR . $filename;
            if (is_file($legacyPath) && @rename($legacyPath, $migratedPath)) {
                DB::table('company_drive_items')->where('id', $id)->update(['file_path' => 'private:' . $filename]);
                $diskPath = $migratedPath;
            } elseif (is_file($migratedPath)) {
                $diskPath = $migratedPath;
            } else {
                $diskPath = $legacyPath;
            }
        }

        if (!is_file($diskPath)) {
            abort(404);
        }

        $safeName = str_replace(['"', "\r", "\n"], '', basename((string) $item->name));
        if ($request->boolean('dl')) {
            return response()->download($diskPath, $safeName);
        }

        return response()->file($diskPath, [
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->deleteRecursive($id);
        return response()->json(['ok' => true]);
    }

    private function deleteRecursive(int $id): void
    {
        $item = DB::table('company_drive_items')->where('id', $id)->first();
        if (!$item) return;

        if ($item->type === 'folder') {
            $children = DB::table('company_drive_items')->where('parent_id', $id)->pluck('id');
            foreach ($children as $childId) {
                $this->deleteRecursive((int) $childId);
            }
        } elseif (!empty($item->file_path)) {
            if (str_starts_with((string) $item->file_path, 'private:')) {
                $fp = storage_path('app/private/cloud_drive/' . basename(substr((string) $item->file_path, 8)));
            } else {
                $fp = public_path(ltrim((string) $item->file_path, '/'));
            }
            if (is_file($fp)) {
                @unlink($fp);
            }
        }

        DB::table('company_drive_items')->where('id', $id)->delete();
    }
}
