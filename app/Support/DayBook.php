<?php

namespace App\Support;

use App\Models\Report;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DayBook
{
    /** Opens today's page for a person and brings over the work that is still unfinished. */
    public static function open(User $user): Report
    {
        $today = Days::today();
        $report = Report::firstOrCreate(['user_id' => $user->id, 'day' => $today]);

        DB::transaction(function () use ($user, $today, $report) {
            // Only one request can win this update, so work is never copied twice.
            if (! Report::whereKey($report->id)->whereNull('opened_at')->update(['opened_at' => now()])) {
                return;
            }
            $left = $user->tasks()->where('day', '<', $today)->where('day', '>=', Days::add($today, -45))
                ->where('status', '!=', 'done')->where('moved', false)->orderBy('day')->orderBy('id')->get();
            foreach ($left as $task) {
                Task::create([
                    'user_id' => $user->id, 'created_by' => $task->created_by, 'site_id' => $task->site_id, 'origin_id' => $task->id,
                    'day' => $today, 'since' => $task->since ?? $task->day, 'title' => $task->title, 'status' => $task->status, 'note' => $task->note,
                ]);
                $task->update(['moved' => true]);
            }
        });

        return $report->refresh();
    }

    /** Yesterday (or the last working day) when its report was never sent, so it can still go out late. */
    public static function unsent(User $user): ?Report
    {
        return Report::where('user_id', $user->id)->whereBetween('day', [Days::add(Days::today(), -3), Days::add(Days::today(), -1)])
            ->whereNull('sent_at')->where('on_leave', false)->latest('day')->get()
            ->first(fn (Report $r) => $user->tasks()->where('day', $r->day)->exists());
    }

    /** A person may change today, planned days ahead, and a recent day whose report has not gone out. */
    public static function canEdit(User $user, string $day): bool
    {
        return $day >= Days::today() || self::unsent($user)?->day === $day;
    }

    /** One word for how a person's day stands: sent, late, leave, off, missed, working or waiting. */
    public static function state(?Report $report, string $day, int $tasks = 0): string
    {
        return match (true) {
            (bool) $report?->sent_at => $report->isLate() ? 'late' : 'sent',
            (bool) $report?->on_leave => 'leave',
            Days::isOff($day) => 'off',
            $day > Days::today() => 'ahead',
            Days::reportsDue($day) => 'missed',
            $report?->opened_at && $tasks > 0 => 'working',
            default => 'waiting',
        };
    }

    /** Unfinished work first, finished work last. */
    public static function sort(Collection $tasks): Collection
    {
        $order = ['stuck' => 0, 'doing' => 1, 'todo' => 2, 'done' => 3];

        return $tasks->sortBy(fn (Task $t) => [$order[$t->status], $t->id])->values();
    }
}
