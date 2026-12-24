@extends('layout')
@use('App\Support\Days')
@section('title', $site->name)
@section('body')
<header class="top"><div><a class="back" href="{{ route('sites') }}"><x-icon n="left" />Sites</a><h1>{{ $site->name }}</h1><p class="muted">{{ $site->area }}{{ $site->active ? '' : ' (closed)' }}</p></div><button class="btn small ghost" data-open="edit-site">Edit</button></header>
@forelse ($days as $day => $tasks)<h2 class="sec">{{ in_array(Days::name($day), ['Today', 'Yesterday']) ? Days::name($day) : Days::show($day, 'l, j M') }}</h2>
<div class="card pad"><ul class="lines">@foreach ($tasks as $t)<li class="by"><x-face :u="$t->user" /><b>{{ $t->user->firstName() }}</b></li>@include('partials.task-line')@endforeach</ul></div>
@empty<div class="empty"><p><b>No work logged here yet.</b></p><p class="muted">Tasks tagged with this site will appear here, with their photos.</p></div>@endforelse
<div class="pages">@if ($page->previousPageUrl())<a class="btn ghost" href="{{ $page->previousPageUrl() }}">Newer</a>@endif @if ($page->hasMorePages())<a class="btn ghost" href="{{ $page->nextPageUrl() }}">Older</a>@endif</div>
<dialog class="sheet" id="edit-site" aria-label="Edit site"><form method="post" action="{{ route('sites.update', $site) }}" data-live class="stack">@csrf
    <div class="grab"><h2>Edit site</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    <label>Name<input name="name" value="{{ $site->name }}" maxlength="80" required></label><label>Area <span class="opt">Optional</span><input name="area" value="{{ $site->area }}" maxlength="120"></label>
    <label class="switch"><input type="checkbox" name="active" value="1" @checked($site->active)><span>Work is going on here<small>Switch off when the project is finished. Its history stays.</small></span></label><button class="btn">Save</button></form></dialog>
@endsection
