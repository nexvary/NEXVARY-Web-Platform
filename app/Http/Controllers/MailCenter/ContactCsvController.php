<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\Models\MailLibraryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ContactCsvController
{
    private const HEADERS = ['name', 'email', 'group', 'tags', 'notes', 'excluded', 'consent'];

    public function export(Request $request): StreamedResponse
    {
        $user = (int) $request->user()->getAuthIdentifier();

        return response()->streamDownload(function () use ($user): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, self::HEADERS, escape: '');
            foreach (MailLibraryItem::forOwner($user, 'contacts')->lazyById() as $item) {
                $entry = $item->entry;
                $fields = [
                    $entry['title'], $entry['mail_contact_email'], $entry['group'] ?? '', $entry['tags'] ?? '',
                    $entry['mail_contact_notes'] ?? '', $entry['excluded'] ? '1' : '0', $entry['consent'],
                ];
                fputcsv($stream, array_map(fn (string $value): string => $this->spreadsheetValue($value), $fields), escape: '');
            }
            fclose($stream);
        }, 'mail-contacts.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $file = $request->validate(['csv' => ['required', 'file', 'max:256']])['csv'];
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw $this->invalidCsv();
        }
        $rows = [];
        try {
            $headers = fgetcsv($stream, escape: '');
            if ($headers) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }
            if ($headers !== self::HEADERS) {
                throw $this->invalidCsv();
            }

            while (($row = fgetcsv($stream, escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count(self::HEADERS) || count($rows) >= 500 || ! mb_check_encoding($row, 'UTF-8')) {
                    throw $this->invalidCsv();
                }
                [$title, $email, $group, $tags, $notes, $excluded, $consent] = array_map($this->trimCell(...), $row);
                $entry = [
                    'title' => $title,
                    'mail_contact_email' => $email,
                    'group' => $group,
                    'tags' => $tags,
                    'mail_contact_notes' => $notes,
                    'excluded' => $excluded,
                    'consent' => $consent,
                ];
                $validator = Validator::make($entry, [
                    'title' => ['required', 'string', 'max:120'],
                    'mail_contact_email' => ['required', 'email:rfc', 'max:254'],
                    'group' => ['string', 'max:100'],
                    'tags' => ['string', 'max:250'],
                    'mail_contact_notes' => ['string', 'max:4000'],
                    'excluded' => ['required', 'boolean'],
                    'consent' => ['required', Rule::in(['unknown', 'confirmed', 'withdrawn'])],
                ]);
                if ($validator->fails()) {
                    throw $this->invalidCsv();
                }
                $entry['excluded'] = $excluded === '1';
                $rows[] = $entry;
            }
        } finally {
            fclose($stream);
        }

        $user = (int) $request->user()->getAuthIdentifier();
        $imported = DB::transaction(function () use ($user, $rows): int {
            $imported = 0;
            foreach ($rows as $entry) {
                $item = MailLibraryItem::query()->firstOrCreate([
                    'user_id' => $user,
                    'kind' => 'contacts',
                    'fingerprint' => MailLibraryItem::emailFingerprint($entry['mail_contact_email']),
                ], [
                    'entry' => $entry,
                    'suppressed' => $entry['excluded'] || $entry['consent'] === 'withdrawn',
                ]);
                $imported += (int) $item->wasRecentlyCreated;
            }

            return $imported;
        });

        return to_route('admin.mail-center.library.index', 'contacts', 303)
            ->with('mail.library.imported', $imported)
            ->with('mail.library.skipped', count($rows) - $imported);
    }

    private function spreadsheetValue(string $value): string
    {
        return preg_match('/^[\t\r\n ]*[+=@-]/', $value) ? "'".$value : $value;
    }

    private function trimCell(?string $value): string
    {
        $cell = trim($value ?? '');

        return str_starts_with($cell, "'") && $this->spreadsheetValue(substr($cell, 1)) === $cell
            ? substr($cell, 1)
            : $cell;
    }

    private function invalidCsv(): ValidationException
    {
        return ValidationException::withMessages(['csv' => __('mail_center.invalid_contacts_csv')]);
    }
}
