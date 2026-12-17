<?php

namespace App\Http\Controllers;

use App\Support\PageAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ToolsController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPages = PageAccess::resolveForRequest($request)['pages'];
        $canCloud     = in_array('cloud', $allowedPages, true);
        $canInvoice   = in_array('invoice', $allowedPages, true);
        $canAiMeeting = in_array('ai_meeting', $allowedPages, true);

        if (!$canCloud && !$canInvoice && !$canAiMeeting) {
            abort(403, 'Anda tidak memiliki akses ke halaman Tools.');
        }

        $cloudFilesCount = ($canCloud && Schema::hasTable('cloud_items'))
            ? DB::table('cloud_items')->where('type', 'file')->count()
            : 0;
        $invoicesCount = ($canInvoice && Schema::hasTable('invoices'))
            ? DB::table('invoices')->whereNull('deleted_at')->count()
            : 0;
        $meetingsCount = ($canAiMeeting && Schema::hasTable('meeting_ai_insights'))
            ? DB::table('meeting_ai_insights')->count()
            : 0;

        return view('tools.index', compact(
            'canCloud',
            'canInvoice',
            'canAiMeeting',
            'cloudFilesCount',
            'invoicesCount',
            'meetingsCount'
        ));
    }
}
