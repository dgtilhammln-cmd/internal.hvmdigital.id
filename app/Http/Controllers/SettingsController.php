<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = in_array($request->query('tab'), ['ai', 'internal'], true) ? $request->query('tab') : 'ai';

        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        $internalSettings = DB::table('internal_settings')->pluck('setting_value', 'setting_key')->toArray();

        return view('settings.index', compact('activeTab', 'aiSettings', 'internalSettings'));
    }

    public function saveAi(Request $request): RedirectResponse
    {
        $fields = [
            'ai_provider' => (string) $request->input('ai_provider', 'openai'),
            'ai_api_key'  => (string) $request->input('ai_api_key', ''),
            'ai_model'    => (string) $request->input('ai_model', 'gpt-4o'),
            'ai_name'     => (string) $request->input('ai_name', 'Asisten HVM'),
            'ai_persona'  => (string) $request->input('ai_persona', ''),
        ];

        if ($request->hasFile('ai_icon') && $request->file('ai_icon')->isValid()) {
            $ext = strtolower($request->file('ai_icon')->getClientOriginalExtension());
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
                $dir = public_path('uploads/ai');
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fn = 'ai_icon.' . $ext;
                $request->file('ai_icon')->move($dir, $fn);
                $fields['ai_icon'] = $fn;
            }
        }

        foreach ($fields as $k => $v) {
            DB::table('ai_settings')->updateOrInsert(
                ['setting_key' => $k],
                ['setting_value' => trim($v)]
            );
        }

        return redirect()->route('settings.index', ['tab' => 'ai'])->with('popup', 'Pengaturan AI Asisten disimpan!');
    }

    public function saveInternal(Request $request): RedirectResponse
    {
        $inputs = $request->input('internal', []);
        if (is_array($inputs)) {
            foreach ($inputs as $k => $v) {
                DB::table('internal_settings')->updateOrInsert(
                    ['setting_key' => trim((string) $k)],
                    ['setting_value' => trim((string) $v)]
                );
            }
        }

        return redirect()->route('settings.index', ['tab' => 'internal'])->with('popup', 'Data internal HVM disimpan!');
    }
}
