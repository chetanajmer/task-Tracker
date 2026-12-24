{{-- A full report. Needs $r (user, report, tasks, state), $title (name or day) and optionally $manage --}}
@use('App\Support\Days')
@php($rep = $r->report)
<article class="card report {{ ($manage ?? false) && $rep?->sent_at && ! $rep->seen_at ? 'fresh' : '' }}">
    <header>
        @if ($title === 'name')<x-face :u="$r->user" /><div class="who"><h3><a href="{{ route('person', $r->user) }}">{{ $r->user->name }}</a></h3>
        @else<div class="who"><h3>{{ in_array(Days::name($r->day), ['Today', 'Yesterday']) ? Days::name($r->day) : Days::show($r->day, 'l, j M') }}</h3>@endif
            <p class="muted small">@switch($r->state)
                @case('sent')Sent {{ $rep->sent_at->format('g:i a') }}@break
                @case('late')<b class="amber">Sent late</b>, {{ $rep->sent_at->format('j M, g:i a') }}@break
                @case('leave')On leave @break @case('off')Weekly off @break
                @case('missed')<b class="red">Report not sent</b>@break @case('working')Working, report not sent yet @break
                @default Not started yet @endswitch</p></div>
        @if ($r->tasks->isNotEmpty())<p class="count"><b>{{ $r->tasks->where('status', 'done')->count() }}</b>/{{ $r->tasks->count() }}</p>@endif
    </header>
    @if ($r->tasks->isNotEmpty())<x-shades :tasks="$r->tasks" /><ul class="lines">@foreach ($r->tasks->sortBy(fn ($t) => ['stuck' => 0, 'done' => 1, 'doing' => 2, 'todo' => 3][$t->status]) as $t)@include('partials.task-line')@endforeach</ul>@endif
    @if ($rep?->note)<p class="daynote">{{ $rep->note }}</p>@endif
    @if ($rep && ($rep->sent_at || $rep->comments->isNotEmpty()))<footer>@include('partials.comments', ['report' => $rep])
        @if ($manage ?? false)<form method="post" action="{{ route('seen', $rep) }}" data-live>@csrf<button class="seen {{ $rep->seen_at ? 'on' : '' }}" aria-pressed="{{ $rep->seen_at ? 'true' : 'false' }}"><x-icon n="check" />{{ $rep->seen_at ? 'Seen' : 'Mark as seen' }}</button></form>@else<a class="seen" target="_blank" rel="noopener" href="{{ \App\Support\ShareText::mine($r->user, $rep, $r->tasks) }}"><x-icon n="wa" />Share</a>@endif
        @if (! ($manage ?? false) && $rep->seen_at)<span class="seen on"><x-icon n="check" />Seen</span>@endif</footer>@endif
</article>
