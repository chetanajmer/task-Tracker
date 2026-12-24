{{-- A manager's message to the team's phones. Needs $people --}}
<dialog class="sheet" id="notify" aria-label="Send a notification"><form method="post" action="{{ route('alerts.send') }}" data-live class="stack">@csrf
    <div class="grab"><h2>Send a notification</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    <label>Who<select name="to" required><option value="all">Everyone</option><option value="waiting">Those who haven’t sent today’s report</option>@foreach ($people as $p)@if (! $p->is(auth()->user()))<option value="{{ $p->id }}">{{ $p->name }}</option>@endif @endforeach</select></label>
    <label>Message<textarea name="body" rows="3" maxlength="280" required></textarea></label>
    <div class="chips wrap" aria-label="Ready messages">@foreach (['Please send your report.', 'Please call me.', 'Please check your tasks.', 'Meeting in 10 minutes.'] as $m)<button type="button" data-say="{{ $m }}">{{ $m }}</button>@endforeach</div>
    <button class="btn"><x-icon n="bell" />Send now</button></form></dialog>
