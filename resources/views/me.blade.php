@extends('layout')
@section('title', 'My login')
@section('body')
<header class="top"><div class="whohead"><x-face :u="auth()->user()" /><div><h1>{{ auth()->user()->name }}</h1><p class="muted">{{ auth()->user()->phone }}</p></div></div></header>
<section class="card pad"><h2>Change PIN</h2><form method="post" action="{{ route('me.pin') }}" class="stack" data-live>@csrf
    <label>Current PIN<input type="password" name="current" autocomplete="current-password" required></label><label>New PIN<input type="password" name="password" minlength="6" autocomplete="new-password" required></label><label>New PIN again<input type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required></label><button class="btn ghost">Change PIN</button></form></section>
<form method="post" action="{{ route('logout') }}" class="center">@csrf<button class="btn plain red">Log out</button></form>
@endsection
