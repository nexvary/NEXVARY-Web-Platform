<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Confidential\ConfidentialMessage;
use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\StandaloneModules;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Support\SecurityAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class ConfidentialOwnerController
{
    public function index(Request $request): InertiaResponse
    {
        $origin = $this->origin($request);
        $owner = (int) $request->user()->getAuthIdentifier();
        $now = now()->timestamp;

        return Inertia::render('admin/mail-center/confidential', [
            'records' => ConfidentialMessage::query()->where('user_id', $owner)->latest('id')->simplePaginate(25)
                ->through(function (ConfidentialMessage $message) use ($now): array {
                    $expires = $message->expires_at ?? $message->absolute_expiry;
                    $state = match (true) {
                        $message->revoked_at !== null => 'revoked',
                        $expires <= $now => 'expired',
                        $message->open_limit !== null && $message->open_count >= $message->open_limit => 'exhausted',
                        $message->open_count > 0 => 'opened',
                        default => 'unopened',
                    };

                    return [
                        'id' => $message->id,
                        'status' => $state,
                        'opens' => $message->open_count,
                        'expires' => $expires,
                        'revokeUrl' => route('admin.mail-center.confidential.revoke', $message, false),
                    ];
                }),
            'composerUrl' => route('admin.mail-center.index', absolute: false),
            'issued' => ($encrypted = $request->session()->pull('mail.confidential.issued')) !== null
                ? $origin.route('mail-center.confidential.read', absolute: false).'#'.Crypt::decryptString($encrypted)
                : null,
        ]);
    }

    public function store(Request $request, int $draft, ConfidentialMessages $messages, FormattedBody $formatter): RedirectResponse
    {
        $this->origin($request);
        $owner = (int) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'between:1,43200'],
            'start_on_open' => ['required', 'boolean'],
            'one_time' => ['required', 'boolean'],
            'confidential_password' => ['nullable', 'string', 'min:8', 'not_regex:/[\x00-\x1f\x7f]/', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > ConfidentialMessages::MAX_PASSWORD_BYTES) {
                    $fail(__('mail_center.confidential_password_length'));
                }
            }],
        ]);
        $source = MailDraft::query()->where('user_id', $owner)->findOrFail($draft);
        $html = $formatter->draftHtml($source, activeLinks: false);
        $body = $html === null ? $source->body : $formatter->text($html);
        $files = $source->attachments()->orderBy('id')->get();
        if (blank($body) && $files->isEmpty()) {
            return back(303)->withErrors(['confidential' => __('mail_center.confidential_empty_draft')]);
        }
        if ($files->count() > MailAttachment::MAX_COUNT || $files->sum('size') > MailAttachment::MAX_KIB * 1024) {
            return back(303)->withErrors(['confidential' => __('mail_center.attachment_limit')]);
        }

        $attachments = [];
        foreach ($files as $file) {
            $contents = base64_decode($file->contents, true);
            if (! isset(MailAttachment::FILE_TYPES[$file->media_type]) || $contents === false || strlen($contents) !== $file->size) {
                return back(303)->withErrors(['confidential' => __('mail_center.confidential_attachment_unavailable')]);
            }
            $attachments[] = ['name' => $file->name, 'contents' => $file->contents];
        }

        $issued = DB::transaction(function () use ($request, $messages, $owner, $source, $body, $data, $html, $attachments): array {
            $issued = $messages->create($owner, $source->subject ?? '', $body ?? '', (int) $data['minutes'] * 60,
                $request->boolean('start_on_open'), $request->boolean('one_time') ? 1 : null,
                $html, $data['confidential_password'] ?? null, $attachments);
            SecurityAudit::record($request, 'mail.confidential.issued', ['message_id' => $issued['id']]);

            return $issued;
        }, 3);
        $request->session()->flash('mail.confidential.issued', Crypt::encryptString($issued['token']));

        return to_route('admin.mail-center.confidential.index', status: 303);
    }

    public function revoke(Request $request, int $id, ConfidentialMessages $messages): RedirectResponse
    {
        $this->origin($request);
        DB::transaction(function () use ($messages, $request, $id): void {
            if ($messages->revoke((int) $request->user()->getAuthIdentifier(), $id)) {
                SecurityAudit::record($request, 'mail.confidential.revoked', ['message_id' => $id]);
            }
        }, 3);

        return back(303);
    }

    private function origin(Request $request): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        abort_unless(StandaloneModules::enabled('confidential')
            && $request->isSecure() && $origin === $request->getSchemeAndHttpHost(), 404);

        return $origin;
    }
}
