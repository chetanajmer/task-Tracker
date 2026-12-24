@use('App\Support\Platform')
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Daily work reports for interior design teams') | {{ config('app.name') }}</title>
<meta name="description" content="@yield('about', 'Your team ticks off its work on the phone, and you see everyone’s day in one place. Daily task reports for interior design and site teams.')">
<meta name="theme-color" content="#f1f4f3"><link rel="icon" href="/icon.svg" type="image/svg+xml"><link rel="manifest" href="/manifest.json"><link rel="apple-touch-icon" href="/icon-180.png">
<link rel="preload" href="/fonts/onest.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/app.css?v={{ filemtime(public_path('app.css')) }}"><link rel="stylesheet" href="/site.css?v={{ filemtime(public_path('site.css')) }}">
</head>
<body class="site">
<header class="bar"><a class="logo" href="/"><img src="/icon.svg" alt="" width="36" height="36">{{ config('app.name') }}</a><nav><a class="wide" href="{{ route('pricing') }}">Pricing</a><a class="wide" href="{{ route('contact') }}">Contact</a>@auth<a class="btn small" href="/">Open app</a>@else<a href="{{ route('login') }}">Log in</a><a class="btn small" href="{{ route('register') }}">Start</a>@endauth</nav></header>
@yield('body')
<footer class="end"><div><a class="logo" href="/"><img src="/icon.svg" alt="" width="30" height="30">{{ config('app.name') }}</a><p>By {{ Platform::get('legal_name') }}</p></div>
    <nav><a href="{{ route('pricing') }}">Products and pricing</a><a href="{{ route('contact') }}">Contact us</a><a href="{{ route('terms') }}">Terms and conditions</a><a href="{{ route('refund') }}">Refunds and cancellations</a><a href="{{ route('privacy') }}">Privacy policy</a></nav></footer>
</body></html>
