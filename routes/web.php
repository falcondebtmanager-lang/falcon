<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\InvitationAcceptanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\BeneficiaryCategoryController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\BulkCaseController;
use App\Http\Controllers\CaseWorkspaceController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommunicationTemplateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtCaseController;
use App\Http\Controllers\FieldVisitController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UploadBatchController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showClient'])->name('login');
    Route::post('/login', [LoginController::class, 'storeClient'])->middleware('throttle:10,1')->name('login.store');

    Route::get('/falcon/login', [LoginController::class, 'showFalcon'])->name('falcon.login');
    Route::post('/falcon/login', [LoginController::class, 'storeFalcon'])->middleware('throttle:10,1')->name('falcon.login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.store');

    Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.accept');
    Route::post('/invitations/{token}', [InvitationAcceptanceController::class, 'store'])->name('invitations.accept.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::get('/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])->name('two-factor.verify');

    Route::middleware('2fa')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/cases', [DebtCaseController::class, 'index'])->name('cases.index');
        Route::patch('/cases/bulk', [BulkCaseController::class, 'update'])->middleware('can:act-on-cases')->name('cases.bulk.update');
        Route::get('/cases/{case}', [DebtCaseController::class, 'show'])->name('cases.show');
        Route::patch('/cases/{case}', [DebtCaseController::class, 'update'])->middleware('can:act-on-cases')->name('cases.update');
        Route::patch('/cases/{case}/tracking', [DebtCaseController::class, 'updateTracking'])->middleware('can:act-on-cases')->name('cases.tracking.update');
        Route::post('/cases/{case}/events', [DebtCaseController::class, 'storeEvent'])->name('cases.events.store');

        Route::middleware('can:view-beneficiaries')->group(function () {
            Route::get('/beneficiaries/export', [BeneficiaryController::class, 'export'])->name('beneficiaries.export');
            Route::get('/beneficiaries/categories', [BeneficiaryCategoryController::class, 'index'])->name('beneficiaries.categories.index');
            Route::get('/beneficiaries', [BeneficiaryController::class, 'index'])->name('beneficiaries.index');
            Route::get('/beneficiaries/create', [BeneficiaryController::class, 'create'])->middleware('can:manage-beneficiaries')->name('beneficiaries.create');
            Route::post('/beneficiaries', [BeneficiaryController::class, 'store'])->middleware('can:manage-beneficiaries')->name('beneficiaries.store');
            Route::get('/beneficiaries/{case}', [BeneficiaryController::class, 'show'])->name('beneficiaries.show');
            Route::get('/beneficiaries/{case}/edit', [BeneficiaryController::class, 'edit'])->middleware('can:manage-beneficiaries')->name('beneficiaries.edit');
            Route::patch('/beneficiaries/{case}', [BeneficiaryController::class, 'update'])->middleware('can:manage-beneficiaries')->name('beneficiaries.update');
            Route::delete('/beneficiaries/{case}', [BeneficiaryController::class, 'destroy'])->middleware('can:manage-beneficiaries')->name('beneficiaries.destroy');
            Route::delete('/beneficiaries', [BeneficiaryController::class, 'destroyAll'])->middleware('can:manage-beneficiaries')->name('beneficiaries.destroy-all');
            Route::post('/beneficiaries/bulk-category', [BeneficiaryController::class, 'bulkAssignCategory'])->middleware('can:manage-beneficiaries')->name('beneficiaries.bulk-category');
            Route::post('/beneficiaries/{case}/notes', [BeneficiaryController::class, 'storeNote'])->middleware('can:manage-beneficiaries')->name('beneficiaries.notes.store');
            Route::get('/beneficiaries/{case}/statement', [BeneficiaryController::class, 'statement'])->name('beneficiaries.statement');
            Route::post('/beneficiaries/{id}/restore', [BeneficiaryController::class, 'restore'])->middleware('can:manage-beneficiaries')->name('beneficiaries.restore');
        });

        Route::middleware('can:manage-beneficiaries')->group(function () {
            Route::post('/beneficiaries/categories', [BeneficiaryCategoryController::class, 'store'])->name('beneficiaries.categories.store');
            Route::patch('/beneficiaries/categories/{category}', [BeneficiaryCategoryController::class, 'update'])->name('beneficiaries.categories.update');
            Route::delete('/beneficiaries/categories/{category}', [BeneficiaryCategoryController::class, 'destroy'])->name('beneficiaries.categories.destroy');
        });

        Route::post('/cases/{case}/payments', [CaseWorkspaceController::class, 'storePayment'])->middleware('can:record-payments')->name('cases.payments.store');
        Route::post('/cases/{case}/payment-plans', [CaseWorkspaceController::class, 'storePlan'])->middleware('can:record-payments')->name('cases.plans.store');
        Route::post('/cases/{case}/tasks', [CaseWorkspaceController::class, 'storeTask'])->middleware('can:manage-tasks')->name('cases.tasks.store');
        Route::post('/cases/{case}/communications', [CaseWorkspaceController::class, 'storeCommunication'])->middleware('can:manage-communications')->name('cases.communications.store');
        Route::post('/cases/{case}/legal-matters', [CaseWorkspaceController::class, 'storeLegalMatter'])->middleware('can:manage-legal')->name('cases.legal.store');
        Route::post('/cases/{case}/field-visits', [CaseWorkspaceController::class, 'storeFieldVisit'])->middleware('can:manage-field')->name('cases.visits.store');
        Route::post('/cases/{case}/assets', [CaseWorkspaceController::class, 'storeAsset'])->middleware('can:manage-assets')->name('cases.assets.store');
        Route::post('/cases/{case}/documents', [CaseWorkspaceController::class, 'storeDocument'])->middleware('can:upload')->name('cases.documents.store');
        Route::post('/cases/{case}/compliance', [CaseWorkspaceController::class, 'updateCompliance'])->middleware('can:act-on-cases')->name('cases.compliance.update');

        Route::post('/payments/{payment}/reverse', [CaseWorkspaceController::class, 'reversePayment'])->middleware('can:record-payments')->name('payments.reverse');
        Route::post('/installments/{installment}/pay', [CaseWorkspaceController::class, 'payInstallment'])->middleware('can:record-payments')->name('installments.pay');
        Route::get('/documents/{document}', [CaseWorkspaceController::class, 'downloadDocument'])->name('documents.download');
        Route::get('/documents/{document}/view', [CaseWorkspaceController::class, 'viewDocument'])->name('documents.view');
        Route::get('/documents/{document}/open', [CaseWorkspaceController::class, 'openDocument'])->name('documents.open');
        Route::delete('/documents/{document}', [CaseWorkspaceController::class, 'deleteDocument'])->middleware('can:manage-documents')->name('documents.destroy');

        Route::get('/tasks', [TaskController::class, 'index'])->middleware('can:manage-tasks')->name('tasks.index');
        Route::patch('/tasks/{task}', [TaskController::class, 'update'])->middleware('can:manage-tasks')->name('tasks.update');
        Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->middleware('can:manage-tasks')->name('tasks.complete');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->middleware('can:manage-tasks')->name('tasks.destroy');

        Route::get('/visits', [FieldVisitController::class, 'index'])->middleware('can:manage-field')->name('visits.index');
        Route::patch('/visits/{visit}', [FieldVisitController::class, 'update'])->middleware('can:manage-field')->name('visits.update');
        Route::post('/visits/{visit}/check-in', [FieldVisitController::class, 'checkIn'])->middleware('can:manage-field')->name('visits.check-in');
        Route::post('/visits/{visit}/check-out', [FieldVisitController::class, 'checkOut'])->middleware('can:manage-field')->name('visits.check-out');

        Route::get('/assets', [AssetController::class, 'index'])->middleware('can:manage-assets')->name('assets.index');
        Route::patch('/assets/{asset}', [AssetController::class, 'update'])->middleware('can:manage-assets')->name('assets.update');

        Route::get('/auctions', [AuctionController::class, 'index'])->middleware('can:manage-assets')->name('auctions.index');
        Route::get('/auctions/create', [AuctionController::class, 'create'])->middleware('can:manage-assets')->name('auctions.create');
        Route::post('/auctions', [AuctionController::class, 'store'])->middleware('can:manage-assets')->name('auctions.store');
        Route::get('/auctions/{auction}', [AuctionController::class, 'show'])->middleware('can:manage-assets')->name('auctions.show');
        Route::patch('/auctions/{auction}', [AuctionController::class, 'update'])->middleware('can:manage-assets')->name('auctions.update');
        Route::post('/auctions/{auction}/lots', [AuctionController::class, 'storeLot'])->middleware('can:manage-assets')->name('auctions.lots.store');
        Route::patch('/auction-lots/{lot}', [AuctionController::class, 'updateLot'])->middleware('can:manage-assets')->name('auctions.lots.update');

        Route::get('/reports', [ReportController::class, 'index'])->middleware('can:view-reports')->name('reports.index');
        Route::get('/reports/export/cases', [ReportController::class, 'exportCases'])->middleware('can:view-reports')->name('reports.export.cases');
        Route::get('/reports/export/payments', [ReportController::class, 'exportPayments'])->middleware('can:view-reports')->name('reports.export.payments');
        Route::get('/reports/export/tracking', [ReportController::class, 'exportTracking'])->middleware('can:view-reports')->name('reports.export.tracking');
        Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('can:view-reports')->name('reports.export.pdf');
        Route::get('/reports/clients/{client}', [ReportController::class, 'clientStatement'])->middleware('can:manage-clients')->name('reports.client');
        Route::get('/reports/clients/{client}/pdf', [ReportController::class, 'clientStatementPdf'])->middleware('can:manage-clients')->name('reports.client.pdf');

        Route::get('/templates', [CommunicationTemplateController::class, 'index'])->middleware('can:manage-communications')->name('templates.index');
        Route::post('/templates', [CommunicationTemplateController::class, 'store'])->middleware('can:manage-communications')->name('templates.store');
        Route::patch('/templates/{template}', [CommunicationTemplateController::class, 'update'])->middleware('can:manage-communications')->name('templates.update');
        Route::delete('/templates/{template}', [CommunicationTemplateController::class, 'destroy'])->middleware('can:manage-communications')->name('templates.destroy');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

        Route::get('/search', [SearchController::class, 'index'])->name('search.index');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/password', [SettingsController::class, 'changePassword'])->name('settings.password');
        Route::delete('/settings/sessions/{session}', [SettingsController::class, 'revokeSession'])->name('settings.sessions.destroy');
        Route::post('/settings/sessions/revoke-others', [SettingsController::class, 'revokeOtherSessions'])->name('settings.sessions.revoke-others');

        Route::get('/settings/api-tokens', [SettingsController::class, 'apiTokens'])->name('settings.api');
        Route::post('/settings/api-tokens', [SettingsController::class, 'storeApiToken'])->name('settings.api.store');
        Route::delete('/settings/api-tokens/{token}', [SettingsController::class, 'destroyApiToken'])->name('settings.api.destroy');

        Route::get('/settings/webhooks', [SettingsController::class, 'webhooks'])->middleware('can:manage-settings')->name('settings.webhooks');
        Route::post('/settings/webhooks', [SettingsController::class, 'storeWebhook'])->middleware('can:manage-settings')->name('settings.webhooks.store');
        Route::delete('/settings/webhooks/{webhook}', [SettingsController::class, 'destroyWebhook'])->middleware('can:manage-settings')->name('settings.webhooks.destroy');

        Route::get('/settings/saved-views', [SettingsController::class, 'savedViews'])->name('settings.saved');
        Route::post('/settings/saved-views', [SettingsController::class, 'storeSavedView'])->name('settings.saved.store');
        Route::delete('/settings/saved-views/{view}', [SettingsController::class, 'destroySavedView'])->name('settings.saved.destroy');

        Route::get('/settings/data-requests', [SettingsController::class, 'dataRequests'])->name('settings.data');
        Route::post('/settings/data-requests', [SettingsController::class, 'storeDataRequest'])->middleware('can:raise-data-requests')->name('settings.data.store');
        Route::patch('/settings/data-requests/{dataRequest}', [SettingsController::class, 'completeDataRequest'])->middleware('can:act-on-cases')->name('settings.data.update');

        Route::get('/settings/billing', [SettingsController::class, 'billing'])->middleware('can:manage-clients')->name('settings.billing');
        Route::post('/settings/invoices', [SettingsController::class, 'generateInvoice'])->middleware('can:manage-clients')->name('settings.invoices.store');
        Route::patch('/settings/invoices/{invoice}', [SettingsController::class, 'updateInvoice'])->middleware('can:manage-clients')->name('settings.invoices.update');

        Route::post('/users/{user}/impersonate', [ImpersonationController::class, 'start'])->middleware('can:manage-users')->name('users.impersonate');
        Route::post('/impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');

        Route::middleware('can:upload')->group(function () {
            Route::get('/batches', [UploadBatchController::class, 'index'])->name('batches.index');
            Route::get('/batches/create', [UploadBatchController::class, 'create'])->name('batches.create');
            Route::get('/batches/template', [UploadBatchController::class, 'template'])->name('batches.template');
            Route::post('/batches', [UploadBatchController::class, 'store'])->name('batches.store');
            Route::get('/batches/{batch}', [UploadBatchController::class, 'show'])->name('batches.show');
            Route::get('/batches/{batch}/rejected', [UploadBatchController::class, 'exportRejected'])->name('batches.rejected');
            Route::get('/batches/{batch}/mapping', [UploadBatchController::class, 'mapping'])->name('batches.mapping');
            Route::post('/batches/{batch}/mapping', [UploadBatchController::class, 'applyMapping'])->name('batches.mapping.apply');
            Route::post('/batches/{batch}/review', [UploadBatchController::class, 'review'])->name('batches.review');
            Route::post('/batches/{batch}/confirm', [UploadBatchController::class, 'confirm'])->name('batches.confirm');
            Route::delete('/batches/{batch}', [UploadBatchController::class, 'destroy'])->name('batches.destroy');
        });

        Route::middleware('can:manage-clients')->group(function () {
            Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
            Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
            Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
            Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
            Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
            Route::patch('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        });

        Route::middleware('can:manage-users')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
            Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->name('users.unlock');
            Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');
            Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
        });

        Route::get('/audit', [AuditLogController::class, 'index'])->middleware('can:view-audit')->name('audit.index');
    });
});
