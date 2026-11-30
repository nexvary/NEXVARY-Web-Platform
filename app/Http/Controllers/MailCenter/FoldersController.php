<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\FolderDirectory;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class FoldersController
{
    public function __invoke(Request $request, FolderDirectory $directory, int $account): Response
    {
        $mailbox = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->where('enabled', true)->findOrFail($account);
        try {
            $result = $directory->read($mailbox);
        } catch (ProviderAuthorizationFailed) {
            $result = null;
        }

        return Inertia::render('admin/mail-center/folders', [
            'address' => $mailbox->address,
            'labelDirectory' => $mailbox->provider === 'google',
            'requestFailed' => $result === null,
            'limited' => $result['limited'] ?? false,
            'folders' => $result['folders'] ?? [],
            'inboxUrl' => route('admin.mail-center.inbox.index', ['account' => $mailbox->id], false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }
}
