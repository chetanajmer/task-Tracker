@extends('layout')
@use('App\Support\Days')
@section('title', 'Week')
@section('body')
@php($end = end($days))
@php($word = ['sent' => 'Sent', 'late' => 'Sent late', 'missed' => 'Not sent', 'leave' => 'Leave', 'off' => 'Off', 'working' => 'Working', 'waiting' => 'Not started', 'ahead' => ''])
<header class="top daynav"><a class="btn icon ghost" href="{{ route('week', ['w' => Days::add($start, -7)]) }}" aria-label="Week before"><x-icon n="left" /></a>
    <div class="pickday"><h1>{{ $start <= Days::today() && $end >= Days::today() ? 'This week' : 'Week' }}</h1><span class="muted">{{ Days::show($start, 'j M') }} to {{ Days::show($end, 'j M') }}</span></div>
    @if ($end < Days::today())<a class="btn icon ghost" href="{{ route('week', ['w' => Days::add($start, 7)]) }}" aria-label="Week after"><x-icon n="right" /></a>@else<span class="btn icon ghost off"><x-icon n="right" /></span>@endif</header>
@if ($grid->isEmpty())<div class="empty"><p><b>Nobody to show yet.</b></p><a class="btn" href="{{ route('people') }}">Add people</a></div>@else
<div class="card gridwrap"><table class="grid"><thead><tr><th><span class="sr">Person</span></th>@foreach ($days as $d)<th @if ($d === Days::today()) class="now" @endif>{{ substr(Days::show($d, 'D'), 0, 1) }}<small>{{ Days::show($d, 'j') }}</small></th>@endforeach</tr></thead><tbody>
@foreach ($grid as $g)<tr><th><a href="{{ route('person', $g->user) }}">{{ $g->user->firstName() }}</a><small>{{ $g->done }}/{{ $g->total }} done</small></th>
    @foreach ($g->cells as $c)<td>@if ($c->state === 'ahead')<span class="cell ahead"></span>@else<a class="cell {{ $c->state }}" href="{{ route('team', ['d' => $c->day]) }}#p{{ $g->user->id }}" aria-label="{{ $g->user->name }}, {{ Days::show($c->day) }}: {{ $word[$c->state] }}">@if (in_array($c->state, ['sent', 'late']))<x-icon n="check" />@elseif ($c->state === 'missed')<x-icon n="x" />@elseif ($c->state === 'leave')L @endif</a>@endif</td>@endforeach</tr>@endforeach
</tbody></table></div>
<p class="key"><span class="cell sent"></span>Sent <span class="cell late"></span>Late <span class="cell missed"></span>Not sent <span class="cell leave"></span>Leave <span class="cell working"></span>Working</p>
<form class="card pad export" method="get" action="{{ route('export') }}"><label>Download a month for Excel<input type="month" name="m" value="{{ now()->format('Y-m') }}" max="{{ now()->format('Y-m') }}"></label><button class="btn ghost"><x-icon n="down" />Download</button></form>
@endif
@endsection
