<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Company;
use App\Models\Photo;
use App\Models\Report;
use App\Models\Site;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Made-up companies for trying the app. Only ever touches companies with these exact names and numbers. */
class DemoData
{
    public const OPEN = 'Demo Interiors';

    public const ENDED = 'Demo Expired Studio';

    /** Numbers are this prefix plus one digit; 8 and 9 belong to the expired company. */
    public static function make(string $pin, string $prefix = '600000000'): void
    {
        self::remove($prefix);
        $ended = Company::create(['name' => self::ENDED, 'ends_at' => now()->subDays(3)]);
        User::create(['company_id' => $ended->id, 'name' => 'Expired Admin', 'phone' => $prefix.'8', 'password' => $pin, 'is_admin' => true, 'reports' => false]);
        User::create(['company_id' => $ended->id, 'name' => 'Expired Staff', 'phone' => $prefix.'9', 'password' => $pin]);

        $company = Company::create(['name' => self::OPEN, 'ends_at' => now()->addDays(3)->endOfDay()]);
        Tenant::set($company->id);
        $start = now()->subDays(20);
        $make = fn ($name, $phone, $job, $admin = false) => User::create(['company_id' => $company->id, 'name' => $name, 'phone' => $phone, 'job' => $job, 'is_admin' => $admin, 'reports' => ! $admin, 'password' => $pin, 'created_at' => $start]);
        $boss = $make('Demo Manager', $prefix.'1', 'Manager', true);
        $team = [$make('Neha Jain', $prefix.'2', 'Interior designer'), $make('Imran Khan', $prefix.'3', 'Site supervisor'), $make('Pooja Rathore', $prefix.'4', '3D designer'), $make('Karan Soni', $prefix.'5', 'Purchase'), $make('Deepa Nair', $prefix.'6', 'Draftsman'), $make('Suresh Meena', $prefix.'7', 'Site supervisor')];
        $sites = collect([['Sharma residence', 'Vaishali Nagar'], ['Cafe Mocha fit-out', 'Civil Lines'], ['Gupta duplex', 'Panchsheel'], ['Dr. Mehta clinic', 'Shastri Nagar']])->map(fn ($s) => Site::create(['name' => $s[0], 'area' => $s[1]]));
        $work = [
            ['Kitchen layout, second option', 'Client call about wardrobe finish', 'Moodboard for master bedroom', 'Living room furniture plan', 'Select curtain fabric'],
            ['Check false ceiling framing', 'Site visit with electrician', 'Mark tile layout in bathroom', 'Measure loft shutters', 'Paint sample on north wall'],
            ['Render: master bedroom, night view', 'Model the TV unit', 'Fix lighting in lobby render', 'Render: kitchen, two angles'],
            ['Order hinges and channels', 'Compare laminate quotes', 'Follow up on plywood delivery', 'Pay tile vendor advance'],
            ['Electrical drawing, first floor', 'Wardrobe detail drawing', 'Update kitchen plan sizes'],
            ['Check plumbing points', 'Supervise carpenter team', 'Unload plywood at site'],
        ];
        for ($n = 12; $n >= 0; $n--) {
            $day = Days::add(Days::today(), -$n);
            if (Days::isOff($day)) {
                continue;
            }
            foreach ($team as $i => $u) {
                if ($n === 0 && $i === 5) {
                    Report::create(['user_id' => $u->id, 'day' => $day, 'opened_at' => now(), 'on_leave' => true]);

                    continue;
                }
                if ($n === 0 && $i === 4) {
                    continue;
                }
                $sent = $n > 0 ? ! ($n === 3 && $i === 3) : $i < 2;
                $at = $n > 0 ? now()->subDays($n)->setTime(18, 5 + $i * 9) : now()->subMinutes(20 + $i * 25);
                $r = Report::create(['user_id' => $u->id, 'day' => $day, 'opened_at' => $at->copy()->setTime(9, 30), 'sent_at' => $sent ? ($n === 5 && $i === 1 ? $at->copy()->addHours(15) : $at) : null, 'seen_at' => $n > 0 ? $at : null, 'note' => $n === 0 && $i === 1 ? 'Need the final tile code before tomorrow noon, otherwise the mason will sit idle.' : null]);
                foreach ($work[$i] as $k => $title) {
                    if ($n > 0 && ($k + $n) % 5 > 2) {
                        continue;
                    }
                    $status = $n > 0 ? 'done' : (['done', 'done', $i === 1 ? 'stuck' : 'doing', $i < 2 ? 'done' : 'todo', 'todo'][$k]);
                    $t = Task::create(['user_id' => $u->id, 'created_by' => $k === 2 ? $boss->id : $u->id, 'site_id' => $sites[($i + $k) % 4]->id, 'day' => $day, 'since' => $n === 0 && $k === 2 ? Days::add($day, -2) : null, 'title' => $title, 'status' => $status, 'done_at' => $status === 'done' ? $at : null, 'note' => $status === 'stuck' ? 'Tile code not confirmed by client.' : null]);
                    if ($n === 0 && $i === 1 && $k < 1) {
                        foreach ([[198, 178, 150], [120, 142, 135]] as $p => $c) {
                            $path = "photos/demo-$p";
                            foreach (['full' => 1200, 'thumb' => 420] as $size => $w) {
                                $im = imagecreatetruecolor($w, (int) ($w * .75));
                                for ($y = 0; $y < 6; $y++) {
                                    imagefilledrectangle($im, 0, (int) ($y * $w / 8), $w, (int) (($y + 1) * $w / 8), imagecolorallocate($im, max(0, $c[0] - $y * 14), max(0, $c[1] - $y * 12), max(0, $c[2] - $y * 10)));
                                }
                                ob_start();
                                imagejpeg($im, null, 80);
                                $photo = new Photo(['task_id' => $t->id, 'path' => $path]);
                                Storage::disk('local')->put($photo->file($size), ob_get_clean());
                            }
                            $photo->save();
                        }
                    }
                }
                if ($n === 0 && $i === 0) {
                    Comment::create(['report_id' => $r->id, 'user_id' => $boss->id, 'body' => 'Nice. Send me the kitchen option as PDF.']);
                }
            }
        }
        Tenant::set(null);
    }

    public static function remove(string $prefix = '600000000'): int
    {
        Tenant::set(null);
        $found = Company::whereIn('name', [self::OPEN, self::ENDED])->whereHas('users', fn ($q) => $q->whereIn('phone', [$prefix.'1', $prefix.'8']))->get();
        foreach ($found as $company) {
            Task::where('company_id', $company->id)->get()->each->delete(); // one by one, so photo files go too
            DB::table('sessions')->whereIn('user_id', $company->users()->pluck('id'))->delete();
            DB::table('settings')->where('company_id', $company->id)->delete();
            $company->delete();
        }

        return $found->count();
    }
}
