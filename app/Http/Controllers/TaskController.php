<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Task;
use App\Models\User;
use App\Support\DayBook;
use App\Support\Days;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const MAX_PHOTOS = 8;

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'title' => 'required|string|max:160', 'site_id' => ['nullable', Rule::exists('sites', 'id')->where('company_id', $request->user()->company_id)], 'day' => 'required|date_format:Y-m-d',
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('active', true)->where('company_id', $me->company_id)], 'note' => 'nullable|string|max:2000',
        ], ['title.required' => 'Write what the task is.']);

        $for = $me->is_admin && ! empty($data['user_id']) ? User::findOrFail($data['user_id']) : $me;
        abort_unless($for->is($me) ? DayBook::canEdit($me, $data['day']) : $data['day'] >= Days::today(), 403);
        Task::create(['user_id' => $for->id, 'created_by' => $me->id, 'site_id' => $data['site_id'] ?? null, 'day' => $data['day'], 'title' => $data['title'], 'note' => $data['note'] ?? null]);

        if (! $for->is($me)) {
            $when = $data['day'] === Days::today() ? '' : ' ('.Days::show($data['day']).')';
            Notify::send(collect([$for]), "New task from {$me->firstName()}", $data['title'].$when, '/my-day');
        }

        return back()->with($for->is($me) ? [] : ['ok' => "Task given to {$for->firstName()}."]);
    }

    public function update(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id && DayBook::canEdit($request->user(), $task->day), 403);
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(Task::STATUSES))], 'title' => 'sometimes|required|string|max:160', 'note' => 'nullable|string|max:2000',
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('company_id', $request->user()->company_id)], 'photos' => 'array|max:'.self::MAX_PHOTOS, 'photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:12288', 'remove' => 'array', 'remove.*' => 'integer',
        ], ['photos.*.mimes' => 'Only photos can be added here.', 'photos.*.max' => 'That photo is too big (12 MB at most).', 'title.required' => 'The task needs a name.']);

        if (isset($data['status'])) {
            $task->setStatus($data['status']);
        }
        if ($request->has('title')) { // the full sheet was saved, not just the tick
            $task->fill(['title' => $data['title'], 'note' => $data['note'] ?? null, 'site_id' => $data['site_id'] ?? null]);
            $task->photos()->whereIn('id', $data['remove'] ?? [])->get()->each->delete();
        }
        $task->save();

        // Finished on a late report: the copy that moved to today is no longer needed.
        if ($task->moved && $task->status === 'done') {
            Task::where('origin_id', $task->id)->where('user_id', $task->user_id)->where('status', '!=', 'done')->get()->each->delete();
        }

        $room = self::MAX_PHOTOS - $task->photos()->count();
        $failed = 0;
        foreach (array_slice($request->file('photos', []), 0, max(0, $room)) as $file) {
            $failed += Photo::keep($task, $file) ? 0 : 1;
        }

        return $failed ? back()->withErrors(['photos' => 'One photo could not be read. Please try another one.']) : back();
    }

    public function destroy(Request $request, Task $task)
    {
        $me = $request->user();
        abort_unless(($task->user_id === $me->id && DayBook::canEdit($me, $task->day)) || ($me->is_admin && $task->day >= Days::today()), 403);
        $task->delete();

        return back()->with('ok', 'Task removed.');
    }

    public function photo(Request $request, Photo $photo, string $size)
    {
        abort_unless($photo->task, 404); // also covers photos of another company
        abort_unless($request->user()->is_admin || $photo->task->user_id === $request->user()->id, 403);
        $file = $photo->file($size);
        abort_unless(Storage::disk('local')->exists($file), 404);

        return response()->file(Storage::disk('local')->path($file), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=2592000, immutable']);
    }
}
