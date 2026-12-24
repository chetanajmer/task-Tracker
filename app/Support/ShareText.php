<?php

namespace App\Support;

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Collection;

/** Reports as plain text for WhatsApp. */
class ShareText
{
    private const MARK = ['done' => '✅', 'doing' => '🔸', 'todo' => '▫️', 'stuck' => '⛔'];

    /** One line per task, with the site behind it. */
    public static function tasks(Collection $tasks, bool $notes = false): string
    {
        return $tasks->map(fn ($t) => self::MARK[$t->status].' '.$t->title.($t->site ? " ({$t->site->name})" : '').($notes && $t->note ? "\n     {$t->note}" : '')."\n")->implode('');
    }

    /** A person's own report. $plan is the work already planned for later days. */
    public static function mine(User $user, Report $report, Collection $tasks, ?Collection $plan = null): string
    {
        $text = "*Daily report, {$user->name}*\n".Days::show($report->day, 'l, j M Y')."\n";
        if ($tasks->isNotEmpty()) {
            $order = ['done' => 0, 'doing' => 1, 'stuck' => 2, 'todo' => 3];
            $text .= $tasks->where('status', 'done')->count().' of '.$tasks->count()." done\n\n".self::tasks($tasks->sortBy(fn ($t) => $order[$t->status]), true);
        }
        if ($report->note) {
            $text .= "\n*Note:* {$report->note}\n";
        }
        if ($plan?->isNotEmpty()) {
            $text .= "\n*Next:*\n".$plan->map(fn ($t) => '• '.$t->title)->implode("\n")."\n";
        }

        return self::link($text);
    }

    public static function link(string $text): string
    {
        return 'https://wa.me/?text='.rawurlencode(mb_strlen($text) > 3000 ? mb_substr($text, 0, 3000)."\n…" : $text);
    }
}
