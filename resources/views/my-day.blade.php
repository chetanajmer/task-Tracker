@extends('layout')
@use('App\Support\Days')
@section('title', $late ? 'Report for '.Days::show($day) : 'Today')
@section('body')
@php($done = $tasks->where('status', 'done')->count())
<header class="top"><div><h1>{{ $late ? Days::show($day, 'l') : 'Today' }}</h1><p class="muted">{{ Days::show($day, $late ? 'j F' : 'l, j F') }}</p></div>
    @if ($tasks->isNotEmpty())<p class="count"><b>{{ $done }}</b> of {{ $tasks->count() }} done</p>@endif</header>
@if ($tasks->isNotEmpty())<x-shades :tasks="$tasks" />@endif

@if ($unsent)<a class="strip warn" href="{{ route('my-day', ['late' => 1]) }}"><span><b>{{ Days::name($unsent->day) }}’s report was not sent.</b> Send it now, it takes a moment.</span><x-icon n="right" /></a>@endif
@if ($report->on_leave)<div class="strip"><span><b>You are on leave today.</b> Nothing to send.</span><form method="post" action="{{ route('my-day.leave') }}" data-live>@csrf<button class="btn small ghost">I’m working</button></form></div>@endif
@if ($report->sent_at)<div class="strip good"><x-icon n="check" /><span><b>Report sent at {{ $report->sent_at->format('g:i a') }}.</b> Changes you make today still show up in it.</span></div>@endif
@if ($report->comments->isNotEmpty())<section class="card talk">@include('partials.comments', ['report' => $report])</section>@endif

<form method="post" action="{{ route('tasks.store') }}" class="quick" id="quick" data-live>@csrf<input type="hidden" name="day" value="{{ $day }}">
    <div class="row"><input name="title" id="quick-title" maxlength="160" placeholder="{{ $late ? 'Add something you did' : 'What will you do today?' }}" aria-label="New task" autocomplete="off" enterkeyhint="done" required><button class="btn icon" aria-label="Add task"><x-icon n="plus" /></button></div>
    @if ($sites->isNotEmpty())<select name="site_id" aria-label="Site" data-keep="site"><option value="">Which site? (optional)</option>@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>@endif
    @if ($quick)<div class="chips" aria-label="Common tasks">@foreach ($quick as $q)<button type="button" data-fill="{{ $q }}">{{ $q }}</button>@endforeach</div>@endif
</form>

@if ($tasks->isEmpty())
    <div class="empty"><p><b>{{ $late ? 'No tasks on this day.' : 'Start with your first task.' }}</b></p><p class="muted">Type it above or tap a common one. Tick tasks as you finish them, and send your report in the evening.</p></div>
@else
    <ul class="tasks">@foreach ($tasks as $t)@include('partials.my-task')@endforeach</ul>
@endif

@if ($ahead->isNotEmpty())<h2 class="sec">Coming up</h2><ul class="tasks ahead">@foreach ($ahead as $t)
    <li class="task"><button class="body" data-open="task-{{ $t->id }}"><span class="ttl">{{ $t->title }}</span><span class="tags"><span>{{ Days::name($t->day) === 'Tomorrow' ? 'Tomorrow' : Days::show($t->day) }}</span>@if ($t->site)<span>{{ $t->site->name }}</span>@endif @if ($t->creator && $t->created_by !== $t->user_id)<span>from {{ $t->creator->firstName() }}</span>@endif</span></button><x-icon n="right" class="go" /></li>@endforeach</ul>@endif

@foreach ($tasks->concat($ahead) as $t)@include('partials.task-sheet')@endforeach

@unless ($report->on_leave)
<div class="dock">@if ($report->sent_at)<a class="btn" target="_blank" rel="noopener" href="{{ \App\Support\ShareText::mine(auth()->user(), $report, $tasks, $ahead) }}"><x-icon n="wa" />Share on WhatsApp</a><button class="btn ghost" data-open="send">Edit note</button>@else<button class="btn" data-open="send"><x-icon n="send" />{{ $late ? 'Send this report' : 'Send today’s report' }}</button>@endif</div>
@if (! $report->sent_at && ! $late)<form method="post" action="{{ route('my-day.leave') }}" data-live data-ask="Mark today as leave?" class="center">@csrf<button class="btn plain">I’m on leave today</button></form>@endif
<dialog class="sheet" id="send" aria-label="Send report"><form method="post" action="{{ route('my-day.send') }}" data-live class="stack">@csrf<input type="hidden" name="day" value="{{ $day }}">
    <div class="grab"><h2>{{ $report->sent_at ? 'Your report' : 'Send your report' }}</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    @if ($tasks->isNotEmpty())<div class="sum"><x-shades :tasks="$tasks" /><p>@foreach (['done' => 'done', 'doing' => 'in progress', 'stuck' => 'stuck', 'todo' => 'not started'] as $k => $w)@if ($n = $tasks->where('status', $k)->count())<span class="st {{ $k }}">{{ $n }} {{ $w }}</span>@endif @endforeach</p></div>@endif
    @if ($tasks->whereNotIn('status', ['done'])->isNotEmpty() && ! $late)<p class="muted small">Unfinished tasks move to your next day by themselves.</p>@endif
    <label>Anything your manager should know? <span class="opt">Optional</span><textarea name="note" rows="3" maxlength="2000">{{ old('note', $report->note) }}</textarea></label>
    @unless ($late)<label>Plan for {{ Days::name($next) === 'Tomorrow' ? 'tomorrow' : Days::show($next, 'l') }} <span class="opt">Optional, one per line</span><textarea name="plan" rows="3" maxlength="2000" placeholder="Call the tile vendor&#10;Finish the kitchen layout">{{ old('plan') }}</textarea></label>@endunless
    <button class="btn">{{ $report->sent_at ? 'Save changes' : 'Send report' }}</button></form></dialog>
@endunless
@endsection
