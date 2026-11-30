<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\Models\MailDraft;
use App\Models\MailLibraryItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class LibraryController
{
    public function index(Request $request, string $kind): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();

        return Inertia::render('admin/mail-center/library', [
            'kind' => $kind,
            'items' => MailLibraryItem::forOwner($owner, $kind)->latest('id')->simplePaginate(30)
                ->through(fn (MailLibraryItem $item): array => [
                    'id' => $item->id,
                    'entry' => $item->entry,
                    'url' => route('admin.mail-center.library.update', [$kind, $item], false),
                    'composeUrl' => $kind === 'templates' ? route('admin.mail-center.index', ['template' => $item->id], false) : null,
                ]),
            'samples' => $kind === 'templates' ? [
                'en' => __('mail_templates', locale: 'en'),
                'ar' => __('mail_templates', locale: 'ar'),
            ] : null,
            'richTemplates' => $kind === 'templates' && $this->richTemplatesEnabled(),
            'categoryOptions' => MailLibraryItem::TEMPLATE_CATEGORIES,
            'createUrl' => route('admin.mail-center.library.store', $kind, absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
            'csv' => $kind === 'contacts' ? [
                'exportUrl' => route('admin.mail-center.library.contacts.export', absolute: false),
                'importUrl' => route('admin.mail-center.library.contacts.import', absolute: false),
                'imported' => $request->session()->get('mail.library.imported'),
                'skipped' => $request->session()->get('mail.library.skipped'),
            ] : null,
            'alternateUrl' => route('admin.mail-center.library.index', $kind === 'contacts' ? 'templates' : 'contacts', absolute: false),
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $item = new MailLibraryItem;
        $item->user_id = $request->user()->getAuthIdentifier();
        $item->kind = $kind;
        $this->save($request, $kind, $item);

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    public function update(Request $request, string $kind, int $item): RedirectResponse
    {
        $this->save($request, $kind, MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), $kind)->findOrFail($item));

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    public function destroy(Request $request, string $kind, int $item): RedirectResponse
    {
        MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), $kind)->findOrFail($item)->delete();

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    private function save(Request $request, string $kind, MailLibraryItem $item): void
    {
        $shared = ['title' => ['required', 'string', 'max:120']];
        $data = $kind === 'contacts'
            ? $request->validate($shared + [
                'mail_contact_email' => ['required', 'string', 'email:rfc', 'max:254'],
                'group' => ['nullable', 'string', 'max:100'],
                'tags' => ['nullable', 'string', 'max:250'],
                'mail_contact_notes' => ['nullable', 'string', 'max:4000'],
                'excluded' => ['required', 'boolean'],
                'consent' => ['required', Rule::in(['unknown', 'confirmed', 'withdrawn'])],
            ])
            : $request->validate($shared + [
                'mail_subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
                'mail_body' => ['required', 'string', 'max:50000'],
                'mail_body_format' => ['sometimes', 'required', Rule::in($this->richTemplatesEnabled() || ($item->entry['mail_body_format'] ?? null) === MailDraft::RICH_TEXT
                    ? MailDraft::DRAFT_FORMATS : MailDraft::FORMATS)],
                'locale' => ['required', Rule::in(['ar', 'en'])],
                'category' => ['required', Rule::in(MailLibraryItem::TEMPLATE_CATEGORIES)],
            ]);

        if ($kind === 'contacts') {
            $data['excluded'] = $request->boolean('excluded');
        } else {
            $data['mail_body_format'] ??= $item->entry['mail_body_format'] ?? MailDraft::PLAIN_TEXT;
            if ($data['mail_body_format'] === MailDraft::RICH_TEXT) {
                $format = app(FormattedBody::class);
                $data['mail_body'] = $format->sanitize($data['mail_body']);
                if (blank($format->text($data['mail_body'])) || mb_strlen($data['mail_body']) > 50000) {
                    throw ValidationException::withMessages(['mail_body' => __('mail_center.invalid_rich_template')]);
                }
            }
        }

        $item->entry = $data;
        if ($kind === 'contacts') {
            $item->fingerprint = MailLibraryItem::emailFingerprint($data['mail_contact_email']);
            $item->suppressed = $data['excluded'] || $data['consent'] === 'withdrawn';
        }

        try {
            $item->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['mail_contact_email' => __('mail_center.duplicate_contact')]);
        }
    }

    private function richTemplatesEnabled(): bool
    {
        return config('nexvary.edition') === 'mail-center' && config('mail-center.rich_templates');
    }
}
