<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale==='ar'?'rtl':'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $status }} · {{ $messageText }}</title>
<link rel="stylesheet" href="/assets/personal/me.css"></head>
<body><main><article><h1>{{ $status }}</h1><p role="alert">{{ $messageText }}</p><a href="/?lang={{ $locale }}">{{ $locale==='ar'?'العودة إلى الرئيسية':'Return home' }}</a></article></main></body></html>
