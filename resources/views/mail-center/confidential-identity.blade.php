@php($arabic = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ $arabic ? 'ar' : 'en' }}" dir="{{ $arabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $arabic ? 'التحقق من المستلم' : 'Recipient verification' }}</title>
</head>
<body>
<main>
    <h1>{{ $arabic ? 'التحقق من المستلم' : 'Recipient verification' }}</h1>
    <p>{{ $arabic ? 'اختر حساب Google المطابق للعنوان الذي استلم الرابط.' : 'Choose the Google account matching the address that received the link.' }}</p>
    <a href="{{ $authorizationUrl }}" rel="noreferrer">{{ $arabic ? 'المتابعة إلى Google' : 'Continue to Google' }}</a>
</main>
</body>
</html>
