<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Composition\ProfessionalTemplates;
use App\MailCenter\StandaloneModules;
use App\Models\MailDraft;
use App\Models\MailLibraryItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

final class LibraryController
{
    private const FAVORITE_KIND = 'templatestar';

    private const EXPORT_FORMAT = 'nexvary-mail-template-v1';

    public function index(Request $request, string $kind, ProfessionalTemplates $templates): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();

        $standaloneTemplates = $kind === 'templates' && config('nexvary.edition') === 'mail-center';
        $richTemplates = $standaloneTemplates && $this->richTemplatesEnabled();
        $copy = $standaloneTemplates ? $this->copySource($request, $owner) : null;

        return Inertia::render('admin/mail-center/library', [
            'kind' => $kind,
            'items' => MailLibraryItem::forOwner($owner, $kind)->latest('id')->simplePaginate(30)
                ->through(fn (MailLibraryItem $item): array => [
                    'id' => $item->id,
                    'revision' => $richTemplates ? $this->revision($item->getRawOriginal('entry')) : null,
                    'entry' => $item->entry,
                    'url' => route('admin.mail-center.library.update', [$kind, $item], false),
                    'copyUrl' => $standaloneTemplates ? route('admin.mail-center.library.index', ['kind' => $kind, 'copy' => $item->id], false) : null,
                    'exportUrl' => $richTemplates ? route('admin.mail-center.library.templates.export', $item, false) : null,
                    'composeUrl' => $kind === 'templates' ? route('admin.mail-center.index', ['template' => $item->id], false) : null,
                ]),
            'samples' => $kind === 'templates' ? [
                'en' => __('mail_templates', locale: 'en'),
                'ar' => __('mail_templates', locale: 'ar'),
            ] : null,
            'richTemplates' => $richTemplates,
            'copy' => $copy,
            'catalog' => $richTemplates ? $templates->entries() : null,
            'favorites' => $richTemplates
                ? MailLibraryItem::forOwner($owner, self::FAVORITE_KIND)->pluck('fingerprint')->all()
                : [],
            'importUrl' => $richTemplates ? route('admin.mail-center.library.templates.import', absolute: false) : null,
            'preview' => $richTemplates ? [
                'url' => route('admin.mail-center.library.templates.preview', absolute: false),
                'csrf' => $request->session()->token(),
            ] : null,
            'templateImported' => $request->session()->get('mail.template.imported', false),
            'favoriteUrl' => $richTemplates
                ? route('admin.mail-center.library.templates.favorite', absolute: false)
                : null,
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

    public function favorite(Request $request, ProfessionalTemplates $templates): RedirectResponse
    {
        abort_unless($this->richTemplatesEnabled(), 404);
        $data = $request->validate([
            'template' => ['required', 'string', Rule::in(array_keys($templates->entries()))],
            'favorite' => ['required', 'boolean'],
        ]);
        $owner = (int) $request->user()->getAuthIdentifier();
        $favorites = MailLibraryItem::forOwner($owner, self::FAVORITE_KIND);

        if ($data['favorite']) {
            $favorites->firstOrCreate(
                ['user_id' => $owner, 'kind' => self::FAVORITE_KIND, 'fingerprint' => $data['template']],
                ['entry' => []],
            );
        } else {
            $favorites->where('fingerprint', $data['template'])->delete();
        }

        return to_route('admin.mail-center.library.index', 'templates', 303);
    }

    public function preview(Request $request, FormattedBody $formatter): JsonResponse
    {
        abort_unless($this->richTemplatesEnabled(), 404);
        $data = $request->validate([
            'mail_body_format' => ['required', Rule::in(MailDraft::DRAFT_FORMATS)],
            'mail_body' => ['present', 'nullable', 'string', 'max:50000'],
        ]);
        $source = $data['mail_body'] ?? '';
        $html = match ($data['mail_body_format']) {
            MailDraft::FORMATTED => $formatter->render($source),
            MailDraft::RICH_TEXT => $formatter->sanitize($source),
            default => null,
        };

        return response()->json([
            'body' => $html === null ? $source : ($formatter->text($html) ?? ''),
            'html' => $html === null ? null : $formatter->sanitize($html, activeLinks: false),
        ]);
    }

    public function export(Request $request, int $item): JsonResponse
    {
        abort_unless($this->richTemplatesEnabled(), 404);
        $owner = (int) $request->user()->getAuthIdentifier();
        $entry = MailLibraryItem::forOwner($owner, 'templates')->findOrFail($item)->entry;

        return response()->json(['format' => self::EXPORT_FORMAT, 'template' => $entry], headers: [
            'Content-Disposition' => 'attachment; filename="nexvary-template.json"',
        ], options: JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($this->richTemplatesEnabled(), 404);
        $file = $request->validate(['template_file' => ['required', 'file', 'max:256']])['template_file'];

        try {
            $data = json_decode($file->getContent(), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }
        if (! is_array($data) || ($data['format'] ?? null) !== self::EXPORT_FORMAT || ! is_array($data['template'] ?? null)) {
            throw ValidationException::withMessages(['template_file' => __('mail_center.invalid_template_file')]);
        }

        $item = new MailLibraryItem(['user_id' => $request->user()->getAuthIdentifier(), 'kind' => 'templates']);
        try {
            $this->save($data['template'], 'templates', $item);
        } catch (ValidationException) {
            throw ValidationException::withMessages(['template_file' => __('mail_center.invalid_template_file')]);
        }

        return to_route('admin.mail-center.library.index', 'templates', 303)->with('mail.template.imported', true);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $item = new MailLibraryItem;
        $item->user_id = $request->user()->getAuthIdentifier();
        $item->kind = $kind;
        $this->save($request->all(), $kind, $item);

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    public function update(Request $request, string $kind, int $item): RedirectResponse|JsonResponse
    {
        $record = MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), $kind)->findOrFail($item);
        if ($request->has('revision')) {
            abort_unless($kind === 'templates' && $this->richTemplatesEnabled(), 404);
            $expected = $request->validate(['revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']])['revision'];
            $previous = $record->getRawOriginal('entry');
            abort_unless(hash_equals($this->revision($previous), $expected), 409);
            $this->fill($request->all(), $kind, $record);
            $encrypted = $record->getAttributes()['entry'];
            $changed = $record->newQuery()->whereKey($record->id)->where('entry', $previous)
                ->update(['entry' => $encrypted]);
            abort_unless($changed === 1, 409);

            return response()->json(['revision' => $this->revision($encrypted)]);
        }

        $this->save($request->all(), $kind, $record);

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    private function revision(string $encrypted): string
    {
        return hash_hmac('sha256', $encrypted, (string) config('app.key'));
    }

    public function destroy(Request $request, string $kind, int $item): RedirectResponse
    {
        MailLibraryItem::forOwner((int) $request->user()->getAuthIdentifier(), $kind)->findOrFail($item)->delete();

        return to_route('admin.mail-center.library.index', $kind, 303);
    }

    private function save(array $input, string $kind, MailLibraryItem $item): void
    {
        $this->fill($input, $kind, $item);

        try {
            $item->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['mail_contact_email' => __('mail_center.duplicate_contact')]);
        }
    }

    private function fill(array $input, string $kind, MailLibraryItem $item): void
    {
        $shared = ['title' => ['required', 'string', 'max:120']];
        $data = $kind === 'contacts'
            ? Validator::make($input, $shared + [
                'mail_contact_email' => ['required', 'string', 'email:rfc', 'max:254'],
                'group' => ['nullable', 'string', 'max:100'],
                'tags' => ['nullable', 'string', 'max:250'],
                'mail_contact_notes' => ['nullable', 'string', 'max:4000'],
                'excluded' => ['required', 'boolean'],
                'consent' => ['required', Rule::in(['unknown', 'confirmed', 'withdrawn'])],
            ])->validate()
            : Validator::make($input, $shared + [
                'mail_subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
                'mail_body' => ['required', 'string', 'max:50000'],
                'mail_body_format' => ['sometimes', 'required', Rule::in($this->richTemplatesEnabled() || ($item->entry['mail_body_format'] ?? null) === MailDraft::RICH_TEXT
                    ? MailDraft::DRAFT_FORMATS : MailDraft::FORMATS)],
                'locale' => ['required', Rule::in(['ar', 'en'])],
                'category' => ['required', Rule::in(MailLibraryItem::TEMPLATE_CATEGORIES)],
            ])->validate();

        if ($kind === 'contacts') {
            $data['excluded'] = (bool) $data['excluded'];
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

    }

    private function copySource(Request $request, int $owner): ?array
    {
        $copy = $request->query('copy');
        $draft = $request->query('draft');
        if ($copy === null && $draft === null) {
            return null;
        }
        $id = $copy ?? $draft;
        abort_unless(($copy === null || $draft === null) && is_string($id) && ctype_digit($id) && strlen($id) <= 18, 404);

        if ($copy !== null) {
            $entry = MailLibraryItem::forOwner($owner, 'templates')->findOrFail($id)->entry;
        } else {
            $source = MailDraft::query()->where('user_id', $owner)->findOrFail($id);
            $entry = [
                'title' => mb_substr($source->subject ?? '', 0, 120),
                'mail_subject' => $source->subject ?? '',
                'mail_body' => $source->body ?? '',
                'mail_body_format' => $source->body_format,
                'locale' => app()->getLocale(),
                'category' => 'business',
            ];
        }

        if (($entry['mail_body_format'] ?? null) === MailDraft::RICH_TEXT && ! $this->richTemplatesEnabled()) {
            $entry['mail_body'] = app(FormattedBody::class)->text($entry['mail_body']) ?? '';
            $entry['mail_body_format'] = MailDraft::PLAIN_TEXT;
        }

        return ['key' => ($copy !== null ? 'template-' : 'draft-').$id, 'entry' => $entry];
    }

    private function richTemplatesEnabled(): bool
    {
        return StandaloneModules::enabled('rich_templates');
    }
}
