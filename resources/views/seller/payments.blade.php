@extends('layout')
@use('App\Support\Platform')
@section('title', 'Payments')
@section('body')
<header class="top"><h1>Payments</h1></header>
@if ($payments->isEmpty())<div class="empty"><p><b>No payments yet.</b></p><p class="muted">Every successful Cashfree payment is listed here.</p></div>@else
<div class="card rows">@foreach ($payments as $p)<a class="rowline" href="{{ route('receipt', $p->order_id) }}"><span class="who"><b>{{ $p->company->name }}</b><small>{{ $p->paid_at->format('j M Y, g:i a') }}, {{ $p->months }} {{ Str::plural('month', $p->months) }}</small></span><b>{{ Platform::rupees($p->amount) }}</b><x-icon n="right" class="go" /></a>@endforeach</div>
<div class="pages">@if ($payments->previousPageUrl())<a class="btn ghost" href="{{ $payments->previousPageUrl() }}">Newer</a>@endif @if ($payments->hasMorePages())<a class="btn ghost" href="{{ $payments->nextPageUrl() }}">Older</a>@endif</div>@endif
@endsection
