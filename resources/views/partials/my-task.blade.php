{{-- Needs $t --}}
<li class="task {{ $t->status }}">
    <form method="post" action="{{ route('tasks.update', $t) }}" data-live data-tick>@csrf<button class="tick" name="status" value="{{ $t->status === 'done' ? 'todo' : 'done' }}" aria-label="{{ $t->status === 'done' ? 'Mark as not done' : 'Mark as done' }}: {{ $t->title }}"><x-icon n="check" /></button></form>
    <button class="body" data-open="task-{{ $t->id }}">
        <span class="ttl">{{ $t->title }}</span>
        <span class="tags">@if (in_array($t->status, ['doing', 'stuck']))<b class="st {{ $t->status }}">{{ $t->label() }}</b>@endif
            @if ($t->site)<span>{{ $t->site->name }}</span>@endif
            @if ($t->age())<span>since {{ \App\Support\Days::show($t->since, 'j M') }}</span>@endif
            @if ($t->creator && $t->created_by !== $t->user_id)<span>from {{ $t->creator->firstName() }}</span>@endif
            @if ($n = $t->photos->count())<span>{{ $n }} {{ Str::plural('photo', $n) }}</span>@endif</span>
        @if ($t->note)<span class="note">{{ $t->note }}</span>@endif
    </button>
    <x-icon n="right" class="go" />
</li>
