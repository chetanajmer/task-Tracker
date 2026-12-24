@extends('layout')
@use('App\Support\Platform')
@section('title', $company->name)
@section('body')
<header class="top"><div><a class="back" href="{{ route('seller') }}"><x-icon n="left" />Companies</a><h1>{{ $company->name }}</h1><p class="muted">Since {{ $company->created_at->format('j M Y') }}, {{ $staff }} {{ Str::plural('person', $staff) }}</p></div></header>
@include('partials.invite')
<section class="plan {{ $company->isOpen() ? '' : 'over' }}"><p>{{ $company->status() }}</p><b>{{ $company->isFree() ? 'Nothing to pay' : ($company->ends_at ? ($company->ends_at->isPast() ? 'Ended ' : 'Until ').$company->ends_at->format('j F Y') : 'Not paid yet') }}</b><p>{{ $company->isFree() ? '' : Platform::rupees($company->monthly()).' a month' }}</p></section>
<form method="post" action="{{ route('seller.update', $company) }}" data-live class="card pad stack">@csrf
    <h2>Company and price</h2><label>Name<input name="name" value="{{ $company->name }}" maxlength="80" required></label>
    <label>Price a month, in ₹ <span class="opt">Leave empty for the normal {{ Platform::rupees(Platform::price()) }}. 0 means free.</span><input name="price" type="number" min="0" inputmode="numeric" value="{{ $company->price }}"></label>
    <label class="switch"><input type="checkbox" name="active" value="1" @checked($company->active)><span>Account is on<small>Switching it off signs the whole company out. Their data stays.</small></span></label><button class="btn">Save</button></form>
@unless ($company->isFree())<form method="post" action="{{ route('seller.extend', $company) }}" data-live class="card pad export">@csrf<label>Add days without online payment<input name="days" type="number" min="1" max="1100" inputmode="numeric" value="30" required></label><button class="btn ghost">Add days</button></form>@endunless
<h2 class="sec">Admins</h2><div class="card rows">@foreach ($admins as $a)<div class="rowline"><x-face :u="$a" /><span class="who"><b>{{ $a->name }}</b><small>{{ $a->phone }}{{ $a->last_seen_at ? '' : ', not logged in yet' }}</small></span><form method="post" action="{{ route('seller.pin', [$company, $a]) }}" data-live data-ask="Make a new PIN for {{ $a->firstName() }}? The old one will stop working.">@csrf<button class="btn small ghost">New PIN</button></form></div>@endforeach</div>
<h2 class="sec">Payments</h2>@if ($payments->isEmpty())<p class="muted">No payments yet.</p>@else<div class="card rows">@foreach ($payments as $p)<a class="rowline" href="{{ route('receipt', $p->order_id) }}"><span class="who"><b>{{ Platform::rupees($p->amount) }}</b><small>{{ $p->paid_at->format('j M Y') }}, {{ $p->months }} {{ Str::plural('month', $p->months) }}</small></span><x-icon n="right" class="go" /></a>@endforeach</div>@endif
@endsection
