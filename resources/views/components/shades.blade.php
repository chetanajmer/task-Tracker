@props(['tasks'])
{{-- The day as a shade card: one swatch per task --}}
<span class="shades" role="img" aria-label="{{ $tasks->where('status', 'done')->count() }} of {{ $tasks->count() }} done">@foreach ($tasks->sortBy(fn ($t) => ['done' => 0, 'doing' => 1, 'stuck' => 2, 'todo' => 3][$t->status]) as $t)<i class="{{ $t->status }}"></i>@endforeach</span>
