<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Confidential\ConfidentialDomains;
use App\MailCenter\Confidential\GoogleRecipientIdentity;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailLibraryItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class DraftController
{
    public function index(Request $request): Response
    {
        $templateId = $request->query('template');
        $template = null;
        if ($templateId !== null) {
            abort_unless(is_string($templateId) && ctype_digit($templateId) && strlen($templateId) <= 18, 404);
            $template = MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), 'templates')->findOrFail($templateId);
        }

        return $this->page($request, template: $template);
    }

    public function edit(Request $request, int $draft): Response
    {
        return $this->page($request, $this->drafts($request)->findOrFail($draft));
    }

    public function store(Request $request): RedirectResponse
    {
        $draft = new MailDraft($this->draftData($request));
        $draft->user_id = $request->user()->getAuthIdentifier();
        $draft->save();

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    public function update(Request $request, int $draft): RedirectResponse
    {
        $existing = $this->drafts($request)->findOrFail($draft);
        $existing->update($this->draftData($request, $existing));

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    public function destroy(Request $request, int $draft): RedirectResponse
    {
        $this->drafts($request)->findOrFail($draft)->delete();

        return to_route('admin.mail-center.index', status: 303);
    }

    private function page(Request $request, ?MailDraft $draft = null, ?MailLibraryItem $template = null): Response
    {
        $drafts = $this->drafts($request)
            ->latest('updated_at')
            ->orderByDesc('id')
            ->simplePaginate(20, ['id', 'subject', 'updated_at'])
            ->through(fn (MailDraft $item): array => [
                'id' => $item->id,
                'subject' => $item->subject,
                'updatedAt' => $item->updated_at?->toIso8601String(),
                'url' => route('admin.mail-center.drafts.edit', $item, absolute: false),
            ])
            ->withPath(route('admin.mail-center.index', absolute: false));

        $confidential = StandaloneModules::enabled('confidential')
            && app('router')->has('admin.mail-center.confidential.index');

        return Inertia::render('admin/mail-center/drafts', [
            'verifiedReaderHosts' => $draft && $confidential ? app(ConfidentialDomains::class)
                ->list((int) $request->user()->getAuthIdentifier())->where('verified', true)->pluck('host')->all() : [],
            'googleRecipientVerification' => $confidential && GoogleRecipientIdentity::configured(),
            'noticeMailboxes' => $confidential && $draft
                ? MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
                    ->where('enabled', true)->sendCapable()->get(['id', 'address'])
                    ->map(fn (MailAccount $mailbox): array => ['id' => $mailbox->id, 'address' => $mailbox->address])
                : [],
            'drafts' => $drafts,
            'draft' => $draft?->only(['id', 'recipients', 'recipient_groups', 'subject', 'body', 'body_format']),
            'attachments' => $draft?->attachments()->orderBy('id')->get(['id', 'name', 'size'])->map(fn (MailAttachment $file): array => [
                'id' => $file->id,
                'name' => $file->name,
                'size' => $file->size,
                'url' => route('admin.mail-center.attachments.show', ['draft' => $draft, 'attachment' => $file], absolute: false),
            ]) ?? [],
            'contactsUrl' => route('admin.mail-center.library.index', 'contacts', absolute: false),
            'templatesUrl' => route('admin.mail-center.library.index', 'templates', absolute: false),
            'saveTemplateUrl' => $draft && config('nexvary.edition') === 'mail-center'
                ? route('admin.mail-center.library.index', ['kind' => 'templates', 'draft' => $draft->id], false)
                : null,
            'templates' => MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), 'templates')->latest('id')->limit(30)->get()
                ->map($this->templateData(...)),
            'selectedTemplate' => $template === null ? null : $this->templateData($template),
            'modulesUrl' => app('router')->has('admin.mail-center.modules.index')
                ? route('admin.mail-center.modules.index', absolute: false)
                : null,
            'confidentialUrl' => $confidential ? route('admin.mail-center.confidential.index', absolute: false) : null,
            'confidentialStoreUrl' => $draft && $confidential ? route('admin.mail-center.confidential.store', $draft, false) : null,
            'attachmentUrl' => $draft ? route('admin.mail-center.attachments.store', $draft, absolute: false) : null,
            'dashboardUrl' => route('admin.mail-center.dashboard', absolute: false),
            'domainsUrl' => route('admin.mail-center.domains.index', absolute: false),
            'outboxUrl' => route('admin.mail-center.outbox.index', absolute: false),
            'inboxUrl' => route('admin.mail-center.inbox.index', absolute: false),
            'identitiesUrl' => route('admin.mail-center.identities.index', absolute: false),
            'privacyUrl' => $draft ? route('admin.mail-center.privacy', $draft, absolute: false) : null,
            'reviewIdentities' => $draft && StandaloneModules::enabled('privacy_inspector')
                ? MailIdentity::availableTo((int) $request->user()->getAuthIdentifier())->with('mailbox:id,address')
                    ->get()->map(fn (MailIdentity $identity): array => [
                        'id' => $identity->id,
                        'label' => $identity->label,
                        'address' => $identity->senderAddress(),
                    ])
                : [],
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
            'indexUrl' => route('admin.mail-center.index', absolute: false),
            'saveUrl' => $draft
                ? route('admin.mail-center.drafts.update', $draft, absolute: false)
                : route('admin.mail-center.drafts.store', absolute: false),
        ]);
    }

    private function templateData(MailLibraryItem $item): array
    {
        $entry = $item->entry;

        return [
            'id' => $item->id,
            'title' => $entry['title'],
            'subject' => $entry['mail_subject'],
            'body' => $entry['mail_body'],
            'format' => $entry['mail_body_format'] ?? MailDraft::PLAIN_TEXT,
        ];
    }

    /** @return Builder<MailDraft> */
    private function drafts(Request $request): Builder
    {
        return MailDraft::query()->where('user_id', $request->user()->getAuthIdentifier());
    }

    private function draftData(Request $request, ?MailDraft $existing = null): array
    {
        $addressRule = ['required', 'string', 'email:rfc', 'max:254', 'distinct:ignore_case'];
        $data = $request->validate([
            'mail_recipients' => ['present', 'array', 'list', 'max:50'],
            'mail_recipients.*' => $addressRule,
            'mail_cc' => ['sometimes', 'array', 'list', 'max:50'],
            'mail_cc.*' => $addressRule,
            'mail_bcc' => ['sometimes', 'array', 'list', 'max:50'],
            'mail_bcc.*' => $addressRule,
            'mail_subject' => ['present', 'nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'mail_body_format' => ['sometimes', 'required', Rule::in(MailDraft::DRAFT_FORMATS)],
            'mail_body' => ['present', 'nullable', 'string', 'max:50000'],
        ]);

        $cc = $data['mail_cc'] ?? $existing?->recipient_groups['cc'] ?? [];
        $bcc = $data['mail_bcc'] ?? $existing?->recipient_groups['bcc'] ?? [];
        $all = [...$data['mail_recipients'], ...$cc, ...$bcc];
        if (count($all) > 50 || count(array_unique(array_map(mb_strtolower(...), $all))) !== count($all)) {
            throw ValidationException::withMessages(['mail_recipients' => __('mail_center.recipient_groups')]);
        }

        $format = $data['mail_body_format'] ?? $existing?->body_format ?? MailDraft::PLAIN_TEXT;
        $body = $data['mail_body'];
        if ($format === MailDraft::RICH_TEXT && $body !== null) {
            $body = app(FormattedBody::class)->sanitize($body);
            if (mb_strlen($body) > 50000) {
                throw ValidationException::withMessages(['mail_body' => __('validation.max.string', ['attribute' => __('mail_center.message_body'), 'max' => 50000])]);
            }
        }

        return [
            'recipient_groups' => ['cc' => $cc, 'bcc' => $bcc],
            'recipients' => $data['mail_recipients'],
            'subject' => $data['mail_subject'],
            'body' => $body,
            'body_format' => $format,
        ];
    }
}
