<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Company;
use App\Models\Photo;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Site;
use App\Models\Task;
use App\Models\User;
use App\Support\Days;
use App\Support\Platform;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Made-up people and work for trying the app on a developer's machine. Never runs on the live site. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Demo data is only for local use.');

            return;
        }
        User::create(['name' => 'Demo Seller', 'phone' => 'superadmin', 'password' => '123456', 'is_super' => true, 'reports' => false]);
        Platform::put('legal_name', 'Demo Software');
        Platform::put('email', 'help@example.com');
        Platform::put('address', '12 Demo Road, Ajmer, Rajasthan 305001');
        Company::create(['name' => 'Old Studio', 'ends_at' => now()->subDays(3)]);
        Tenant::set(Company::create(['name' => 'Demo Interiors', 'ends_at' => now()->addDays(20)->endOfDay()])->id);
        Setting::write('report_by', '23:59');
        $start = now()->subDays(20);
        $make = fn ($name, $phone, $job, $admin = false) => User::create(['name' => $name, 'phone' => $phone, 'job' => $job, 'is_admin' => $admin, 'reports' => ! $admin, 'password' => '123456', 'created_at' => $start]);
        $boss = $make('Demo Manager', '9000000001', 'Manager', true);
        $team = [$make('Neha Jain', '9000000002', 'Interior designer'), $make('Imran Khan', '9000000003', 'Site supervisor'), $make('Pooja Rathore', '9000000004', '3D designer'), $make('Karan Soni', '9000000005', 'Purchase'), $make('Deepa Nair', '9000000006', 'Draftsman'), $make('Suresh Meena', '9000000007', 'Site supervisor')];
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
    }
}
