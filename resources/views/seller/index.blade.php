@extends('layout')
@use('App\Support\Platform')
@section('title', 'Companies')
@section('body')
<header class="top"><h1>Companies</h1><button class="btn small" data-open="new-company"><x-icon n="plus" />Add company</button></header>
@if (! $details)<a class="strip warn soon" href="{{ route('seller.settings') }}"><span><b>Add your business details.</b> The website’s contact and policy pages need them.</span><x-icon n="right" /></a>
@elseif (! $ready)<a class="strip warn soon" href="{{ route('seller.settings') }}"><span><b>Connect Cashfree.</b> Companies can’t pay online until you do.</span><x-icon n="right" /></a>@endif
<section class="board money"><p class="big"><b>{{ Platform::rupees($month) }}</b> this month</p><p>{{ Platform::rupees($total) }} in total, from {{ $count }} {{ Str::plural('company', $count) }}. {{ $running }} on a running plan or trial.</p></section>
<form class="search" method="get"><input name="q" value="{{ $q }}" type="search" placeholder="Search company, person or mobile" aria-label="Search"></form>
@if ($companies->isEmpty())<div class="empty"><p><b>{{ $q !== '' ? 'Nothing matches “'.$q.'”.' : 'No companies yet.' }}</b></p>@if ($q === '')<p class="muted">Add one here, or let them sign up on the website.</p>@endif</div>@else
<div class="card rows">@foreach ($companies as $c)@php($s = $c->status())<a class="rowline" href="{{ route('seller.company', $c) }}"><span class="who"><b>{{ $c->name }}</b><small>{{ $c->users_count }} {{ Str::plural('person', $c->users_count) }}{{ $c->seen ? ', active '.\Illuminate\Support\Carbon::parse($c->seen)->diffForHumans() : '' }}</small></span>
    <span class="facts2"><b class="st {{ ['Paid' => 'done', 'Free' => 'done', 'Trial' => 'doing', 'Ended' => 'stuck'][$s] ?? '' }}">{{ $s }}</b>@if ($c->ends_at && ! $c->isFree())<small>until {{ $c->ends_at->format('j M Y') }}</small>@endif</span><x-icon n="right" class="go" /></a>@endforeach</div>
<div class="pages">@if ($companies->previousPageUrl())<a class="btn ghost" href="{{ $companies->previousPageUrl() }}">Newer</a>@endif @if ($companies->hasMorePages())<a class="btn ghost" href="{{ $companies->nextPageUrl() }}">Older</a>@endif</div>@endif
<dialog class="sheet" id="new-company" aria-label="Add a company"><form method="post" action="{{ route('seller.store') }}" data-live class="stack">@csrf
    <div class="grab"><h2>Add a company</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    <label>Company name<input name="name" maxlength="80" required autocomplete="off"></label><label>Admin’s name<input name="person" maxlength="60" required autocomplete="off"></label><label>Admin’s mobile number<input name="phone" type="tel" inputmode="numeric" maxlength="15" required autocomplete="off"></label>
    <label>Price a month, in ₹ <span class="opt">Leave empty for the normal {{ Platform::rupees(Platform::price()) }}. 0 means free.</span><input name="price" type="number" min="0" inputmode="numeric"></label>
    <button class="btn">Add and get PIN</button></form></dialog>
@endsection
