@php($arabic = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ $arabic ? 'ar' : 'en' }}" dir="{{ $arabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $arabic ? 'رسالة سرية' : 'Confidential message' }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body { font-family: system-ui, sans-serif; margin: 2rem 1.25rem; }
        main { max-width: 42rem; margin-inline: auto; }
        .message { white-space: pre-wrap; overflow-wrap: anywhere; }
        button { font: inherit; padding: .65rem 1rem; }
        :focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
    </style>
</head>
<body>
<main>
    <h1>{{ $arabic ? 'رسالة سرية' : 'Confidential message' }}</h1>
    @if ($message !== null)
        <h2 dir="auto">{{ $message['subject'] }}</h2>
        <div class="message" dir="auto">{{ $message['body'] }}</div>
    @elseif ($unavailable)
        <p>{{ $arabic ? 'هذه الرسالة غير متاحة.' : 'This message is unavailable.' }}</p>
    @else
        <form method="post" action="{{ route('mail-center.confidential.open', absolute: false) }}">
            @csrf
            <input type="hidden" name="access_token">
            <button type="submit">{{ $arabic ? 'فتح الرسالة' : 'Open message' }}</button>
        </form>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            const token = window.location.hash.slice(1);
            if (/^[a-f0-9]{64}$/.test(token)) document.querySelector('[name="access_token"]').value = token;
            history.replaceState(null, '', window.location.pathname + window.location.search);
        </script>
    @endif
</main>
</body>
</html>
