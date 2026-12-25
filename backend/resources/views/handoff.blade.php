<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>عقار | دخول الدعم</title>
<link rel="stylesheet" href="/platform/panel.css">
</head>
<body>
@php($origin = $target ?? (app()->environment('local') && $domain === 'localhost' ? 'http://localhost:8000' : 'https://'.$domain))
<main class="signin">
<section class="welcome">@include('platform.brand')<h1>دعم المكاتب</h1>@include('platform.skyline')</section>
<form class="stack" method="post" action="{{ $origin }}/support-login">
<input type="hidden" name="ticket" value="{{ $token }}">
<span class="tile mint">@svg('heroicon-o-shield-check')</span>
<h2>تأكيد دخول الدعم</h2>
<bdi>{{ $domain }}</bdi>
<p>ستدخل بصلاحيات مدير المكتب. يُسجّل هذا الدخول في سجل النشاط. الرابط صالح لمرة واحدة خلال دقيقة.</p>
<button>متابعة إلى لوحة المكتب @svg('heroicon-o-arrow-left')</button>
<a href="/super">العودة إلى المنصة</a>
</form>
</main>
</body></html>
