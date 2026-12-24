<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Setting;
use App\Models\Site;
use App\Models\Task;
use App\Support\DayBook;
use App\Support\Days;
use Illuminate\Http\Request;

class MyDayController extends Controller
{
    /** Today's list. With ?late=1 it shows the last unsent day instead. */
    public function show(Request $request)
    {
        $user = $request->user();
        $report = DayBook::open($user);
        $unsent = DayBook::unsent($user);
        $late = $request->boolean('late') && $unsent;
        if ($late) {
            $report = $unsent;
        }
        $day = $report->day;
        $next = Days::nextWorking($day);

        return view('my-day', [
            'report' => $report->load('comments.user'), 'day' => $day, 'late' => $late, 'unsent' => $late ? null : $unsent, 'next' => $next,
            'tasks' => DayBook::sort($user->tasks()->with('site', 'photos', 'creator')->where('day', $day)->get()),
            'ahead' => $late ? collect() : $user->tasks()->with('site', 'photos', 'creator')->where('day', '>', $day)->orderBy('day')->orderBy('id')->get(),
            'sites' => Site::open(), 'quick' => Setting::lines('quick_tasks'),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['day' => 'required|date_format:Y-m-d', 'note' => 'nullable|string|max:2000', 'plan' => 'nullable|string|max:2000']);
        $user = $request->user();
        abort_unless($data['day'] <= Days::today() && DayBook::canEdit($user, $data['day']), 403);

        $report = Report::firstOrCreate(['user_id' => $user->id, 'day' => $data['day']]);
        $plan = array_slice(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['plan'] ?? '')))), 0, 20);
        if (! $user->tasks()->where('day', $data['day'])->exists() && blank($data['note'] ?? null)) {
            return back()->withErrors(['note' => 'Add at least one task, or write a line about your day.']);
        }
        $first = ! $report->sent_at;
        $report->update(['note' => $data['note'] ?? null, 'sent_at' => $report->sent_at ?? now(), 'on_leave' => false, 'seen_at' => $first ? null : $report->seen_at]);

        $next = max(Days::nextWorking($data['day']), Days::today());
        foreach ($plan as $line) {
            Task::create(['user_id' => $user->id, 'created_by' => $user->id, 'day' => $next, 'title' => mb_substr($line, 0, 160)]);
        }

        return redirect()->route('my-day')->with('ok', $first ? 'Report sent. Good work today.' : 'Report updated.');
    }

    public function leave(Request $request)
    {
        $report = DayBook::open($request->user());
        abort_if($report->sent_at, 403);
        $report->update(['on_leave' => ! $report->on_leave]);

        return redirect()->route('my-day')->with('ok', $report->on_leave ? 'Marked as leave today.' : 'Welcome back.');
    }

    public function history(Request $request)
    {
        return view('person', PersonController::data($request->user(), $request));
    }
}
