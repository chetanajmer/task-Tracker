@extends('layout')
@section('title', 'Paused')
@section('body')
<div class="empty"><h1>The app is paused</h1><p class="muted">Your company’s plan has ended. Your reports are safe.</p><p>Please ask {{ $managers->isEmpty() ? 'your manager' : $managers->join(', ', ' or ') }} to renew it.</p><a class="btn" href="/">Try again</a></div>
@endsection
