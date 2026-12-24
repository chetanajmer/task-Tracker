@extends('layout')
@use('App\Support\Platform')
@section('title', 'Billing')
@section('body')
<header class="top"><div><a class="back" href="{{ $company->isOpen() ? route('people') : route('home') }}"><x-icon n="left" />{{ $company->isOpen() ? 'People' : 'Back' }}</a><h1>Billing</h1></div></header>
@if ($company->isFree())
    <section class="card pad"><h2>Your account is free</h2><p class="muted">There is nothing to pay.</p></section>
@else
<section class="plan {{ $company->isOpen() ? '' : 'over' }}">
    @if ($company->isOpen())<p>{{ $company->status() === 'Trial' ? 'Free trial until' : 'Your plan runs until' }}</p><b>{{ $company->ends_at->format('j F Y') }}</b>
    @else<p>{{ $company->ends_at ? 'Your plan ended on '.$company->ends_at->format('j F Y').'.' : 'Choose how long you want to pay for.' }}</p><b>Pay to open the app</b><p>Your team’s reports are safe and will be back as soon as you pay.</p>@endif
</section>
<form method="post" action="{{ route('billing.checkout') }}" class="card pad stack">@csrf
    <h2>{{ $company->isOpen() ? 'Add more time' : 'Choose a period' }}</h2>
    <fieldset class="periods"><legend class="sr">Period</legend>
        @foreach ($months as $m)<label><input type="radio" name="months" value="{{ $m }}" @checked($loop->first)><span><b>{{ $m }} {{ Str::plural('month', $m) }}</b><i>{{ Platform::rupees($company->monthly() * $m) }}</i></span></label>@endforeach
    </fieldset>
    <button class="btn" @disabled(! $ready)>Pay with Cashfree</button>
    @if (! $ready)<p class="error">Online payment is not available yet. Please contact us.</p>@endif
    <p class="muted small">UPI, card, netbanking or wallet. This is a one-time payment; nothing is charged again by itself. New time is added after the time you already have. <a href="{{ route('refund') }}">Refund policy</a></p>
</form>
@endif
@if ($payments->isNotEmpty())<h2 class="sec">Payments</h2><div class="card rows">@foreach ($payments as $p)<a class="rowline" href="{{ route('receipt', $p->order_id) }}"><span class="who"><b>{{ Platform::rupees($p->amount) }}</b><small>{{ $p->paid_at->format('j M Y') }}, {{ $p->months }} {{ Str::plural('month', $p->months) }}</small></span><small>Receipt</small><x-icon n="right" class="go" /></a>@endforeach</div>@endif
@endsection
