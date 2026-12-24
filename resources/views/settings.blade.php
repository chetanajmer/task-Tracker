@extends('layout')
@use('App\Models\Setting')
@section('title', 'Settings')
@section('body')
<header class="top"><div><a class="back" href="{{ route('people') }}"><x-icon n="left" />People</a><h1>Settings</h1></div></header>
<form class="card pad stack" method="post" action="{{ route('settings') }}" data-live>@csrf
    <label>Company name<input name="company" value="{{ auth()->user()->company->name }}" maxlength="80" required></label>
    <label>Reports should be in by<input type="time" name="report_by" value="{{ Setting::read('report_by') }}" required></label>
    <fieldset class="field"><legend class="lbl">Weekly off</legend><div class="offs">@foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $i => $d)<label><input type="checkbox" name="off_days[]" value="{{ $i }}" @checked(in_array((string) $i, explode(',', Setting::read('off_days')), true))><span>{{ $d }}</span></label>@endforeach</div></fieldset>
    <label>Common tasks <span class="opt">One per line</span><textarea name="quick_tasks" rows="8" maxlength="1500">{{ Setting::read('quick_tasks') }}</textarea></label>
    <button class="btn">Save settings</button></form>
@endsection
