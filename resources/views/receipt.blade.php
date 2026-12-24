@extends('layout')
@use('App\Support\Platform')
@section('title', 'Receipt '.$p->order_id)
@section('body')
<article class="card pad receipt">
    <header><div><h1>Receipt</h1><p class="muted">{{ $p->order_id }}</p></div><img src="/icon.svg" alt="" width="44" height="44"></header>
    <dl><dt>Paid by</dt><dd>{{ $p->company->name }}</dd><dt>For</dt><dd>{{ config('app.name') }}, {{ $p->months }} {{ Str::plural('month', $p->months) }}</dd><dt>Period</dt><dd>{{ $p->starts_at->format('j M Y') }} to {{ $p->ends_at->format('j M Y') }}</dd><dt>Paid on</dt><dd>{{ $p->paid_at->format('j M Y, g:i a') }}</dd>@if ($p->gateway_id)<dt>Payment ID</dt><dd>{{ $p->gateway_id }}</dd>@endif<dt>Amount</dt><dd><b>{{ Platform::rupees($p->amount) }}</b> including taxes</dd></dl>
    <p class="muted small">{{ Platform::get('legal_name') }}@if (Platform::get('address')), {{ Platform::get('address') }}@endif @if (Platform::get('gstin'))<br>GSTIN {{ Platform::get('gstin') }}@endif @if (Platform::get('email'))<br>{{ Platform::get('email') }}@endif</p>
</article>
<p class="center noprint"><button class="btn ghost" type="button" onclick="print()">Print or save as PDF</button></p>
@endsection
