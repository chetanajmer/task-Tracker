@extends('layout')
@section('title', 'People')
@section('body')
<header class="top"><div><h1>People</h1></div><button class="btn small" data-open="new-person"><x-icon n="plus" />Add person</button></header>
@include('partials.invite')
<div class="card rows">@foreach ($people as $p)<div class="rowline {{ $p->active ? '' : 'dim' }}"><a class="who link" href="{{ route('person', $p) }}"><x-face :u="$p" /><span><b>{{ $p->name }}</b><small>{{ $p->active ? ($p->job ?: ($p->is_admin ? 'Manager' : 'Team member')) : 'Login switched off' }}{{ $p->active && ! $p->last_seen_at ? ', not logged in yet' : ($p->active && ! $p->devices_count && ! $p->is(auth()->user()) ? ', notifications off' : '') }}</small></span></a><button class="btn small ghost" data-open="p-{{ $p->id }}">Edit</button></div>@endforeach</div>
<div class="card rows menu"><a class="rowline" href="{{ route('billing') }}"><x-icon n="card" /><span class="who"><b>Billing</b><small>Plan, payments and receipts</small></span><x-icon n="right" class="go" /></a><a class="rowline" href="{{ route('settings') }}"><x-icon n="gear" /><span class="who"><b>Settings</b><small>Report time, weekly off, common tasks</small></span><x-icon n="right" class="go" /></a><a class="rowline" href="{{ route('me') }}"><x-icon n="me" /><span class="who"><b>My login</b><small>Change PIN, log out</small></span><x-icon n="right" class="go" /></a></div>
<datalist id="jobs">@foreach (['Interior designer', '3D designer', 'Site supervisor', 'Draftsman', 'Purchase', 'Sales', 'Accounts'] as $j)<option value="{{ $j }}">@endforeach</datalist>
<dialog class="sheet" id="new-person" aria-label="Add a person"><form method="post" action="{{ route('people.store') }}" data-live class="stack">@csrf
    <div class="grab"><h2>Add a person</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>@include('partials.person-fields', ['p' => null])<button class="btn">Add and get PIN</button></form></dialog>
@foreach ($people as $p)<dialog class="sheet" id="p-{{ $p->id }}" aria-label="Edit {{ $p->name }}"><form method="post" action="{{ route('people.update', $p) }}" data-live class="stack">@csrf
    <div class="grab"><h2>Edit {{ $p->firstName() }}</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>@include('partials.person-fields')
    @if ($p->is(auth()->user()))<input type="hidden" name="active" value="1">@else<label class="switch"><input type="checkbox" name="active" value="1" @checked($p->active)><span>Can log in<small>Switch off when someone leaves. Their reports stay.</small></span></label>@endif
    <button class="btn">Save</button></form>@unless ($p->is(auth()->user()))<form method="post" action="{{ route('people.pin', $p) }}" data-live data-ask="Make a new PIN for {{ $p->firstName() }}? The old one will stop working.">@csrf<button class="btn plain">Make a new PIN</button></form>@endunless</dialog>@endforeach
@endsection
