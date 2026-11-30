<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Models\MailLibraryItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DraftController
{
    public function index(Request $request): Response
    {
        return $this->page($request);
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
        $this->drafts($request)->findOrFail($draft)->update($this->draftData($request));

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    public function destroy(Request $request, int $draft): RedirectResponse
    {
        $this->drafts($request)->findOrFail($draft)->delete();

        return to_route('admin.mail-center.index', status: 303);
    }

    private function page(Request $request, ?MailDraft $draft = null): Response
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

        return Inertia::render('admin/mail-center/drafts', [
            'drafts' => $drafts,
            'draft' => $draft?->only(['id', 'recipients', 'subject', 'body']),
            'attachments' => $draft?->attachments()->orderBy('id')->get(['id', 'name', 'size'])->map(fn (MailAttachment $file): array => [
                'id' => $file->id,
                'name' => $file->name,
                'size' => $file->size,
                'url' => route('admin.mail-center.attachments.show', ['draft' => $draft, 'attachment' => $file], absolute: false),
            ]) ?? [],
            'contactsUrl' => route('admin.mail-center.library.index', 'contacts', absolute: false),
            'templatesUrl' => route('admin.mail-center.library.index', 'templates', absolute: false),
            'templates' => MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), 'templates')->latest('id')->limit(30)->get()
                ->map(fn (MailLibraryItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->entry['title'],
                    'subject' => $item->entry['mail_subject'],
                    'body' => $item->entry['mail_body'],
                ]),
            'attachmentUrl' => $draft ? route('admin.mail-center.attachments.store', $draft, absolute: false) : null,
            'dashboardUrl' => route('admin.mail-center.dashboard', absolute: false),
            'domainsUrl' => route('admin.mail-center.domains.index', absolute: false),
            'outboxUrl' => route('admin.mail-center.outbox.index', absolute: false),
            'inboxUrl' => route('admin.mail-center.inbox.index', absolute: false),
            'identitiesUrl' => route('admin.mail-center.identities.index', absolute: false),
            'privacyUrl' => $draft ? route('admin.mail-center.privacy', $draft, absolute: false) : null,
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
            'indexUrl' => route('admin.mail-center.index', absolute: false),
            'saveUrl' => $draft
                ? route('admin.mail-center.drafts.update', $draft, absolute: false)
                : route('admin.mail-center.drafts.store', absolute: false),
        ]);
    }

    /** @return Builder<MailDraft> */
    private function drafts(Request $request): Builder
    {
        return MailDraft::query()->where('user_id', $request->user()->getAuthIdentifier());
    }

    private function draftData(Request $request): array
    {
        $data = $request->validate([
            'mail_recipients' => ['present', 'array', 'list', 'max:50'],
            'mail_recipients.*' => ['required', 'string', 'email:rfc', 'max:254', 'distinct:ignore_case'],
            'mail_subject' => ['present', 'nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'mail_body' => ['present', 'nullable', 'string', 'max:50000'],
        ]);

        return [
            'recipients' => $data['mail_recipients'],
            'subject' => $data['mail_subject'],
            'body' => $data['mail_body'],
        ];
    }
}
