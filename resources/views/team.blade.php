@extends('layout')
@use('App\Support\Days')
@section('title', 'Reports, '.Days::show($day))
@section('live', 'data-poll=45')
@section('body')
<header class="top daynav">
    <a class="btn icon ghost" href="{{ route('team', ['d' => Days::add($day, -1)]) }}" aria-label="Day before"><x-icon n="left" /></a>
    <label class="pickday"><h1>{{ Days::name($day) }}</h1><span class="muted">{{ Days::show($day, 'l, j F') }}</span><input type="date" value="{{ $day }}" max="{{ Days::today() }}" data-goto="{{ route('team') }}?d=" aria-label="Choose a day"></label>
    @if ($day < Days::today())<a class="btn icon ghost" href="{{ route('team', ['d' => Days::add($day, 1)]) }}" aria-label="Day after"><x-icon n="right" /></a>@else<span class="btn icon ghost off"><x-icon n="right" /></span>@endif
</header>

@if ($soon = auth()->user()->company->endsSoon())<a class="strip warn soon" href="{{ route('billing') }}"><span><b>Your plan ends {{ $soon }}.</b> Renew now to keep reports coming in.</span><x-icon n="right" /></a>@endif
@if ($people->where('reports', true)->isEmpty())
    <div class="empty"><p><b>Add your team first.</b></p><p class="muted">Each person gets a login for their phone. Their reports will show up here.</p><a class="btn" href="{{ route('people') }}">Add people</a></div>
@else
<section class="board">
    <p class="big"><b>{{ $in->count() }}</b> of {{ $expected }} {{ Str::plural('report', $expected) }} in</p>
    <div class="faces">@foreach ($rows as $r)<a href="#p{{ $r->user->id }}" class="{{ $r->state }}" title="{{ $r->user->name }}"><x-face :u="$r->user" />@if (in_array($r->state, ['sent', 'late']))<x-icon n="check" class="ok" />@endif<span>{{ $r->user->firstName() }}</span></a>@endforeach</div>
    <div class="acts"><button class="btn small" data-open="assign"><x-icon n="plus" />Give a task</button><button class="btn small ghost" data-open="notify" data-to="all"><x-icon n="bell" />Notify</button>@if ($rows->contains(fn ($r) => $r->tasks->isNotEmpty()))<a class="btn small ghost" target="_blank" rel="noopener" href="{{ $share }}"><x-icon n="wa" />Share the day</a>@endif</div>
</section>

@if ($stuck->isNotEmpty())<h2 class="sec red">Stuck, needs you</h2>
<ul class="card stucks">@foreach ($stuck as $t)<li><x-face :u="$t->user" /><div><b>{{ $t->title }}</b><span class="tags"><span>{{ $t->user->firstName() }}</span>@if ($t->site)<span>{{ $t->site->name }}</span>@endif @if ($t->age())<span>since {{ Days::show($t->since, 'j M') }}</span>@endif</span>@if ($t->note)<p class="note">{{ $t->note }}</p>@endif</div>
    <button type="button" class="btn icon ghost" data-open="notify" data-to="{{ $t->user->id }}" data-say="About “{{ $t->title }}”: " aria-label="Notify {{ $t->user->name }}"><x-icon n="bell" /></button><a class="btn icon wa" target="_blank" rel="noopener" href="{{ $t->user->whatsapp("Hi {$t->user->firstName()}, about \"{$t->title}\"".($t->site ? " at {$t->site->name}" : '').': ') }}" aria-label="WhatsApp {{ $t->user->name }}"><x-icon n="wa" /></a></li>@endforeach</ul>@endif

@if ($in->isNotEmpty())<h2 class="sec">Reports</h2><div class="feed">@foreach ($in as $r)<div id="p{{ $r->user->id }}">@include('partials.report-card', ['title' => 'name', 'manage' => true])</div>@endforeach</div>@endif

@if ($out->isNotEmpty())<h2 class="sec">{{ Days::reportsDue($day) ? 'Report not sent' : 'Still working' }}</h2>
<div class="card rows">@foreach ($out as $r)<details id="p{{ $r->user->id }}"><summary><x-face :u="$r->user" /><span class="who"><b>{{ $r->user->name }}</b><small>{{ $r->tasks->isEmpty() ? 'No tasks added' : $r->tasks->where('status', 'done')->count().' of '.$r->tasks->count().' done' }}</small></span>
    <button type="button" class="btn icon ghost" data-open="notify" data-to="{{ $r->user->id }}" data-say="Please send your report for {{ Days::show($day, 'j M') }}." aria-label="Notify {{ $r->user->name }}"><x-icon n="bell" /></button><a class="btn icon wa" aria-label="WhatsApp {{ $r->user->name }}" target="_blank" rel="noopener" href="{{ $r->user->whatsapp("Hi {$r->user->firstName()}, please send your report for ".Days::show($day, 'j M').': '.route('my-day')) }}"><x-icon n="wa" /></a></summary>
    @if ($r->tasks->isNotEmpty())<ul class="lines">@foreach ($r->tasks as $t)@include('partials.task-line')@endforeach</ul>@else<p class="muted small pad">Nothing here yet.</p>@endif</details>@endforeach</div>@endif

@if ($leave->isNotEmpty())<h2 class="sec">On leave</h2><div class="card rows">@foreach ($leave as $r)<div class="rowline" id="p{{ $r->user->id }}"><x-face :u="$r->user" /><span class="who"><b>{{ $r->user->name }}</b></span></div>@endforeach</div>@endif
@if ($rows->every(fn ($r) => $r->state === 'off'))<div class="empty"><p><b>Weekly off.</b></p><p class="muted">Nobody was expected to report.</p></div>@endif
@include('partials.assign')
@include('partials.notify')
@endif
@endsection
