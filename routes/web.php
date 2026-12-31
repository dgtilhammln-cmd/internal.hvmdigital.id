<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CloudController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\PersonalFinanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\McpOAuthController;
use App\Http\Controllers\MeetingAiController;
use App\Http\Controllers\NeracaController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ProspectController;
use App\Http\Controllers\PublicPaymentController;
use App\Http\Controllers\ServiceTrackerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::get('/login/2fa', [AuthController::class, 'show2fa'])->name('login.2fa');
Route::post('/login/2fa', [AuthController::class, 'verify2fa'])->middleware('throttle:8,1')->name('login.2fa.verify');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
Route::post('/forgot-password/send-otp', [AuthController::class, 'sendForgotOtp'])->middleware('throttle:4,5')->name('password.forgot.send');
Route::post('/forgot-password/reset', [AuthController::class, 'resetWithOtp'])->middleware('throttle:8,5')->name('password.forgot.reset');
Route::post('/login/passkey/options', [PasskeyController::class, 'loginOptions'])->middleware('throttle:15,1')->name('passkey.login.options');
Route::post('/login/passkey/verify', [PasskeyController::class, 'loginVerify'])->middleware('throttle:10,1')->name('passkey.login.verify');
Route::get('/security/emergency-logout/{token}', [AuthController::class, 'emergencyLogout'])->name('security.emergency_logout');
Route::get('/p/done/{orderId}', [PublicPaymentController::class, 'finishRedirect'])->name('payment.finish');

Route::get('/.well-known/oauth-authorization-server', [McpOAuthController::class, 'authorizationServerMetadata']);
Route::get('/.well-known/oauth-protected-resource/{any?}', [McpOAuthController::class, 'protectedResourceMetadata'])->where('any', '.*');
Route::middleware(['auth.team', 'super_admin'])->group(function () {
    Route::get('/oauth/authorize', [McpOAuthController::class, 'authorizeForm'])->name('oauth.authorize');
    Route::post('/oauth/authorize/approve', [McpOAuthController::class, 'approve'])->name('oauth.approve');
});

Route::middleware(['auth.team'])->prefix('dashboard')->group(function () {
    Route::get('/tools', [ToolsController::class, 'index'])->name('tools.index');

    Route::middleware(['page.access:dashboard'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/holidays', function (\Illuminate\Http\Request $request) {
            $y = $request->query('y') ? (int) $request->query('y') : null;
            return response()->json(\App\Services\HolidayService::getHolidays($y));
        })->name('dashboard.holidays');
        Route::get('/events/map', [DashboardController::class, 'mapMeetings'])->name('dashboard.events.map');
        Route::get('/visits-media/{file}', [DashboardController::class, 'serveVisitPhoto'])->where('file', '[A-Za-z0-9._-]+')->name('dashboard.visits.media');
        Route::post('/events', [DashboardController::class, 'storeEvent'])->name('dashboard.events.store');
        Route::post('/events/{id}/update', [DashboardController::class, 'updateEvent'])->whereNumber('id')->name('dashboard.events.update');
        Route::post('/events/log', [DashboardController::class, 'updateEventLog'])->name('dashboard.events.log');
        Route::post('/events/coords', [DashboardController::class, 'updateEventCoords'])->name('dashboard.events.coords');
        Route::delete('/events/{id}', [DashboardController::class, 'destroyEvent'])->name('dashboard.events.destroy');
    });

    // App Lock (PIN / Pattern) & Notifications
    Route::get('/lock/status', [SettingsController::class, 'lockStatus'])->name('lock.status');
    Route::post('/lock/verify', [SettingsController::class, 'verifyLock'])->middleware('throttle:20,1')->name('lock.verify');
    Route::post('/lock/engage', [SettingsController::class, 'engageLock'])->name('lock.engage');
    Route::get('/notifications/latest', [SettingsController::class, 'latestNotifications'])
        ->middleware('super_admin')
        ->name('notifications.latest');

    // AI Meeting Intelligence
    Route::middleware(['page.access:ai_meeting'])->group(function () {
        Route::get('/ai-meeting', [MeetingAiController::class, 'index'])->name('ai.meeting.index');
        Route::get('/ai-meeting/{id}', [MeetingAiController::class, 'show'])->whereNumber('id')->name('ai.meeting.show');
        Route::get('/ai-meeting/{id}/pdf', [MeetingAiController::class, 'exportPdf'])->whereNumber('id')->name('ai.meeting.pdf');
        Route::post('/ai-meeting/transcribe', [MeetingAiController::class, 'transcribeChunk'])->name('ai.meeting.transcribe');
        Route::post('/ai-meeting/analyze', [MeetingAiController::class, 'analyze'])->name('ai.meeting.analyze');
        Route::delete('/ai-meeting/{id}', [MeetingAiController::class, 'destroy'])->whereNumber('id')->name('ai.meeting.destroy');
    });

    // HVM Cloud
    Route::middleware(['page.access:cloud'])->group(function () {
        Route::get('/cloud', [CloudController::class, 'index'])->name('cloud.index');
        Route::get('/cloud/list', [CloudController::class, 'list'])->name('cloud.list');
        Route::get('/cloud/file/{id}', [CloudController::class, 'serve'])->whereNumber('id')->name('cloud.file');
        Route::post('/cloud/folder', [CloudController::class, 'createFolder'])->name('cloud.folder');
        Route::post('/cloud/upload', [CloudController::class, 'upload'])->name('cloud.upload');
        Route::post('/cloud/rename/{id}', [CloudController::class, 'rename'])->whereNumber('id')->name('cloud.rename');
        Route::post('/cloud/move/{id}', [CloudController::class, 'move'])->whereNumber('id')->name('cloud.move');
        Route::delete('/cloud/{id}', [CloudController::class, 'destroy'])->whereNumber('id')->name('cloud.destroy');
    });

    // Workspace (Tasks, Mapping, Docs, HVM Cloud & AI Notulen Sync)
    Route::middleware(['page.access:workspace'])->group(function () {
        Route::get('/workspace', [WorkspaceController::class, 'index'])->name('workspace.index');
        Route::post('/workspace', [WorkspaceController::class, 'store'])->name('workspace.store');
        Route::get('/workspace/{id}', [WorkspaceController::class, 'show'])->whereNumber('id')->name('workspace.show');
        Route::put('/workspace/{id}', [WorkspaceController::class, 'update'])->whereNumber('id')->name('workspace.update');
        Route::delete('/workspace/{id}', [WorkspaceController::class, 'destroy'])->whereNumber('id')->name('workspace.destroy');

        Route::post('/workspace/{id}/tasks', [WorkspaceController::class, 'storeTask'])->whereNumber('id')->name('workspace.tasks.store');
        Route::post('/workspace/{id}/tasks/{taskId}', [WorkspaceController::class, 'updateTask'])->whereNumber(['id', 'taskId'])->name('workspace.tasks.update');
        Route::delete('/workspace/{id}/tasks/{taskId}', [WorkspaceController::class, 'destroyTask'])->whereNumber(['id', 'taskId'])->name('workspace.tasks.destroy');
        Route::post('/workspace/{id}/tasks/{taskId}/comments', [WorkspaceController::class, 'storeComment'])->whereNumber(['id', 'taskId'])->name('workspace.tasks.comment');

        Route::post('/workspace/{id}/maps', [WorkspaceController::class, 'storeMap'])->whereNumber('id')->name('workspace.maps.store');
        Route::post('/workspace/{id}/maps/{mapId}', [WorkspaceController::class, 'saveMap'])->whereNumber(['id', 'mapId'])->name('workspace.maps.save');
        Route::delete('/workspace/{id}/maps/{mapId}', [WorkspaceController::class, 'destroyMap'])->whereNumber(['id', 'mapId'])->name('workspace.maps.destroy');
        Route::post('/workspace/{id}/maps/{mapId}/node-to-task', [WorkspaceController::class, 'nodeToTask'])->whereNumber(['id', 'mapId'])->name('workspace.maps.node_to_task');

        Route::post('/workspace/{id}/docs', [WorkspaceController::class, 'storeDoc'])->whereNumber('id')->name('workspace.docs.store');
        Route::post('/workspace/{id}/docs/{docId}', [WorkspaceController::class, 'updateDoc'])->whereNumber(['id', 'docId'])->name('workspace.docs.update');
        Route::delete('/workspace/{id}/docs/{docId}', [WorkspaceController::class, 'destroyDoc'])->whereNumber(['id', 'docId'])->name('workspace.docs.destroy');

        Route::post('/workspace/{id}/notulen/{notulenId}/generate-tasks', [WorkspaceController::class, 'generateTasksFromNotulen'])->whereNumber(['id', 'notulenId'])->name('workspace.notulen.tasks');
        Route::post('/workspace/{id}/notulen/{notulenId}/generate-map', [WorkspaceController::class, 'generateMapFromNotulen'])->whereNumber(['id', 'notulenId'])->name('workspace.notulen.map');
        Route::post('/workspace/{id}/notulen/{notulenId}/import-doc', [WorkspaceController::class, 'importDocFromNotulen'])->whereNumber(['id', 'notulenId'])->name('workspace.notulen.doc');
    });

    // Clients & Service Trackers
    Route::middleware(['page.access:clients'])->group(function () {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/trackers/summary', [ServiceTrackerController::class, 'summary'])->name('clients.trackers.summary');
        Route::get('/clients/{clientId}/tracker/{serviceId}/page', [ServiceTrackerController::class, 'page'])->name('clients.tracker.page');
        Route::get('/clients/{clientId}/tracker/{serviceId}', [ServiceTrackerController::class, 'show'])->name('clients.tracker.show');
        Route::post('/clients/{clientId}/tracker/{serviceId}', [ServiceTrackerController::class, 'save'])->name('clients.tracker.save');
        Route::post('/clients/{clientId}/tracker/{serviceId}/check-serp', [ServiceTrackerController::class, 'checkSerp'])->name('clients.tracker.serp');
        Route::post('/clients/{clientId}/tracker/{serviceId}/fetch-social-metrics', [ServiceTrackerController::class, 'fetchSocialMetrics'])->name('clients.tracker.fetch_social_metrics');
        Route::get('/clients/{clientId}/tracker/{serviceId}/content/create', [ServiceTrackerController::class, 'contentForm'])->name('clients.tracker.content.create');
        Route::get('/clients/{clientId}/tracker/{serviceId}/content/{contentId}', [ServiceTrackerController::class, 'contentForm'])->name('clients.tracker.content.edit');
        Route::post('/clients/{clientId}/tracker/{serviceId}/content', [ServiceTrackerController::class, 'saveContentItem'])->name('clients.tracker.content.save');
        Route::delete('/clients/{clientId}/tracker/{serviceId}/content/{contentId}', [ServiceTrackerController::class, 'deleteContentItem'])->name('clients.tracker.content.delete');
        Route::post('/clients/{clientId}/tracker/{serviceId}/check-pagespeed', [ServiceTrackerController::class, 'checkPageSpeed'])->name('clients.tracker.pagespeed');
        Route::post('/clients/{clientId}/tracker/{serviceId}/public-link', [ServiceTrackerController::class, 'publicLink'])->name('clients.tracker.public_link');
        Route::post('/clients/{clientId}/tracker/{serviceId}/brief/upload', [ServiceTrackerController::class, 'uploadInternalBriefFile'])->name('clients.tracker.brief.upload');
        Route::post('/clients/{clientId}/tracker/{serviceId}/brief/delete-file', [ServiceTrackerController::class, 'deleteInternalBriefFile'])->name('clients.tracker.brief.delete');
        Route::post('/clients/{clientId}/tracker/{serviceId}/brief/toggle-lock', [ServiceTrackerController::class, 'toggleInternalBriefLock'])->name('clients.tracker.brief.toggle_lock');
        Route::get('/clients/{clientId}/tracker/{serviceId}/report', [ServiceTrackerController::class, 'report'])->name('clients.tracker.report');
        Route::get('/clients/{id}/detail', [ClientController::class, 'detailPage'])->name('clients.detail');
        Route::post('/clients/{id}/send-reminder', [ClientController::class, 'sendReminder'])->name('clients.send_reminder');
        Route::get('/clients/{id}', [ClientController::class, 'show'])->name('clients.show');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::put('/clients/{id}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{id}', [ClientController::class, 'destroy'])->name('clients.destroy');
        Route::post('/clients/{id}/legal-docs', [ClientController::class, 'addLegalDoc'])->name('clients.legal.add');
        Route::delete('/clients/{id}/legal-docs/{docId}', [ClientController::class, 'deleteLegalDoc'])->name('clients.legal.delete');
    });

    // Prospects
    Route::middleware(['page.access:prospects'])->group(function () {
        Route::get('/prospects', [ProspectController::class, 'index'])->name('prospects.index');
        Route::post('/prospects/fetch-social-post', [ProspectController::class, 'fetchSocialPost'])->name('prospects.fetch_social');
        Route::post('/prospects/{id}/refresh-social', [ProspectController::class, 'refreshSocialMetrics'])->whereNumber('id')->name('prospects.refresh_social');
        Route::get('/prospects/{id}/detail', [ProspectController::class, 'detailPage'])->whereNumber('id')->name('prospects.detail');
        Route::post('/prospects', [ProspectController::class, 'store'])->name('prospects.store');
        Route::put('/prospects/{id}', [ProspectController::class, 'update'])->whereNumber('id')->name('prospects.update');
        Route::post('/prospects/{id}/sync', [ProspectController::class, 'syncToClient'])->whereNumber('id')->name('prospects.sync');
        Route::post('/prospects/{id}/issue-brief', [ProspectController::class, 'issueBriefWeb'])->whereNumber('id')->name('prospects.issue_brief');
        Route::post('/prospects/{id}/request-invoice', [ProspectController::class, 'requestInvoice'])->whereNumber('id')->name('prospects.request_invoice');
        Route::post('/prospects/{id}/meetings', [ProspectController::class, 'storeMeeting'])->whereNumber('id')->name('prospects.meetings.store');
        Route::delete('/prospects/{id}/meetings/{eventId}', [ProspectController::class, 'destroyMeeting'])->whereNumber(['id', 'eventId'])->name('prospects.meetings.destroy');
        Route::delete('/prospects/{id}', [ProspectController::class, 'destroy'])->whereNumber('id')->name('prospects.destroy');
    });

    Route::post('/impersonate/leave', [TeamController::class, 'leaveImpersonate'])->name('teams.impersonate.leave');

    // Passkey / Biometrik & Revoke All Other Sessions (available for logged-in team accounts)
    Route::get('/security/passkeys', [PasskeyController::class, 'list'])->name('passkey.list');
    Route::post('/security/passkeys/options', [PasskeyController::class, 'registerOptions'])->name('passkey.register.options');
    Route::post('/security/passkeys/register', [PasskeyController::class, 'registerVerify'])->name('passkey.register.verify');
    Route::delete('/security/passkeys/{id}', [PasskeyController::class, 'destroy'])->whereNumber('id')->name('passkey.destroy');
    Route::post('/security/sessions/revoke-all', [AuthController::class, 'revokeAllOtherSessions'])->name('security.sessions.revoke_all');

    // Teams (viewable by allowed accounts; edit/delete/broadcast/impersonate strictly super_admin)
    Route::middleware(['page.access:teams'])->group(function () {
        Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
        Route::get('/teams/meetings', [TeamController::class, 'meetings'])->name('teams.meetings');
        Route::get('/teams/{teamId}/detail', [TeamController::class, 'detail'])->name('teams.detail');
    });
    Route::middleware(['super_admin'])->group(function () {
        Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
        Route::post('/teams/broadcast', [TeamController::class, 'broadcast'])->name('teams.broadcast');
        Route::post('/teams/{teamId}/impersonate', [TeamController::class, 'impersonate'])->name('teams.impersonate');
        Route::put('/teams/{id}', [TeamController::class, 'update'])->name('teams.update');
        Route::delete('/teams/{id}', [TeamController::class, 'destroy'])->name('teams.destroy');

        // Private Personal Finance Tracker (100% Super Admin + owner_key isolated, encrypted notes, optional PIN)
        Route::get('/my-finance', [PersonalFinanceController::class, 'index'])->name('personal_finance.index');
        Route::post('/my-finance/pin/unlock', [PersonalFinanceController::class, 'unlockPin'])->middleware('throttle:15,1')->name('personal_finance.pin.unlock');
        Route::post('/my-finance/pin/save', [PersonalFinanceController::class, 'savePin'])->name('personal_finance.pin.save');
        Route::post('/my-finance/pin/lock', [PersonalFinanceController::class, 'lockNow'])->name('personal_finance.pin.lock');
        Route::post('/my-finance/wallets', [PersonalFinanceController::class, 'storeWallet'])->name('personal_finance.wallets.store');
        Route::delete('/my-finance/wallets/{id}', [PersonalFinanceController::class, 'deleteWallet'])->whereNumber('id')->name('personal_finance.wallets.destroy');
        Route::post('/my-finance/entries', [PersonalFinanceController::class, 'storeEntry'])->name('personal_finance.entries.store');
        Route::delete('/my-finance/entries/{id}', [PersonalFinanceController::class, 'deleteEntry'])->whereNumber('id')->name('personal_finance.entries.destroy');
    });

    // Payment & Expense (viewable by allowed accounts; manual create/edit/delete strictly super_admin)
    Route::middleware(['page.access:payment'])->group(function () {
        Route::get('/payment', [PaymentController::class, 'index'])->name('payment.index');
        Route::get('/payment/income/detail', [PaymentController::class, 'showIncome'])->name('payment.income.show');
        Route::get('/payment/expense/{id}', [PaymentController::class, 'showExpense'])->whereNumber('id')->name('payment.expense.show');
    });
    Route::middleware(['super_admin'])->group(function () {
        Route::get('/payment/export', [PaymentController::class, 'export'])->name('payment.export');
        Route::get('/payment/create', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('/payment/income/toggle-wa', [PaymentController::class, 'toggleWaConfirm'])->name('payment.income.toggle_wa');
        Route::post('/payment/income', [PaymentController::class, 'storeIncome'])->name('payment.income.store');
        Route::post('/payment/income/update', [PaymentController::class, 'updateIncome'])->name('payment.income.update');
        Route::get('/payment/income/delete', [PaymentController::class, 'destroyIncome'])->name('payment.income.destroy');
        Route::post('/payment/expense', [PaymentController::class, 'storeExpense'])->name('payment.expense.store');
        Route::post('/payment/expense/update', [PaymentController::class, 'updateExpense'])->name('payment.expense.update');
        Route::get('/payment/expense/delete/{id}', [PaymentController::class, 'destroyExpense'])->name('payment.expense.destroy');
    });

    // Performance
    Route::middleware(['page.access:performance'])->group(function () {
        Route::get('/performance', [PerformanceController::class, 'index'])->name('performance.index');
    });

    // Neraca Keuangan
    Route::middleware(['page.access:neraca'])->group(function () {
        Route::get('/performance/neraca', [NeracaController::class, 'index'])->name('performance.neraca');
        Route::post('/performance/neraca/save', [NeracaController::class, 'save'])->name('performance.neraca.save');
        Route::post('/performance/neraca/sync', [NeracaController::class, 'sync'])->name('performance.neraca.sync');
        Route::get('/performance/neraca/delete/{id}', [NeracaController::class, 'destroy'])->name('performance.neraca.destroy');
        Route::get('/performance/panduan', [NeracaController::class, 'panduan'])->name('performance.neraca.panduan');
    });

    // Invoice
    Route::middleware(['page.access:invoice'])->group(function () {
        Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice.index');
        Route::get('/invoice/create', [InvoiceController::class, 'create'])->name('invoice.create');
        Route::get('/invoice/{id}/edit', [InvoiceController::class, 'edit'])->name('invoice.edit');
        Route::get('/invoice/export', [InvoiceController::class, 'export'])->name('invoice.export');
        Route::post('/invoice', [InvoiceController::class, 'store'])->name('invoice.store');
        Route::post('/invoice/{id}/status', [InvoiceController::class, 'updateStatus'])->name('invoice.status');
        Route::post('/invoice/{id}/regenerate-link', [InvoiceController::class, 'regenerateLink'])->name('invoice.regenerate_link');
Route::post('/invoice/{id}/send-wa-reminder', [InvoiceController::class, 'sendWaReminder'])->name('invoice.send_wa_reminder');
        Route::post('/invoice/{id}/mark-paid', [InvoiceController::class, 'markPaidManual'])->name('invoice.mark_paid');
        Route::post('/invoice/{id}/duplicate', [InvoiceController::class, 'duplicate'])->name('invoice.duplicate');
        Route::delete('/invoice/{id}', [InvoiceController::class, 'destroy'])->name('invoice.destroy');
        Route::get('/invoice/{id}/pdf', [InvoiceController::class, 'pdf'])->name('invoice.pdf');
        Route::post('/invoice/bank', [InvoiceController::class, 'storeBank'])->name('invoice.bank.store');
        Route::delete('/invoice/bank/{id}', [InvoiceController::class, 'destroyBank'])->name('invoice.bank.destroy');
        Route::post('/invoice/requests/{id}/done', [InvoiceController::class, 'markRequestDone'])->whereNumber('id')->middleware('super_admin')->name('invoice.requests.done');
    });

    // Settings
    Route::middleware(['page.access:settings'])->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/ai', [SettingsController::class, 'saveAi'])->name('settings.ai.save');
        Route::post('/settings/meta', [SettingsController::class, 'saveMeta'])->name('settings.meta.save');
        Route::post('/settings/payment', [SettingsController::class, 'savePayment'])->name('settings.payment.save');
        Route::post('/settings/smtp', [SettingsController::class, 'saveSmtp'])->name('settings.smtp.save');
        Route::post('/settings/mcp', [SettingsController::class, 'saveMcp'])->name('settings.mcp.save');
        Route::post('/settings/ai/test', [SettingsController::class, 'testAi'])->name('settings.ai.test');
        Route::post('/settings/midtrans/test', [SettingsController::class, 'testMidtrans'])->name('settings.midtrans.test');
        Route::post('/settings/smtp/test', [SettingsController::class, 'testSmtp'])->name('settings.smtp.test');
        Route::post('/settings/mcp/regenerate', [SettingsController::class, 'regenerateMcp'])->name('settings.mcp.regenerate');
        Route::post('/settings/mcp/tokens/{id}/revoke', [SettingsController::class, 'revokeMcpToken'])->name('settings.mcp.revoke');
        Route::post('/settings/mcp/review/{type}/{id}', [SettingsController::class, 'reviewMcpTx'])->name('settings.mcp.review');
        Route::post('/settings/internal', [SettingsController::class, 'saveInternal'])->name('settings.internal.save');
        Route::post('/settings/security', [SettingsController::class, 'saveSecurity'])->name('settings.security.save');
        Route::post('/settings/2fa/setup', [SettingsController::class, 'setupTotp'])->name('settings.2fa.setup');
        Route::post('/settings/2fa/confirm', [SettingsController::class, 'confirmTotp'])->name('settings.2fa.confirm');
        Route::post('/settings/2fa/disable', [SettingsController::class, 'disableTotp'])->name('settings.2fa.disable');
    });
});
