<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Confidential\ConfidentialDomains;
use App\MailCenter\Confidential\ConfidentialMessage;
use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\Confidential\ConfidentialNotice;
use App\MailCenter\Confidential\ConfidentialRetention;
use App\MailCenter\Confidential\GoogleRecipientIdentity;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Support\SecurityAudit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class ConfidentialOwnerController
{
    public function index(Request $request, ConfidentialRetention $retention, ConfidentialDomains $domains): InertiaResponse
    {
        $origin = $this->origin($request);
        $owner = (int) $request->user()->getAuthIdentifier();
        $now = now()->timestamp;

        $encryptedCode = $request->session()->pull('mail.confidential.code');
        $issuedHost = $request->session()->pull('mail.confidential.issued_host');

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
                        'deleteUrl' => in_array($state, ['revoked', 'expired'], true)
                            ? route('admin.mail-center.confidential.delete', $message, false) : null,
                        'revokeUrl' => route('admin.mail-center.confidential.revoke', $message, false),
                    ];
                }),
            'domainOptions' => ConfidentialDomains::allowedHosts(),
            'readerDomains' => $domains->list($owner)->map(fn (array $domain): array => $domain + [
                'verifyUrl' => route('admin.mail-center.confidential.domains.verify', $domain['id'], false),
                'removeUrl' => route('admin.mail-center.confidential.domains.remove', $domain['id'], false),
            ]),
            'registerDomainUrl' => route('admin.mail-center.confidential.domains.register', absolute: false),
            'retentionDays' => $retention->days($owner),
            'retentionOptions' => ConfidentialRetention::DAYS,
            'retentionUrl' => route('admin.mail-center.confidential.retention', absolute: false),
            'composerUrl' => route('admin.mail-center.index', absolute: false),
            'readerCode' => $encryptedCode === null ? null : Crypt::decryptString($encryptedCode),
            'issued' => ($encrypted = $request->session()->pull('mail.confidential.issued')) !== null
                ? ($issuedHost ? 'https://'.$issuedHost : $origin).route('mail-center.confidential.read', absolute: false).'#'.Crypt::decryptString($encrypted)
                : null,
        ]);
    }

    public function store(Request $request, int $draft, ConfidentialMessages $messages, FormattedBody $formatter, ConfidentialNotice $notice): RedirectResponse
    {
        $origin = $this->origin($request);
        $owner = (int) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'between:1,43200'],
            'start_on_open' => ['required', 'boolean'],
            'reader_label' => ['nullable', 'string', 'max:60'],
            'reader_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'send_notice' => ['sometimes', 'required', 'boolean'],
            'reader_host' => ['nullable', 'string', 'max:253'],
            'verify_google_recipient' => ['sometimes', 'required', 'boolean'],
            'one_time' => ['required', 'boolean'],
            'confidential_password' => ['nullable', 'string', 'min:8', 'not_regex:/[\x00-\x1f\x7f]/', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > ConfidentialMessages::MAX_PASSWORD_BYTES) {
                    $fail(__('mail_center.confidential_password_length'));
                }
            }],
        ]);
        $googleRecipient = $request->boolean('verify_google_recipient');
        if ($googleRecipient && (! $request->boolean('send_notice') || ! GoogleRecipientIdentity::configured())) {
            throw ValidationException::withMessages(['verify_google_recipient' => __('mail_center.recipient_verification_unavailable')]);
        }
        $host = $data['reader_host'] ?? null;
        if ($host !== null && ($googleRecipient || ! app(ConfidentialDomains::class)->verified($host, $owner))) {
            throw ValidationException::withMessages(['reader_host' => __('mail_center.reader_hostname_unavailable')]);
        }
        if ($host !== null) {
            $origin = 'https://'.$host;
        }
        $noticeKey = null;
        $mailbox = null;
        $recipient = null;
        $code = null;
        $when = CarbonImmutable::now('UTC');
        if ($request->boolean('send_notice')) {
            $notification = $request->validate([
                'notice_recipient' => ['required', 'string', 'email:rfc', 'max:254'],
                'notice_mailbox' => ['required', 'integer', 'min:1'],
                'notice_confirmed' => ['accepted'],
                'notice_request' => ['required', 'uuid'],
                'notice_at' => ['nullable', 'date_format:Y-m-d\\TH:i:sP', 'after:now'],
            ]);
            $mailbox = MailAccount::query()->where('user_id', $owner)->where('enabled', true)
                ->sendCapable()->findOrFail($notification['notice_mailbox']);
            $noticeKey = hash_hmac('sha256', $owner.':'.$draft.':'.$notification['notice_request'], (string) config('app.key'));
            $recipient = $notification['notice_recipient'];
            $code = $googleRecipient ? null : str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
            $when = isset($notification['notice_at']) ? CarbonImmutable::parse($notification['notice_at'])->utc() : $when;
            $lifetime = $request->boolean('start_on_open') ? ConfidentialMessages::MAX_SECONDS : (int) $data['minutes'] * 60;
            if ($when->getTimestamp() >= now()->timestamp + $lifetime) {
                throw ValidationException::withMessages(['notice_at' => __('mail_center.confidential_notice_deadline')]);
            }
        }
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

        $issued = DB::transaction(function () use ($request, $messages, $owner, $source, $body, $data, $html, $attachments, $notice, $noticeKey, $mailbox, $recipient, $code, $when, $origin, $googleRecipient, $host): ?array {
            if ($noticeKey !== null && ConfidentialMessage::query()->where('notice_key', $noticeKey)->exists()) {
                return null;
            }
            $issued = $messages->create($owner, $source->subject ?? '', $body ?? '', (int) $data['minutes'] * 60,
                $request->boolean('start_on_open'), $mailbox !== null || $request->boolean('one_time') ? 1 : null,
                $html, $data['confidential_password'] ?? null, $attachments, $noticeKey, $code, $recipient, $data['reader_label'] ?? null, $data['reader_color'] ?? null, $googleRecipient, $host);
            if ($mailbox !== null) {
                $link = $origin.route('mail-center.confidential.read', absolute: false).'#'.$issued['token'];
                $notice->queue($owner, $issued['id'], $mailbox, $recipient, $link, $when);
            }
            SecurityAudit::record($request, 'mail.confidential.issued', ['message_id' => $issued['id']]);

            return $issued;
        }, 3);
        if ($issued !== null) {
            if ($code !== null) {
                $request->session()->flash('mail.confidential.code', Crypt::encryptString($code));
            } else {
                $request->session()->flash('mail.confidential.issued', Crypt::encryptString($issued['token']));
                $request->session()->flash('mail.confidential.issued_host', $host);
            }
        }

        return to_route('admin.mail-center.confidential.index', status: 303);
    }

    public function registerDomain(Request $request, ConfidentialDomains $domains): RedirectResponse
    {
        $this->origin($request);
        $host = $request->validate(['host' => ['required', 'string', 'max:253']])['host'];
        $domains->create((int) $request->user()->getAuthIdentifier(), $host);

        return back(303);
    }

    public function verifyDomain(Request $request, ConfidentialDomains $domains, int $id): RedirectResponse
    {
        $this->origin($request);
        if (! $domains->verify((int) $request->user()->getAuthIdentifier(), $id)) {
            return back(303)->withErrors(['host' => __('mail_center.reader_hostname_unverified')]);
        }

        return back(303);
    }

    public function removeDomain(Request $request, ConfidentialDomains $domains, int $id): RedirectResponse
    {
        $this->origin($request);
        $domains->remove((int) $request->user()->getAuthIdentifier(), $id);

        return back(303);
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

    public function retention(Request $request, ConfidentialRetention $retention): RedirectResponse
    {
        $this->origin($request);
        $days = (int) $request->validate(['days' => ['required', 'integer', 'in:'.implode(',', ConfidentialRetention::DAYS)]])['days'];
        DB::transaction(function () use ($request, $retention, $days): void {
            $retention->configure((int) $request->user()->getAuthIdentifier(), $days);
            SecurityAudit::record($request, 'mail.confidential.retention_changed', ['days' => $days]);
        }, 3);

        return back(303);
    }

    public function destroy(Request $request, ConfidentialRetention $retention, int $id): RedirectResponse
    {
        $this->origin($request);
        DB::transaction(function () use ($request, $retention, $id): void {
            abort_unless($retention->delete((int) $request->user()->getAuthIdentifier(), $id), 404);
            SecurityAudit::record($request, 'mail.confidential.deleted', ['message_id' => $id]);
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
