{{-- Give someone a task. Needs $people, $sites --}}
<dialog class="sheet" id="assign" aria-label="Give a task"><form method="post" action="{{ route('tasks.store') }}" data-live class="stack">@csrf
    <div class="grab"><h2>Give a task</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
    <label>Who<select name="user_id" required><option value="">Choose a person</option>@foreach ($people as $p)@if ($p->reports)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->job ? " ($p->job)" : '' }}</option>@endif @endforeach</select></label>
    <label>Task<input name="title" maxlength="160" required autocomplete="off"></label>
    <div class="two"><label>Site <select name="site_id"><option value="">No site</option>@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
    <label>Day<input type="date" name="day" value="{{ \App\Support\Days::today() }}" min="{{ \App\Support\Days::today() }}" required></label></div>
    <label>Details <span class="opt">Optional</span><textarea name="note" rows="2" maxlength="2000"></textarea></label>
    <button class="btn">Give task</button></form></dialog>
