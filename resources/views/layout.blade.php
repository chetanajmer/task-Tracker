<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Today') | {{ config('app.name') }}</title>
<meta name="theme-color" content="#f1f4f3"><meta name="robots" content="noindex">
<link rel="manifest" href="/manifest.json"><link rel="icon" href="/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/icon-180.png">
<link rel="preload" href="/fonts/onest.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/app.css?v={{ filemtime(public_path('app.css')) }}"><script src="/app.js?v={{ filemtime(public_path('app.js')) }}" defer></script>
</head>
<body>
@auth
@php($me = auth()->user())
@php($nav = $me->is_super ? [['seller', 'Companies', 'team'], ['seller.payments', 'Payments', 'rupee'], ['seller.settings', 'Settings', 'gear'], ['me', 'Me', 'me']] : ($me->is_admin
    ? array_filter([['team', 'Reports', 'team'], ['week', 'Week', 'week'], $me->reports ? ['my-day', 'My day', 'day'] : null, ['sites', 'Sites', 'site'], ['people', 'People', 'me']])
    : [['my-day', 'Today', 'day'], ['my-reports', 'My reports', 'week'], ['me', 'Me', 'me']]))
<nav class="nav" aria-label="Main">
    <a class="brand" href="/"><img src="/icon.svg" alt="" width="34" height="34"><span>{{ $me->company?->name ?? config('app.name') }}</span></a>
    @foreach ($nav as [$r, $label, $icon])
        <a href="{{ route($r) }}" @if (request()->routeIs($r) || ($r === 'sites' && request()->routeIs('site')) || ($r === 'seller' && request()->routeIs('seller.company')) || ($r === 'people' && request()->routeIs('person', 'settings', 'me', 'billing'))) aria-current="page" @endif><x-icon :n="$icon" />{{ $label }}</a>
    @endforeach
</nav>
@endauth
<main id="live" @yield('live')>
    @if (session('ok'))<p class="toast" role="status"><x-icon n="check" />{{ session('ok') }}</p>@endif
    @if ($errors->any() && ! View::hasSection('own-errors'))<p class="toast bad" role="alert"><x-icon n="alert" />{{ $errors->first() }}</p>@endif
    @yield('body')
</main>
</body>
</html>
