@extends('layout')
@section('title', $mine ? 'My reports' : $person->name)
@section('body')
<header class="top">@if (! $mine)<div class="whohead"><x-face :u="$person" /><div><h1>{{ $person->name }}</h1><p class="muted">{{ $person->job ?: 'Team member' }}</p></div></div>
    <a class="btn icon wa" target="_blank" rel="noopener" href="{{ $person->whatsapp('') }}" aria-label="WhatsApp {{ $person->name }}"><x-icon n="wa" /></a>@else<div><h1>My reports</h1></div>@endif</header>
@php($c = collect($days)->countBy('state'))
@if ($days)<p class="muted facts"><b>{{ ($c['sent'] ?? 0) + ($c['late'] ?? 0) }}</b> sent{{ ($c['missed'] ?? 0) ? ', ' : '' }}@if ($c['missed'] ?? 0)<b class="red">{{ $c['missed'] }}</b> not sent @endif{{ ($c['leave'] ?? 0) ? ', ' : '' }}@if ($c['leave'] ?? 0)<b>{{ $c['leave'] }}</b> leave @endif in the days below</p>
<div class="feed one">@foreach ($days as $r)@include('partials.report-card', ['title' => 'day', 'manage' => ! $mine])@endforeach</div>
@if ($older)<p class="center"><a class="btn ghost" href="?until={{ $older }}">Show older days</a></p>@endif
@else<div class="empty"><p><b>No reports yet.</b></p><p class="muted">Each day’s report will be kept here.</p></div>@endif
@endsection
