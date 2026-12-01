@php($arabic = app()->getLocale() === 'ar')
@php($brandColor = $message['reader_brand']['color'] ?? '')
@php($brandColor = is_string($brandColor) && preg_match('/^#[0-9a-f]{6}$/iD', $brandColor) ? $brandColor : '#245a81')
<!doctype html>
<html lang="{{ $arabic ? 'ar' : 'en' }}" dir="{{ $arabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $arabic ? 'رسالة سرية' : 'Confidential message' }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body { font-family: system-ui, sans-serif; margin: 2rem 1.25rem; }
        main { max-width: 42rem; margin-inline: auto; }
        .reader-brand { border-inline-start: .3rem solid {{ $brandColor }}; padding-inline-start: .8rem; }
        .message { white-space: pre-wrap; overflow-wrap: anywhere; }
        .formatted { overflow-wrap: anywhere; }
        .formatted pre, .formatted table { display: block; overflow-x: auto; }
        [data-mail-alignment="left"] { text-align: left; }
        [data-mail-alignment="center"] { text-align: center; }
        [data-mail-alignment="right"] { text-align: right; }
        [data-mail-alignment="justify"] { text-align: justify; }
        label { display: block; margin-block: 1rem; }
        input[type=password] { display: block; font: inherit; max-width: 100%; }
        button { font: inherit; padding: .65rem 1rem; }
        :focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
    </style>
</head>
<body>
<main>
    <h1>{{ $arabic ? 'رسالة سرية' : 'Confidential message' }}</h1>
    @if ($message !== null)
        @if (!empty($message['reader_brand']['label']))
            <p class="reader-brand" dir="auto">{{ $message['reader_brand']['label'] }}</p>
        @endif
        <h2 dir="auto">{{ $message['subject'] }}</h2>
        @if (isset($message['html']))
            <div class="formatted" dir="auto">{!! $message['html'] !!}</div>
        @else
            <div class="message" dir="auto">{{ $message['body'] }}</div>
        @endif
        @if ($attachmentNames !== [])
            <h3>{{ $arabic ? 'المرفقات' : 'Attachments' }}</h3>
            <ul>
                @foreach ($attachmentNames as $index => $name)
                    <li>
                        <form method="post" action="{{ route('mail-center.confidential.attachment', absolute: false) }}">
                            @csrf
                            <input type="hidden" name="reader_grant" value="{{ $attachmentGrant }}">
                            <input type="hidden" name="attachment_index" value="{{ $index }}">
                            <button type="submit">{{ $arabic ? 'تنزيل' : 'Download' }} <bdi>{{ $name }}</bdi></button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($unavailable)
        <p>{{ $arabic ? 'هذه الرسالة غير متاحة. إذا كان الرابط محميًا، افتح الرابط الأصلي مجددًا وراجع كلمة المرور.' : 'This message is unavailable. If the link is protected, reopen the original link and check the password.' }}</p>
    @else
        <form method="post" action="{{ route('mail-center.confidential.open', absolute: false) }}">
            @csrf
            <input type="hidden" name="access_token">
            <label>
                {{ $arabic ? 'كلمة المرور (إذا زوّدك المرسل بها)' : 'Password (if the sender provided one)' }}
                <input type="password" name="confidential_password" autocomplete="off" maxlength="72">
            </label>
            <label>
                {{ $arabic ? 'عنوان البريد (للروابط المرسلة بالإشعار)' : 'Email address (for emailed links)' }}
                <input type="email" name="confidential_recipient" autocomplete="email" maxlength="254">
            </label>
            <label>
                {{ $arabic ? 'رمز الاستخدام الواحد (إذا زوّدك المرسل به)' : 'One-time code (if the sender provided one)' }}
                <input type="text" name="confidential_code" inputmode="numeric" autocomplete="one-time-code" maxlength="8">
            </label>
            @if ($identityEnabled && $identityVerified)
                <p>{{ $arabic ? 'تم التحقق من حساب Google لهذه الرسالة. يمكنك فتحها الآن.' : 'Google account verified for this message. You can now open it.' }}</p>
            @elseif ($identityEnabled)
                <button type="submit" formaction="{{ route('mail-center.confidential.identity.start', absolute: false) }}">
                    {{ $arabic ? 'تحقّق بحساب Google إذا طلب المرسل ذلك' : 'Verify with Google if the sender requires it' }}
                </button>
            @endif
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
