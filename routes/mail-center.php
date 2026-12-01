<?php

declare(strict_types=1);

use App\Http\Controllers\MailCenter\AccountController;
use App\Http\Controllers\MailCenter\AccountSettingsController;
use App\Http\Controllers\MailCenter\AttachmentController;
use App\Http\Controllers\MailCenter\ConfidentialOwnerController;
use App\Http\Controllers\MailCenter\ContactCsvController;
use App\Http\Controllers\MailCenter\CustomAccountController;
use App\Http\Controllers\MailCenter\DashboardController;
use App\Http\Controllers\MailCenter\DataExportController;
use App\Http\Controllers\MailCenter\DeliveryController;
use App\Http\Controllers\MailCenter\DomainController;
use App\Http\Controllers\MailCenter\DraftController;
use App\Http\Controllers\MailCenter\FoldersController;
use App\Http\Controllers\MailCenter\IdentityController;
use App\Http\Controllers\MailCenter\InboxController;
use App\Http\Controllers\MailCenter\LibraryController;
use App\Http\Controllers\MailCenter\MessageController;
use App\Http\Controllers\MailCenter\ModuleController;
use App\Http\Controllers\MailCenter\PostmarkAccountController;
use App\Http\Controllers\MailCenter\PrivacyController;
use App\Http\Controllers\MailCenter\SchemaController;
use App\Http\Middleware\RequireMailSchema;
use Illuminate\Support\Facades\Route;
use Inertia\EncryptHistoryMiddleware;

Route::prefix(config('nexvary.admin_prefix').'/mail-center')
    ->name('admin.mail-center.')
    ->middleware(['auth', 'verified', 'admin', 'can:manage-mail-center', 'throttle:admin', 'audit.admin', EncryptHistoryMiddleware::class])
    ->group(function (): void {
        Route::get('/setup', [SchemaController::class, 'index'])->name('setup.index');
        Route::post('/setup', [SchemaController::class, 'activate'])
            ->middleware('password.confirm')->name('setup.activate');

        Route::middleware(RequireMailSchema::class)->group(function (): void {
            Route::get('/', [DraftController::class, 'index'])->name('index');
            if (config('nexvary.edition') === 'mail-center') {
                Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
                Route::put('/modules', [ModuleController::class, 'update'])->name('modules.update');
                Route::get('/confidential', [ConfidentialOwnerController::class, 'index'])->name('confidential.index');
                Route::prefix('/confidential/domains')->name('confidential.domains.')
                    ->middleware(['password.confirm', 'throttle:6,1,confidential-domain-'])
                    ->group(function (): void {
                        Route::post('/', [ConfidentialOwnerController::class, 'registerDomain'])->name('register');
                        Route::post('/{id}/verify', [ConfidentialOwnerController::class, 'verifyDomain'])->whereNumber('id')->name('verify');
                        Route::delete('/{id}', [ConfidentialOwnerController::class, 'removeDomain'])->whereNumber('id')->name('remove');
                    });
                Route::post('/confidential/drafts/{draft}', [ConfidentialOwnerController::class, 'store'])
                    ->whereNumber('draft')->middleware('throttle:8,1,confidential-issue-')->name('confidential.store');
                Route::put('/confidential/retention', [ConfidentialOwnerController::class, 'retention'])->name('confidential.retention');
                Route::delete('/confidential/{id}/content', [ConfidentialOwnerController::class, 'destroy'])
                    ->whereNumber('id')->name('confidential.delete');
                Route::delete('/confidential/{id}', [ConfidentialOwnerController::class, 'revoke'])
                    ->whereNumber('id')->name('confidential.revoke');
            }
            Route::get('/library/contacts/export', [ContactCsvController::class, 'export'])->name('library.contacts.export');
            Route::post('/library/contacts/import', [ContactCsvController::class, 'import'])->name('library.contacts.import');
            Route::post('/library/templates/preview', [LibraryController::class, 'preview'])->name('library.templates.preview');
            Route::post('/library/templates/import', [LibraryController::class, 'import'])->name('library.templates.import');
            Route::get('/library/templates/{item}/export', [LibraryController::class, 'export'])
                ->whereNumber('item')->name('library.templates.export');
            Route::put('/library/templates/favorite', [LibraryController::class, 'favorite'])->name('library.templates.favorite');
            Route::get('/library/{kind}', [LibraryController::class, 'index'])->whereIn('kind', ['contacts', 'templates'])->name('library.index');
            Route::post('/library/{kind}', [LibraryController::class, 'store'])->whereIn('kind', ['contacts', 'templates'])->name('library.store');
            Route::put('/library/{kind}/{item}', [LibraryController::class, 'update'])
                ->whereIn('kind', ['contacts', 'templates'])->whereNumber('item')->name('library.update');
            Route::delete('/library/{kind}/{item}', [LibraryController::class, 'destroy'])
                ->whereIn('kind', ['contacts', 'templates'])->whereNumber('item')->name('library.destroy');
            Route::get('/statistics', DashboardController::class)->name('dashboard');
            Route::get('/domains', [DomainController::class, 'index'])->name('domains.index');
            Route::post('/domains', [DomainController::class, 'scan'])->middleware('throttle:8,1')->name('domains.scan');
            Route::get('/outbox', [DeliveryController::class, 'index'])->name('outbox.index');
            Route::get('/sent', [DeliveryController::class, 'index'])->name('outbox.sent');
            Route::get('/scheduled', [DeliveryController::class, 'index'])->name('outbox.scheduled');
            Route::post('/outbox/{draft}', [DeliveryController::class, 'queue'])->whereNumber('draft')
                ->middleware('throttle:10,1,mail-center-queue-')->name('outbox.queue');
            Route::delete('/outbox/{delivery}', [DeliveryController::class, 'cancel'])->whereNumber('delivery')->name('outbox.cancel');
            Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
            Route::post('/inbox/search', [InboxController::class, 'search'])->middleware('throttle:12,1,mail-center-search-')->name('inbox.search');
            Route::delete('/inbox/search', [InboxController::class, 'clearSearch'])->name('inbox.search.clear');
            Route::get('/inbox/{account}/folders', FoldersController::class)->whereNumber('account')
                ->middleware('throttle:12,1,mail-center-folder-list-')->name('inbox.folders');
            Route::post('/inbox/{account}/folders', [FoldersController::class, 'create'])->whereNumber('account')
                ->middleware('throttle:6,1,mail-center-folder-create-')->name('folders.create');
            Route::get('/inbox/{account}/folders/message', [FoldersController::class, 'message'])->whereNumber('account')
                ->middleware('throttle:12,1,mail-center-folder-message-')->name('folders.message');
            Route::post('/inbox/{account}/folders/state/{action}', [FoldersController::class, 'changeState'])->whereNumber('account')
                ->middleware('throttle:10,1,mail-center-message-state-')->name('folders.state');
            Route::get('/inbox/{account}/folders/attachment/{key}', [FoldersController::class, 'attachment'])->whereNumber('account')
                ->where('key', '[a-f0-9]{64}')->middleware('throttle:12,1,mail-center-download-')->name('folders.attachment');
            Route::get('/inbox/messages/{message}/attachments/{key}', [MessageController::class, 'attachment'])
                ->whereNumber('message')->where('key', '[a-f0-9]{64}')->middleware('throttle:12,1,mail-center-download-')->name('inbox.attachment');
            Route::post('/inbox/messages/{message}/compose/{mode}', [MessageController::class, 'compose'])
                ->whereNumber('message')->whereIn('mode', ['reply', 'reply-all', 'forward'])
                ->middleware('throttle:10,1,mail-center-compose-')->name('inbox.compose');
            Route::post('/inbox/messages/{message}/state/{action}', [MessageController::class, 'changeState'])
                ->whereNumber('message')->middleware('throttle:10,1,mail-center-message-state-')->name('inbox.state');
            Route::get('/inbox/messages/{message}', [MessageController::class, 'show'])->whereNumber('message')->name('inbox.message');
            Route::post('/inbox/{account}/sync', [InboxController::class, 'sync'])->whereNumber('account')
                ->block(50)->middleware('throttle:5,1,mail-center-sync-')->name('inbox.sync');
            Route::get('/data-export', DataExportController::class)
                ->middleware(['password.confirm', 'throttle:3,1'])->name('data.export');
            Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
            Route::patch('/accounts/{account}/enabled', [AccountSettingsController::class, 'enabled'])
                ->whereNumber('account')->name('accounts.enabled');
            Route::delete('/accounts/{account}', [AccountSettingsController::class, 'destroy'])
                ->whereNumber('account')->middleware('password.confirm')->name('accounts.destroy');
            Route::post('/accounts/{account}/verify-sender', [AccountSettingsController::class, 'verifySender'])
                ->whereNumber('account')->middleware(['password.confirm', 'throttle:8,1'])->name('accounts.verify-sender');
            Route::post('/accounts/{account}/default', [AccountSettingsController::class, 'default'])
                ->whereNumber('account')->name('accounts.default');
            Route::post('/accounts/custom', [CustomAccountController::class, 'store'])
                ->middleware(['password.confirm', 'throttle:5,1'])->name('accounts.custom.store');
            Route::post('/accounts/postmark', PostmarkAccountController::class)
                ->middleware(['password.confirm', 'throttle:5,1'])->name('accounts.postmark.store');
            Route::post('/accounts/{provider}/connect', [AccountController::class, 'connect'])
                ->block(20)->middleware('password.confirm')->name('accounts.connect');
            Route::post('/accounts/{provider}/reconnect/{account}', [AccountController::class, 'connect'])
                ->whereNumber('account')->block(20)->middleware('password.confirm')->name('accounts.reconnect');
            Route::get('/accounts/{provider}/callback', [AccountController::class, 'callback'])
                ->block(60)->name('accounts.callback');
            Route::post('/identities/mailboxes/{account}/brand', [IdentityController::class, 'brand'])
                ->whereNumber('account')->name('identities.brand');
            Route::get('/identities', [IdentityController::class, 'index'])->name('identities.index');
            Route::post('/identities', [IdentityController::class, 'store'])->name('identities.store');
            Route::put('/identities/{identity}', [IdentityController::class, 'update'])->whereNumber('identity')->name('identities.update');
            Route::put('/identities/{identity}/default', [IdentityController::class, 'setDefault'])
                ->whereNumber('identity')->name('identities.default');
            Route::delete('/identities/{identity}', [IdentityController::class, 'destroy'])->whereNumber('identity')->name('identities.destroy');
            Route::get('/drafts/{draft}/privacy', PrivacyController::class)->whereNumber('draft')->name('privacy');
            Route::post('/drafts/{draft}/attachments/{attachment}/png-copy', [PrivacyController::class, 'cleanCopy'])
                ->whereNumber('draft')->whereNumber('attachment')->name('privacy.png-copy');
            Route::post('/drafts/{draft}/attachments/{attachment}/clean-copy', [PrivacyController::class, 'cleanCopy'])
                ->whereNumber('draft')->whereNumber('attachment')->name('privacy.clean-copy');
            Route::post('/drafts/{draft}/attachments', [AttachmentController::class, 'store'])->whereNumber('draft')->name('attachments.store');
            Route::get('/drafts/{draft}/attachments/{attachment}', [AttachmentController::class, 'show'])
                ->whereNumber('draft')->whereNumber('attachment')->name('attachments.show');
            Route::delete('/drafts/{draft}/attachments/{attachment}', [AttachmentController::class, 'destroy'])
                ->whereNumber('draft')->whereNumber('attachment')->name('attachments.destroy');
            Route::post('/drafts', [DraftController::class, 'store'])->name('drafts.store');
            Route::get('/drafts/{draft}', [DraftController::class, 'edit'])->whereNumber('draft')->name('drafts.edit');
            Route::put('/drafts/{draft}', [DraftController::class, 'update'])->whereNumber('draft')->name('drafts.update');
            Route::delete('/drafts/{draft}', [DraftController::class, 'destroy'])->whereNumber('draft')->name('drafts.destroy');
        });
    });
