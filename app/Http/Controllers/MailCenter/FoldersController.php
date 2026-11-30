<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\FolderDirectory;
use App\MailCenter\Mailbox\InboundAttachments;
use App\MailCenter\Mailbox\InboxMessage;
use App\MailCenter\Mailbox\MessageDetailReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as DownloadResponse;

final class FoldersController
{
    public function __invoke(Request $request, FolderDirectory $directory, int $account): Response
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $request->query('folder') === null ? null : $this->open($request, $mailbox, 'folder');
        $result = ['folders' => [], 'limited' => false];
        $messages = ['messages' => [], 'limited' => false];
        $failed = false;
        try {
            if ($context === null || $context['children'] !== null) {
                $result = $directory->read($mailbox, $context['children'] ?? null);
            }
            if ($context !== null && $context['open']) {
                $messages = $directory->messages($mailbox, $context['id']);
            }
        } catch (ProviderAuthorizationFailed) {
            $failed = true;
        }

        return Inertia::render('admin/mail-center/folders', [
            'address' => $mailbox->address,
            'labelDirectory' => $mailbox->provider === 'google',
            'requestFailed' => $failed,
            'limited' => $result['limited'],
            'folders' => array_map(fn (array $folder): array => [
                'name' => $folder['name'],
                'unread' => $folder['unread'],
                'hasChildren' => $folder['hasChildren'],
                'url' => ($folder['open'] || $folder['children'] !== null)
                    ? $this->folderUrl($mailbox, $folder) : null,
            ], $result['folders']),
            'selectedFolder' => $context === null ? null : ['name' => $context['name'], 'canRead' => $context['open']],
            'messages' => array_map(fn (InboxMessage $message): array => [
                'subject' => $message->subject,
                'sender' => $message->sender,
                'snippet' => $message->snippet,
                'receivedAt' => $message->receivedAt->toIso8601String(),
                'unread' => $message->unread,
                'url' => $this->messageUrl($mailbox, $context, $message),
            ], $messages['messages']),
            'moreMessages' => $messages['limited'],
            'createUrl' => ($context === null || $mailbox->provider === 'microsoft')
                ? route('admin.mail-center.folders.create', ['account' => $mailbox] + ($context === null ? [] : ['folder' => $request->query('folder')]), false)
                : null,
            'folderResult' => $request->session()->get('mail.inbox.folder'),
            'rootUrl' => route('admin.mail-center.inbox.folders', $mailbox, false),
            'inboxUrl' => route('admin.mail-center.inbox.index', ['account' => $mailbox->id], false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }

    public function create(Request $request, FolderDirectory $directory, int $account): RedirectResponse
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $request->query('folder') === null ? null : $this->open($request, $mailbox, 'folder');
        $data = $request->validate(['mail_folder_name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1f\x7f]/']]);
        try {
            $directory->create($mailbox, $data['mail_folder_name'], $context['id'] ?? null);
            $result = ['ok' => true, 'message' => __('mail_center.folder_created')];
        } catch (ProviderAuthorizationFailed) {
            $result = ['ok' => false, 'message' => __('mail_center.folder_create_failed')];
        }

        return to_route('admin.mail-center.inbox.folders', ['account' => $mailbox] + ($context === null ? [] : ['folder' => $request->query('folder')]), 303)
            ->with('mail.inbox.folder', $result);
    }

    public function message(Request $request, MessageDetailReader $reader, int $account): Response
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $this->open($request, $mailbox, 'message');
        try {
            $details = $reader->read($mailbox, $context['remote'], $context['id']);
        } catch (ProviderAuthorizationFailed) {
            $details = null;
        }

        return Inertia::render('admin/mail-center/message', [
            'message' => [
                'subject' => $context['subject'],
                'sender' => $context['sender'],
                'snippet' => '',
                'body' => $details['body'] ?? null,
                'headers' => $details['headers'] ?? [],
                'attachments' => array_map(fn (array $file): array => [
                    'key' => $file['key'],
                    'name' => $file['name'],
                    'size' => $file['size'],
                    'url' => route('admin.mail-center.folders.attachment', [
                        'account' => $mailbox, 'key' => $file['key'], 'message' => $request->query('message'),
                    ], false),
                ], $details['attachments'] ?? []),
                'providerAvailable' => $details !== null,
            ],
            'composeActions' => [],
            'stateActions' => [],
            'actionResult' => null,
            'conversation' => [],
            'backToFolder' => true,
            'inboxUrl' => $this->folderUrl($mailbox, $context),
        ]);
    }

    public function attachment(Request $request, InboundAttachments $attachments, int $account, string $key): DownloadResponse
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $this->open($request, $mailbox, 'message');
        try {
            $file = $attachments->download($mailbox, $context['remote'], $key, $context['id']);
        } catch (ProviderAuthorizationFailed) {
            abort(404);
        }
        abort_if($file === null, 404);

        return InboxAttachmentResponse::make($file);
    }

    private function mailbox(Request $request, int $account): MailAccount
    {
        return MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->where('enabled', true)->findOrFail($account);
    }

    private function folderUrl(MailAccount $mailbox, array $folder): string
    {
        $context = array_intersect_key($folder, array_flip(['id', 'name', 'children', 'open']));

        return route('admin.mail-center.inbox.folders', [
            'account' => $mailbox, 'folder' => $this->seal($mailbox, 'folder', $context),
        ], false);
    }

    private function messageUrl(MailAccount $mailbox, array $folder, InboxMessage $message): string
    {
        return route('admin.mail-center.folders.message', [
            'account' => $mailbox, 'message' => $this->seal($mailbox, 'message', $folder + [
                'remote' => $message->remoteId, 'subject' => mb_substr($message->subject, 0, 255), 'sender' => mb_substr($message->sender, 0, 160),
            ]),
        ], false);
    }

    private function seal(MailAccount $mailbox, string $kind, array $item): string
    {
        return Crypt::encryptString(json_encode([
            'kind' => $kind, 'account' => $mailbox->id, 'owner' => $mailbox->user_id, 'provider' => $mailbox->provider,
            'expires' => now()->addMinutes(30)->getTimestamp(), 'item' => $item,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE));
    }

    private function open(Request $request, MailAccount $mailbox, string $kind): array
    {
        $token = $request->query($kind);
        abort_unless(is_string($token) && strlen($token) <= 8192, 404);
        try {
            $data = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            abort(404);
        }
        abort_unless(is_array($data) && ($data['kind'] ?? null) === $kind && ($data['account'] ?? null) === $mailbox->id
            && ($data['owner'] ?? null) === $mailbox->user_id && ($data['provider'] ?? null) === $mailbox->provider
            && is_int($data['expires'] ?? null) && $data['expires'] > now()->getTimestamp()
            && is_array($data['item'] ?? null), 404);

        return $data['item'];
    }
}
