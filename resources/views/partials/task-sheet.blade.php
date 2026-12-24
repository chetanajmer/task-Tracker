{{-- Everything about one of my tasks. Needs $t, $sites --}}
<dialog class="sheet" id="task-{{ $t->id }}" aria-label="{{ $t->title }}">
    <form method="post" action="{{ route('tasks.update', $t) }}" enctype="multipart/form-data" data-live class="stack">@csrf
        <div class="grab"><h2>Task</h2><button type="button" class="btn icon ghost" data-close aria-label="Close"><x-icon n="x" /></button></div>
        <fieldset class="seg"><legend class="sr">How is it going?</legend>
            @foreach (\App\Models\Task::STATUSES as $k => $label)<label class="{{ $k }}"><input type="radio" name="status" value="{{ $k }}" @checked($t->status === $k)><span>{{ $label }}</span></label>@endforeach
        </fieldset>
        <label>Note<textarea name="note" rows="2" maxlength="2000" placeholder="What happened, or what is it stuck on?">{{ $t->note }}</textarea></label>
        <div class="field"><span class="lbl">Photos</span><div class="pics edit">
            @foreach ($t->photos as $p)<label class="pic"><img src="{{ route('photo', [$p, 'thumb']) }}" alt="Photo" loading="lazy"><input type="checkbox" name="remove[]" value="{{ $p->id }}"><span class="rm">Remove</span></label>@endforeach
            <label class="addpic"><x-icon n="camera" />Add photo<input type="file" name="photos[]" accept="image/*" multiple></label></div></div>
        <label>Task<input name="title" value="{{ $t->title }}" maxlength="160" required></label>
        <label>Site<select name="site_id"><option value="">No site</option>@foreach ($sites as $s)<option value="{{ $s->id }}" @selected($t->site_id === $s->id)>{{ $s->name }}</option>@endforeach
            @if ($t->site && ! $t->site->active)<option value="{{ $t->site_id }}" selected>{{ $t->site->name }}</option>@endif</select></label>
        <button class="btn">Save</button>
    </form>
    <form method="post" action="{{ route('tasks.destroy', $t) }}" data-live data-ask="Remove this task?">@csrf @method('delete')<button class="btn plain red">Remove task</button></form>
</dialog>
