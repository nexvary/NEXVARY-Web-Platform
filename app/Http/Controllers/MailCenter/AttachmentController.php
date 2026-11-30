<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\Models\MailAttachment;
use App\Models\MailDraft;
use finfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

final class AttachmentController
{
    public function store(Request $request, int $draft): RedirectResponse
    {
        $file = $request->validate([
            'file' => ['required', 'file', 'max:'.MailAttachment::MAX_KIB],
        ])['file'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $extension = MailAttachment::FILE_TYPES[$mime] ?? null;
        if ($extension === null) {
            throw ValidationException::withMessages(['file' => __('mail_center.attachment_type')]);
        }
        $basename = preg_replace('/[^\pL\pN _.()-]/u', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?? '';
        $name = (mb_substr(trim($basename, ' .'), 0, 100) ?: 'attachment').'.'.$extension;
        $contents = $file->getContent();
        $size = strlen($contents);
        if ($size < 1 || $size > MailAttachment::MAX_KIB * 1024) {
            throw ValidationException::withMessages(['file' => __('mail_center.attachment_limit')]);
        }

        DB::transaction(function () use ($request, $draft, $mime, $name, $contents, $size): void {
            $parent = MailDraft::query()->where('user_id', $request->user()->getAuthIdentifier())
                ->lockForUpdate()->findOrFail($draft);
            if ($parent->attachments()->count() >= MailAttachment::MAX_COUNT
                || $parent->attachments()->sum('size') + $size > MailAttachment::MAX_KIB * 1024) {
                throw ValidationException::withMessages(['file' => __('mail_center.attachment_limit')]);
            }
            $parent->attachments()->create([
                'name' => $name,
                'media_type' => $mime,
                'size' => $size,
                'contents' => base64_encode($contents),
            ]);
        });

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    public function show(Request $request, int $draft, int $attachment): Response
    {
        $file = $this->attachment($request, $draft, $attachment);

        $fallback = preg_match('/^[ -~]+$/D', $file->name) ? $file->name : 'attachment.'.MailAttachment::FILE_TYPES[$file->media_type];

        return response(base64_decode($file->contents, true), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file->name, $fallback),
        ]);
    }

    public function destroy(Request $request, int $draft, int $attachment): RedirectResponse
    {
        DB::transaction(function () use ($request, $draft, $attachment): void {
            $parent = MailDraft::query()->where('user_id', $request->user()->getAuthIdentifier())
                ->lockForUpdate()->findOrFail($draft);
            $parent->attachments()->findOrFail($attachment)->delete();
        });

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    private function attachment(Request $request, int $draft, int $attachment): MailAttachment
    {
        return MailDraft::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->findOrFail($draft)->attachments()->findOrFail($attachment);
    }
}
