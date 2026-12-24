<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Report;
use App\Models\Site;
use App\Models\Task;
use App\Models\User;
use App\Support\DayBook;
use App\Support\Days;
use App\Support\Notify;
use App\Support\ShareText;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TeamController extends Controller
{
    /** @return Collection<int, object{user: User, report: ?Report, tasks: Collection, state: string}> */
    private function rows(string $day): Collection
    {
        $reports = Report::with('comments.user')->where('day', $day)->get()->keyBy('user_id');
        $tasks = Task::with('site', 'photos', 'creator')->where('day', $day)->get()->groupBy('user_id');

        return User::where(fn ($q) => $q->where(fn ($q) => $q->where('active', true)->where('reports', true))->orWhereIn('id', $tasks->keys()->merge($reports->whereNotNull('sent_at')->keys())))
            ->orderBy('name')->get()
            ->filter(fn (User $u) => $u->created_at->toDateString() <= $day || isset($tasks[$u->id]))
            ->map(fn (User $u) => (object) [
                'user' => $u, 'report' => $reports[$u->id] ?? null, 'tasks' => $list = DayBook::sort($tasks[$u->id] ?? collect()),
                'state' => DayBook::state($reports[$u->id] ?? null, $day, $list->count()),
            ])->values();
    }

    public function day(Request $request)
    {
        $day = min(Days::read($request->query('d')), Days::today());
        $rows = $this->rows($day);
        $in = $rows->filter(fn ($r) => in_array($r->state, ['sent', 'late']))->sortBy([fn ($a, $b) => (bool) $a->report->seen_at <=> (bool) $b->report->seen_at, fn ($a, $b) => $b->report->sent_at <=> $a->report->sent_at])->values();

        return view('team', [
            'day' => $day, 'rows' => $rows, 'in' => $in,
            'out' => $rows->filter(fn ($r) => in_array($r->state, ['missed', 'working', 'waiting']) || ($r->state === 'off' && $r->tasks->isNotEmpty()))->sortByDesc(fn ($r) => $r->tasks->count())->values(),
            'leave' => $rows->where('state', 'leave')->values(),
            'expected' => $rows->whereNotIn('state', ['leave', 'off'])->count(),
            'stuck' => $rows->flatMap(fn ($r) => $r->tasks->where('status', 'stuck')->each(fn ($t) => $t->setRelation('user', $r->user)))->values(),
            'share' => $this->shareText($day, $rows, $in->count()),
            'people' => User::where('active', true)->orderBy('name')->get(), 'sites' => Site::open(),
        ]);
    }

    /** The day's reports as plain text, ready for a WhatsApp group. */
    private function shareText(string $day, Collection $rows, int $in): string
    {
        $text = '*'.auth()->user()->company->name.', '.Days::show($day, 'D j M')."*\n$in reports in\n";
        foreach ($rows->filter(fn ($r) => $r->tasks->isNotEmpty() || $r->state === 'leave') as $r) {
            $text .= "\n*{$r->user->name}* ".($r->state === 'leave' ? '(on leave)' : '('.$r->tasks->where('status', 'done')->count().'/'.$r->tasks->count().' done)')."\n";
            $text .= ShareText::tasks($r->tasks);
        }

        return ShareText::link($text);
    }

    public function week(Request $request)
    {
        $start = Carbon::parse(min(Days::read($request->query('w')), Days::today()))->startOfWeek(Carbon::MONDAY)->toDateString();
        $days = array_map(fn ($i) => Days::add($start, $i), range(0, 6));
        $reports = Report::whereBetween('day', [$days[0], $days[6]])->get()->groupBy('user_id')->map->keyBy('day');
        $counts = Task::whereBetween('day', [$days[0], $days[6]])->selectRaw("user_id, day, count(*) as total, sum(case when status = 'done' then 1 else 0 end) as done")->groupBy('user_id', 'day')->get()->groupBy('user_id')->map->keyBy('day');

        $grid = User::reporting()->get()->map(function (User $u) use ($days, $reports, $counts) {
            $cells = array_map(function ($d) use ($u, $reports, $counts) {
                $c = $counts[$u->id][$d] ?? null;
                $new = $u->created_at->toDateString() > $d && ! $c;

                return (object) ['day' => $d, 'state' => $new ? 'ahead' : DayBook::state($reports[$u->id][$d] ?? null, $d, (int) ($c->total ?? 0)), 'done' => (int) ($c->done ?? 0), 'total' => (int) ($c->total ?? 0)];
            }, $days);

            return (object) ['user' => $u, 'cells' => $cells, 'done' => array_sum(array_column($cells, 'done')), 'total' => array_sum(array_column($cells, 'total'))];
        });

        return view('week', ['days' => $days, 'grid' => $grid, 'start' => $start]);
    }

    public function seen(Report $report)
    {
        $report->update(['seen_at' => $report->seen_at ? null : now()]);

        return back();
    }

    /** Managers comment on any report; a person can answer on their own. */
    public function comment(Request $request, Report $report)
    {
        $me = $request->user();
        abort_unless($me->is_admin || $report->user_id === $me->id, 403);
        $data = $request->validate(['body' => 'required|string|max:1000'], ['body.required' => 'Write a message first.']);
        Comment::create(['report_id' => $report->id, 'user_id' => $me->id, 'body' => $data['body']]);
        if ($me->is_admin && $report->user_id !== $me->id) {
            $report->update(['seen_at' => $report->seen_at ?? now()]);
        } else {
            $report->update(['seen_at' => null]); // bring it back to the manager's attention
        }

        if ($report->user_id !== $me->id) {
            Notify::send(collect([$report->user]), "Reply from {$me->firstName()}", $data['body'], $report->day === Days::today() ? '/my-day' : '/my-reports');
        } else {
            Notify::send(User::where('is_admin', true)->where('id', '!=', $me->id)->get(), "Reply from {$me->firstName()}", $data['body'], "/team?d=$report->day#p$me->id");
        }

        return back()->with('ok', 'Message sent.');
    }

    /** One month as a spreadsheet: a line per person per day. */
    public function export(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('m')) ? $request->query('m') : now()->format('Y-m');
        $first = "$month-01";
        $last = min(Carbon::parse($first)->endOfMonth()->toDateString(), Days::today());
        $names = ['sent' => 'Sent', 'late' => 'Sent late', 'leave' => 'Leave', 'off' => 'Weekly off', 'missed' => 'Not sent', 'working' => 'Working', 'waiting' => 'Not started'];
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v; // stop spreadsheets running text as formulas

        return response()->streamDownload(function () use ($first, $last, $names, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, array_map($safe, $row), ',', '"', '');
            $put(['Date', 'Name', 'Role', 'Report', 'Sent at', 'Done', 'Total', 'Finished work', 'Unfinished work', 'Stuck', 'Note']);
            for ($day = $first; $day <= $last; $day = Days::add($day, 1)) {
                foreach ($this->rows($day) as $r) {
                    $list = fn ($set) => $set->map(fn ($t) => $t->title.($t->site ? " [{$t->site->name}]" : '').($t->note ? " - {$t->note}" : ''))->implode("\n");
                    $put([$day, $r->user->name, $r->user->job, $names[$r->state], $r->report?->sent_at?->format('Y-m-d H:i'), $r->tasks->where('status', 'done')->count(), $r->tasks->count(),
                        $list($r->tasks->where('status', 'done')), $list($r->tasks->whereIn('status', ['todo', 'doing'])), $list($r->tasks->where('status', 'stuck')), $r->report?->note]);
                }
            }
            fclose($out);
        }, "reports-$month.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
