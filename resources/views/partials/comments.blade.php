{{-- Needs $report, $open (show the box straight away) --}}
@foreach ($report->comments as $c)
    <p class="said {{ $c->user_id === auth()->id() ? 'mine' : '' }}"><b>{{ $c->user->is(auth()->user()) ? 'You' : $c->user->firstName() }}</b> {{ $c->body }} <time>{{ $c->created_at->format('g:i a') }}</time></p>
@endforeach
<details class="answer" id="answer-{{ $report->id }}" @if ($open ?? false) open @endif><summary><x-icon n="reply" />Reply</summary>
    <form method="post" action="{{ route('comment', $report) }}" data-live class="sayform">@csrf<input name="body" maxlength="1000" placeholder="Write a message" aria-label="Message" required autocomplete="off"><button class="btn icon" aria-label="Send message"><x-icon n="send" /></button></form>
</details>
