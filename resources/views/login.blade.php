@extends('layout')
@section('title', 'Log in')
@section('own-errors', '1')
@section('body')
<div class="login">
    <a href="/"><img src="/icon.svg" alt="Home" width="64" height="64"></a>
    <h1>{{ config('app.name') }}</h1>
    <p class="muted">Log in to see today’s work.</p>
    <form method="post" action="{{ route('login') }}" class="stack">@csrf
        @if ($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
        <label>Mobile number<input name="phone" type="tel" inputmode="numeric" autocomplete="username" value="{{ old('phone') }}" required autofocus></label>
        <label>PIN or password<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="btn">Log in</button>
    </form>
    <p class="muted small">Forgot your PIN? Ask your manager for a new one.</p>
    <p>New here? <a href="{{ route('register') }}">Start with your company</a></p>
</div>
@endsection
