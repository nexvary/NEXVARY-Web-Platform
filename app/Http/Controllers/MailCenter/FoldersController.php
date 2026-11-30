<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\FolderDirectory;
use App\MailCenter\Mailbox\InboundAttachments;
use App\MailCenter\Mailbox\InboxActions;
use App\MailCenter\Mailbox\InboxMessage;
use App\MailCenter\Mailbox\MessageAction;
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
    private const FOLDER_FIELDS = ['id' => true, 'name' => true, 'children' => true, 'open' => true, 'cursor' => true];

    public function __invoke(Request $request, FolderDirectory $directory, int $account): Response
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $request->query('folder') === null ? null : $this->open($request, $mailbox, 'folder');
        $directoryPage = $request->query('directory') === null ? null : $this->open($request, $mailbox, 'directory');
        abort_if($directoryPage !== null && ($mailbox->provider !== 'microsoft'
            || $directoryPage['parent'] !== ($context['children'] ?? null)), 404);
        $result = ['folders' => [], 'limited' => false];
        $messages = ['messages' => [], 'limited' => false];
        $failed = false;
        try {
            if ($context === null || $context['children'] !== null) {
                $result = $directory->read($mailbox, $context['children'] ?? null, $directoryPage['cursor'] ?? null);
            }
        } catch (ProviderAuthorizationFailed) {
            $failed = true;
        }
        $messagesFailed = false;
        try {
            if ($context !== null && $context['open']) {
                $messages = $directory->messages($mailbox, $context['id'], $context['cursor'] ?? null);
            }
        } catch (ProviderAuthorizationFailed) {
            $messagesFailed = true;
        }
        $firstFolder = $context === null ? null : array_diff_key($context, ['cursor' => true]);
        $folderRoute = ['account' => $mailbox] + ($firstFolder === null ? [] : [
            'folder' => $this->seal($mailbox, 'folder', $firstFolder),
        ]);

        return Inertia::render('admin/mail-center/folders', [
            'address' => $mailbox->address,
            'labelDirectory' => $mailbox->provider === 'google',
            'readOnlyMessages' => $mailbox->provider === 'custom',
            'messagesFailed' => $messagesFailed,
            'requestFailed' => $failed,
            'limited' => $result['limited'],
            'nextDirectoryUrl' => isset($result['next']) ? route('admin.mail-center.inbox.folders', $folderRoute + [
                'directory' => $this->seal($mailbox, 'directory', ['parent' => $context['children'] ?? null, 'cursor' => $result['next']]),
            ], false) : null,
            'firstDirectoryUrl' => $directoryPage === null ? null : route('admin.mail-center.inbox.folders', $folderRoute, false),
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
            'nextMessagesUrl' => isset($messages['next'])
                ? $this->folderUrl($mailbox, array_replace($context, ['cursor' => $messages['next']])) : null,
            'firstMessagesUrl' => isset($context['cursor']) ? $this->folderUrl($mailbox, $firstFolder) : null,
            'actionResult' => $request->session()->get('mail.inbox.action'),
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
                'hasAttachments' => $details['hasAttachments'] ?? false,
                'unread' => $details['unread'] ?? null,
            ],
            'composeActions' => [],
            'stateActions' => collect($this->messageActions($mailbox, $context, $details))->mapWithKeys(fn (MessageAction $action): array => [
                $action->value => route('admin.mail-center.folders.state', [
                    'account' => $mailbox, 'action' => $action->value, 'message' => $request->query('message'),
                ], false),
            ]),
            'actionResult' => $request->session()->get('mail.inbox.action'),
            'readOnlyFolder' => $mailbox->provider === 'custom',
            'archiveNeedsInbox' => $mailbox->provider === 'google' && $context['id'] !== 'INBOX',
            'conversation' => [],
            'backToFolder' => true,
            'inboxUrl' => $this->folderUrl($mailbox, $context),
        ]);
    }

    public function changeState(Request $request, InboxActions $actions, int $account, MessageAction $action): RedirectResponse
    {
        $mailbox = $this->mailbox($request, $account);
        $context = $this->open($request, $mailbox, 'message');
        abort_unless(in_array($action, $this->folderActions($mailbox, $context), true), 404);
        $status = $actions->applyToRemote($mailbox, $context['remote'], $action);
        $destination = $action->movesMessage() && $status === 'succeeded'
            ? $this->folderUrl($mailbox, array_diff_key($context, ['cursor' => true]))
            : route('admin.mail-center.folders.message', ['account' => $mailbox, 'message' => $request->query('message')]);

        return redirect()->to($destination, 303)->with('mail.inbox.action', [
            'status' => $status,
            'message' => __('mail_center.mailbox_action_'.$status),
        ]);
    }

    /** @return list<MessageAction> */
    private function folderActions(MailAccount $mailbox, array $context): array
    {
        return match ($mailbox->provider) {
            'microsoft' => MessageAction::cases(),
            'google' => match ($context['id']) {
                'INBOX' => MessageAction::cases(),
                'SPAM' => [MessageAction::MarkRead, MessageAction::MarkUnread, MessageAction::Star, MessageAction::Unstar, MessageAction::Trash],
                'TRASH' => [MessageAction::MarkRead, MessageAction::MarkUnread, MessageAction::Star, MessageAction::Unstar],
                default => [MessageAction::MarkRead, MessageAction::MarkUnread, MessageAction::Star, MessageAction::Unstar, MessageAction::Spam, MessageAction::Trash],
            },
            default => [],
        };
    }

    /** @return list<MessageAction> */
    private function messageActions(MailAccount $mailbox, array $context, ?array $details): array
    {
        if ($details === null) {
            return [];
        }

        return array_filter($this->folderActions($mailbox, $context), static fn (MessageAction $action): bool => match ($action) {
            MessageAction::MarkRead => ($details['unread'] ?? null) === true,
            MessageAction::MarkUnread => ($details['unread'] ?? null) === false,
            MessageAction::Star => ($details['starred'] ?? null) === false,
            MessageAction::Unstar => ($details['starred'] ?? null) === true,
            default => true,
        });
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
        $context = array_intersect_key($folder, self::FOLDER_FIELDS);

        return route('admin.mail-center.inbox.folders', [
            'account' => $mailbox, 'folder' => $this->seal($mailbox, 'folder', $context),
        ], false);
    }

    private function messageUrl(MailAccount $mailbox, array $folder, InboxMessage $message): string
    {
        return route('admin.mail-center.folders.message', [
            'account' => $mailbox, 'message' => $this->seal($mailbox, 'message', array_intersect_key($folder, self::FOLDER_FIELDS) + [
                'remote' => $message->remoteId, 'subject' => mb_strcut($message->subject, 0, 255, 'UTF-8'), 'sender' => mb_strcut($message->sender, 0, 160, 'UTF-8'),
            ]),
        ], false);
    }

    private function seal(MailAccount $mailbox, string $kind, array $item): string
    {
        return Crypt::encryptString(json_encode([
            'kind' => $kind, 'account' => $mailbox->id, 'owner' => $mailbox->user_id, 'provider' => $mailbox->provider,
            'expires' => now()->addMinutes(30)->getTimestamp(), 'item' => $item,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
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
