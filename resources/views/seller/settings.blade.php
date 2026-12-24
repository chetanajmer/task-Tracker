@extends('layout')
@use('App\Support\Platform')
@section('title', 'Settings')
@section('body')
<header class="top"><h1>Settings</h1></header>
<div class="blocks">
<form class="card pad stack" method="post" action="{{ route('seller.price') }}" data-live>@csrf<h2>Price</h2>
    <div class="two"><label>Monthly charge, in ₹<input name="price" type="number" min="1" inputmode="numeric" value="{{ Platform::price() }}" required></label><label>Free trial, days<input name="trial_days" type="number" min="0" max="90" inputmode="numeric" value="{{ Platform::trialDays() }}" required></label></div>
    <p class="muted small">Shown on the website and used for every new payment. A company with its own price keeps that price.</p><button class="btn">Save price</button></form>
<form class="card pad stack" method="post" action="{{ route('seller.business') }}" data-live>@csrf<h2>Business details</h2><p class="muted small">Shown on the contact page, the policies and receipts. Cashfree checks these.</p>
    <label>Business name<input name="legal_name" value="{{ Platform::get('legal_name') }}" maxlength="120" required></label><label>Support email<input name="email" type="email" value="{{ Platform::get('email') }}" maxlength="160" required></label>
    <label>Address<textarea name="address" rows="2" maxlength="300" required>{{ Platform::get('address') }}</textarea></label><label>GSTIN <span class="opt">Optional</span><input name="gstin" value="{{ Platform::get('gstin') }}" maxlength="15"></label><button class="btn">Save details</button></form>
<form class="card pad stack" method="post" action="{{ route('seller.gateway') }}" data-live autocomplete="off">@csrf<h2>Cashfree {!! $ready ? '<b class="st done">Connected</b>' : '<b class="st stuck">Not connected</b>' !!}</h2>
    <label>Mode<select name="env"><option value="production" @selected($keys['env'] === 'production')>Live payments</option><option value="sandbox" @selected($keys['env'] !== 'production')>Test mode</option></select></label>
    <label>App ID<input name="app_id" value="{{ $keys['app_id'] }}" maxlength="120" required autocomplete="off"></label><label>Secret key <span class="opt">{{ $ready ? 'Saved. Fill in only to change it.' : '' }}</span><input name="secret" type="password" maxlength="200" autocomplete="new-password"></label>
    <p class="muted small">Webhook address: {{ route('webhooks.cashfree') }}</p><button class="btn">Check and save</button></form>
</div>
@endsection
