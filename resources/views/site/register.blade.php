@extends('site.layout')
@use('App\Support\Platform')
@section('title', 'Create your account')
@section('body')
<main class="login"><h1>Create your account</h1><p class="muted">{{ Platform::trialDays() ? 'Free for '.Platform::trialDays().' '.Str::plural('day', Platform::trialDays()).', then '.Platform::rupees(Platform::price()).' a month.' : Platform::rupees(Platform::price()).' a month for the whole team.' }}</p>
    <form method="post" action="{{ route('register') }}" class="stack">@csrf
        @if ($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
        <label>Company name<input name="company" value="{{ old('company') }}" maxlength="80" autocomplete="organization" required></label>
        <label>Your name<input name="name" value="{{ old('name') }}" maxlength="60" autocomplete="name" required></label>
        <label>Mobile number<input name="phone" value="{{ old('phone') }}" type="tel" inputmode="numeric" maxlength="15" autocomplete="username" required></label>
        <label>Choose a PIN or password <span class="opt">At least 6 digits or letters</span><input name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password" required></label>
        <button class="btn">Create account</button></form>
    <p class="muted small">By creating an account you agree to the <a href="{{ route('terms') }}">terms</a> and <a href="{{ route('privacy') }}">privacy policy</a>.</p><p>Already have a login? <a href="{{ route('login') }}">Log in</a></p></main>
@endsection
