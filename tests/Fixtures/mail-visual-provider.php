<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function registerVisualMailProvider(): void
{
    $base = 'https://gmail.googleapis.com/gmail/v1/users/me/';
    $text = "Daily mailbox fixture attachment.\n";
    $cache = Cache::store('file');

    // Intercept every HTTP client request in this disposable fixture. Unknown
    // tokens, methods and endpoints fail without contacting a real provider.
    Http::fake(function (Request $request) use ($base, $text, $cache) {
        $authorization = $request->header('Authorization')[0] ?? '';
        if (! str_starts_with($request->url(), $base) || ! preg_match('/^Bearer (visual-daily-[a-f0-9]{32})$/D', $authorization, $match)) {
            return Http::response([], 401);
        }
        $key = $match[1];
        $endpoint = substr(explode('?', $request->url(), 2)[0], strlen($base));
        parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
        $olderLabels = $cache->get($key.':older', ['INBOX', 'UNREAD']);
        $dailyLabels = ['INBOX', 'UNREAD'];
        $files = [
            ['filename' => 'daily-note.txt', 'mimeType' => 'text/plain', 'body' => ['attachmentId' => 'daily-text', 'size' => strlen($text)]],
            ['filename' => 'too-large.txt', 'mimeType' => 'text/plain', 'body' => ['attachmentId' => 'oversized', 'size' => 3 * 1024 * 1024]],
        ];
        $headers = [
            ['name' => 'From', 'value' => 'sender@example.test'],
            ['name' => 'Received', 'value' => 'by synthetic-relay.example.test'],
            ['name' => 'Authentication-Results', 'value' => 'synthetic.example.test; dkim=pass'],
            ['name' => 'Reply-To', 'value' => 'reply@example.test'],
            ['name' => 'Cc', 'value' => 'copy@example.test'],
            ['name' => 'Message-ID', 'value' => '<daily-fixture@example.test>'],
        ];

        if ($request->method() === 'GET') {
            return match ($endpoint) {
                'profile' => Http::response(['historyId' => '100']),
                'history' => Http::response(['historyId' => '100']),
                'labels' => Http::response(['labels' => [['id' => 'INBOX', 'name' => 'Inbox']]]),
                'messages' => Http::response(match (true) {
                    isset($query['q']) => ['messages' => ! in_array('INBOX', $olderLabels, true) ? [['id' => 'older']] : []],
                    ($query['pageToken'] ?? '') === 'fixture-page-2' => ['messages' => in_array('INBOX', $olderLabels, true) ? [['id' => 'older']] : []],
                    default => ['messages' => [['id' => 'daily']], 'nextPageToken' => 'fixture-page-2'],
                }),
                'messages/daily', 'messages/older' => Http::response([
                    'labelIds' => $endpoint === 'messages/daily' ? $dailyLabels : $olderLabels,
                    'internalDate' => '1780000000000',
                    'threadId' => 'daily-thread',
                    'payload' => [
                        'mimeType' => 'multipart/mixed',
                        'headers' => [...$headers, ['name' => 'Subject', 'value' => $endpoint === 'messages/daily' ? 'Daily workflow message' : 'Older folder message']],
                        'parts' => [
                            ['mimeType' => 'text/plain', 'body' => ['data' => base64_encode('Received through the owner Inbox.')]],
                            ...$files,
                        ],
                    ],
                ]),
                'messages/daily/attachments/daily-text' => Http::response(['data' => base64_encode($text)]),
                default => Http::response([], 404),
            };
        }
        if ($request->method() === 'POST' && $endpoint === 'messages/older/modify') {
            $labels = array_values(array_diff([...$olderLabels, ...$request['addLabelIds']], $request['removeLabelIds']));
            $cache->put($key.':older', $labels, now()->addHour());

            return Http::response(['id' => 'older', 'labelIds' => $labels]);
        }
        if ($request->method() === 'POST' && $endpoint === 'messages/send') {
            $mime = base64_decode(strtr($request['raw'] ?? '', '-_', '+/'), true);
            if (is_string($mime) && str_contains($mime, 'To: recipient@example.test') && str_contains($mime, 'Edited by the owner.')
                && str_contains(str_replace('"', '', $mime), 'filename=daily-note.txt') && str_contains($mime, base64_encode($text))) {
                return Http::response(['id' => 'fixture-delivered']);
            }

            return Http::response([], 400);
        }

        return Http::response([], 404);
    });
}

// The browser calls the normal scheduled worker with the same provider fake.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (getenv('NEXVARY_VISUAL_TESTS') !== '1' || getenv('NEXVARY_VISUAL_MAIL_PROVIDER') !== '1') {
        exit(1);
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
        exit(1);
    }
    registerVisualMailProvider();
    exit(Artisan::call('mail-center:dispatch'));
}
