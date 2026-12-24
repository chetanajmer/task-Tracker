@extends('layout')
@use('App\Support\Days')
@section('title', 'Sites')
@section('body')
<header class="top"><div><h1>Sites</h1><p class="muted">Your projects, and what happened on each.</p></div><button class="btn small" data-open="new-site"><x-icon n="plus" />Add site</button></header>
@if ($sites->isEmpty())<div class="empty"><p><b>No sites yet.</b></p><p class="muted">Add a project such as “Sharma residence”. The team can then tag their work with it.</p></div>@else
<div class="card rows">@foreach ($sites as $s)<a class="rowline {{ $s->active ? '' : 'dim' }}" href="{{ route('site', $s) }}"><span class="who"><b>{{ $s->name }}</b><small>{{ $s->area }}{{ $s->area && ! $s->active ? ', ' : '' }}{{ $s->active ? '' : 'closed' }}</small></span>
    <span class="facts2">@if ($s->stuck_count)<b class="st stuck">{{ $s->stuck_count }} stuck</b>@endif<small>{{ $s->last_day ? ($s->done_count ? $s->done_count.' done in 7 days' : 'Last work '.Days::show($s->last_day, 'j M')) : 'No work yet' }}</small></span><x-icon n="right" class="go" /></a>@endforeach</div>@endif
<dialog class="sheet" id="new-site" aria-label="Add a site"><form method="post" action="{{ route('sites.store') }}" data-live class="stack">@csrf
    <div class="grab"><h2>Add a site</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    <label>Name<input name="name" maxlength="80" placeholder="Sharma residence" required></label><label>Area <span class="opt">Optional</span><input name="area" maxlength="120" placeholder="Vaishali Nagar"></label><button class="btn">Add site</button></form></dialog>
@endsection
