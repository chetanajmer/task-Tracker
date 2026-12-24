@extends('layout')
@use('App\Support\Days')
@section('title', 'Alerts')
@section('body')
<header class="top"><h1>Alerts</h1>@if (auth()->user()->is_admin)<button class="btn small" data-open="notify"><x-icon n="bell" />Send message</button>@endif</header>
<section class="card pad pushbox">@include('partials.push')
    <div data-push-state="granted" hidden class="onrow"><p><b class="st done">On</b> This device rings for new messages.</p><form method="post" action="{{ route('alerts.test') }}" data-live>@csrf<button class="btn small ghost">Send a test</button></form></div></section>
@if ($alerts->isEmpty())<div class="empty"><p><b>No messages yet.</b></p><p class="muted">Messages, new tasks and replies will show here.</p></div>@else
<div class="card rows">@foreach ($alerts as $a)<a class="rowline {{ $a->read_at ? '' : 'new' }}" href="{{ $a->url }}"><span class="who"><b>{{ $a->title }}</b><span class="msg">{{ $a->body }}</span><small>{{ Days::name($a->created_at->toDateString()) }}, {{ $a->created_at->format('g:i a') }}</small></span></a>@endforeach</div>@endif
@if (auth()->user()->is_admin)@include('partials.notify', ['people' => \App\Models\User::where('active', true)->orderBy('name')->get()])@endif
@endsection
