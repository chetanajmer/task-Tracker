<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Comment;
use App\Models\Company;
use App\Models\Device;
use App\Models\Payment;
use App\Models\Photo;
use App\Models\Report;
use App\Models\Site;
use App\Models\Task;
use App\Models\User;
use App\Support\Platform;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrackerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $boss;

    private User $neha;

    private User $imran;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-21 10:00:00'); // a Monday
        $this->company = Company::create(['name' => 'Studio One', 'ends_at' => '2027-01-31 23:59:59']);
        $this->boss = $this->person('Boss', '9000000001', ['is_admin' => true, 'reports' => false]);
        $this->neha = $this->person('Neha', '9000000002');
        $this->imran = $this->person('Imran', '9000000003');
    }

    private function person(string $name, string $phone, array $more = []): User
    {
        return User::create($more + ['company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => '482913', 'created_at' => '2026-12-01']);
    }

    private function add(User $u, string $title, string $day = '2026-12-21'): Task
    {
        $this->actingAs($u)->from('/my-day')->post('/tasks', ['title' => $title, 'day' => $day])->assertRedirect('/my-day');

        return Task::latest('id')->first();
    }

    public function test_login_works_and_guessing_is_blocked(): void
    {
        $this->get('/my-day')->assertRedirect('/login');
        $this->post('/login', ['phone' => '+91 90000 00002', 'password' => '482913'])->assertRedirect('/my-day');
        $this->assertAuthenticatedAs($this->neha);
        $this->post('/logout');
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['phone' => '9000000002', 'password' => '000000'])->assertSessionHasErrors('phone');
        }
        $this->post('/login', ['phone' => '9000000002', 'password' => '482913'])->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_switched_off_person_is_logged_out(): void
    {
        $this->actingAs($this->neha)->get('/my-day')->assertOk();
        $this->neha->update(['active' => false]);
        $this->get('/my-day')->assertRedirect('/login');
        $this->post('/login', ['phone' => '9000000002', 'password' => '482913'])->assertSessionHasErrors('phone');
    }

    public function test_members_cannot_reach_manager_pages_or_other_peoples_work(): void
    {
        $task = $this->add($this->imran, 'Tiles');
        $report = Report::create(['company_id' => $this->company->id, 'user_id' => $this->imran->id, 'day' => '2026-12-21']);
        $this->actingAs($this->neha);
        foreach (['/team', '/week', '/export', '/sites', '/people', "/people/{$this->imran->id}", '/settings'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post("/tasks/$task->id", ['status' => 'done'])->assertForbidden();
        $this->delete("/tasks/$task->id")->assertForbidden();
        $this->post("/reports/$report->id/comments", ['body' => 'x'])->assertForbidden();
        $this->post("/reports/$report->id/seen")->assertForbidden();
        $this->post('/people', ['name' => 'X', 'phone' => '9000000009'])->assertForbidden();
        $this->post('/tasks', ['title' => 'Mine anyway', 'day' => '2026-12-21', 'user_id' => $this->imran->id]);
        $this->assertSame($this->neha->id, Task::latest('id')->first()->user_id);
    }

    public function test_day_is_ticked_sent_and_read_by_the_manager(): void
    {
        $task = $this->add($this->neha, 'Kitchen layout');
        $this->post("/tasks/$task->id", ['status' => 'done']);
        $this->post('/my-day/send', ['day' => '2026-12-21', 'note' => 'All good', 'plan' => "Call vendor\n\nVisit site"])->assertRedirect('/my-day');
        $this->assertSame(['Call vendor', 'Visit site'], Task::where('day', '2026-12-22')->pluck('title')->all());
        $this->get('/my-day')->assertSee('Report sent at 10:00 am')->assertSee('Share on WhatsApp')->assertSee(rawurlencode('✅ Kitchen layout'))->assertSee(rawurlencode('• Call vendor'))->assertSee('Call vendor');
        $this->get('/my-reports')->assertSee('https://wa.me/?text=', false);
        $this->actingAs($this->boss)->get('/team')->assertSee('Kitchen layout')->assertSee('All good')->assertSeeInOrder(['1</b> of 2', 'reports in'], false);
        $report = Report::where('user_id', $this->neha->id)->first();
        $this->post("/reports/$report->id/comments", ['body' => 'Nice work']);
        $this->assertNotNull($report->fresh()->seen_at);
        $this->actingAs($this->neha)->get('/my-day')->assertSee('Nice work');
    }

    public function test_empty_report_is_refused(): void
    {
        $this->actingAs($this->neha)->post('/my-day/send', ['day' => '2026-12-21'])->assertSessionHasErrors('note');
    }

    public function test_unfinished_work_moves_once_and_old_day_can_be_sent_late(): void
    {
        $this->actingAs($this->neha)->get('/my-day');
        $done = $this->add($this->neha, 'Finished');
        $this->post("/tasks/$done->id", ['status' => 'done']);
        $open = $this->add($this->neha, 'Half done');
        Carbon::setTestNow('2026-12-22 10:00:00');
        $this->get('/my-day')->assertSee('Half done')->assertDontSee('>Finished<', false)->assertSee('report was not sent');
        $this->get('/my-day');
        $this->assertSame(1, Task::where('day', '2026-12-22')->count());
        // it was finished yesterday after all: today's copy goes away
        $this->get('/my-day?late=1')->assertSee('Send this report');
        $this->post("/tasks/$open->id", ['status' => 'done']);
        $this->assertSame(0, Task::where('day', '2026-12-22')->count());
        $this->post('/my-day/send', ['day' => '2026-12-21'])->assertRedirect('/my-day');
        $this->post("/tasks/$open->id", ['status' => 'todo'])->assertForbidden();
        $this->actingAs($this->boss)->get('/team?d=2026-12-21')->assertSee('Sent late');
        $this->actingAs($this->neha)->post('/my-day/send', ['day' => '2026-12-10', 'note' => 'x'])->assertForbidden();
    }

    public function test_photos_are_private(): void
    {
        Storage::fake('local');
        $task = $this->add($this->neha, 'Site visit');
        $this->post("/tasks/$task->id", ['title' => 'Site visit', 'photos' => [UploadedFile::fake()->image('a.jpg', 2400, 1200)]])->assertSessionHasNoErrors();
        $photo = Photo::firstOrFail();
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('local')->get($photo->file('full')))[0]);
        $this->get("/photos/$photo->id/thumb")->assertOk();
        $this->actingAs($this->imran)->get("/photos/$photo->id/full")->assertForbidden();
        $this->actingAs($this->boss)->get("/photos/$photo->id/full")->assertOk();
        $this->actingAs($this->neha)->post("/tasks/$task->id", ['title' => 'Site visit', 'photos' => [UploadedFile::fake()->create('a.php', 5)]])->assertSessionHasErrors();
        $this->delete("/tasks/$task->id");
        Storage::disk('local')->assertMissing($photo->file('full'));
    }

    public function test_leave_and_weekly_off(): void
    {
        $this->actingAs($this->neha)->post('/my-day/leave');
        $this->actingAs($this->boss)->get('/team')->assertSee('On leave')->assertSee('</b> of 1', false);
        $this->get('/team?d=2026-12-20')->assertSee('Weekly off'); // Sunday
    }

    public function test_manager_adds_people_gives_tasks_and_resets_pin(): void
    {
        $this->actingAs($this->boss)->followingRedirects()->post('/people', ['name' => 'Asha Rao', 'phone' => '98765 43210', 'reports' => '1'])->assertSee('PIN is shown only once')->assertSee('wa.me/919876543210');
        $asha = User::where('phone', '9876543210')->firstOrFail();
        $this->post('/people', ['name' => 'Copy', 'phone' => '9876543210'])->assertSessionHasErrors('phone');
        $this->post('/tasks', ['title' => 'Measure doors', 'day' => '2026-12-21', 'user_id' => $asha->id]);
        $old = $asha->password;
        $this->post("/people/$asha->id/pin")->assertSessionHas('invite');
        $this->assertNotSame($old, $asha->fresh()->password);
        $this->actingAs($asha->fresh())->get('/my-day')->assertSee('Measure doors')->assertSee('from Boss');
        // a manager can't lock themself out
        $this->actingAs($this->boss)->post("/people/{$this->boss->id}", ['name' => 'Boss', 'phone' => '9000000001']);
        $this->assertTrue($this->boss->fresh()->is_admin && $this->boss->fresh()->active);
    }

    public function test_every_manager_page_and_the_spreadsheet_open(): void
    {
        $site = Site::create(['company_id' => $this->company->id, 'name' => 'Sharma <b>residence</b>', 'area' => 'Ajmer']);
        $task = $this->add($this->neha, '=1+1');
        $task->update(['site_id' => $site->id, 'status' => 'stuck', 'note' => 'Waiting']);
        $this->actingAs($this->boss);
        foreach (['/team', '/week', '/week?w=junk', '/sites', "/sites/$site->id", '/people', "/people/{$this->neha->id}", '/settings', '/me', '/team?d=2026-99-99'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Sharma <b>', false);
        }
        $csv = $this->get('/export?m=2026-12')->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->post('/settings', ['company' => 'Studio', 'report_by' => '18:30', 'off_days' => ['0', '6'], 'quick_tasks' => "A\nB"])->assertSessionHasNoErrors();
        $this->get('/settings')->assertSee('18:30');
    }

    private function seller(): User
    {
        return User::create(['name' => 'Seller', 'phone' => 'superadmin', 'password' => 'Long-pass-1', 'is_super' => true, 'reports' => false]);
    }

    public function test_companies_never_see_each_other(): void
    {
        Storage::fake('local');
        $site = Site::create(['company_id' => $this->company->id, 'name' => 'Secret villa']);
        $task = $this->add($this->neha, 'Secret layout');
        $this->post("/tasks/$task->id", ['title' => 'Secret layout', 'photos' => [UploadedFile::fake()->image('a.jpg', 50, 50)]]);
        $this->post('/my-day/send', ['day' => '2026-12-21', 'note' => 'Secret note']);
        $report = Report::firstOrFail();
        $photo = Photo::firstOrFail();

        Tenant::set(null);
        $other = Company::create(['name' => 'Rival', 'ends_at' => '2027-01-31']);
        $rival = User::create(['company_id' => $other->id, 'name' => 'Rival Boss', 'phone' => '9111111111', 'password' => '482913', 'is_admin' => true, 'reports' => true, 'created_at' => '2026-12-01']);
        $this->actingAs($rival);
        foreach (['/team', '/week', '/sites', '/people', '/my-day', '/settings'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Secret')->assertDontSee('Neha')->assertDontSee('Studio One');
        }
        $this->assertStringNotContainsString('Secret', $this->get('/export?m=2026-12')->streamedContent());
        foreach (["/people/{$this->neha->id}", "/sites/$site->id", "/photos/$photo->id/full"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post("/people/{$this->neha->id}", ['name' => 'Hacked', 'phone' => '9000000002'])->assertNotFound();
        $this->post("/people/{$this->neha->id}/pin")->assertNotFound();
        $this->post("/sites/$site->id", ['name' => 'Hacked'])->assertNotFound();
        $this->post("/tasks/$task->id", ['status' => 'done'])->assertNotFound();
        $this->delete("/tasks/$task->id")->assertNotFound();
        $this->post("/reports/$report->id/seen")->assertNotFound();
        $this->post("/reports/$report->id/comments", ['body' => 'x'])->assertNotFound();
        $this->post('/tasks', ['title' => 'x', 'day' => '2026-12-21', 'user_id' => $this->neha->id])->assertSessionHasErrors('user_id');
        $this->post('/tasks', ['title' => 'x', 'day' => '2026-12-21', 'site_id' => $site->id])->assertSessionHasErrors('site_id');
        $this->assertSame(0, Comment::count());
        // settings of one company leave the other alone
        $this->post('/settings', ['company' => 'Rival', 'report_by' => '17:00', 'quick_tasks' => 'Only rival'])->assertSessionHasNoErrors();
        $this->actingAs($this->boss)->get('/settings')->assertSee('19:00')->assertDontSee('Only rival')->assertSee('Studio One');
    }

    public function test_only_the_seller_manages_companies_and_price(): void
    {
        foreach ([$this->boss, $this->neha] as $user) {
            $this->actingAs($user)->get('/seller')->assertForbidden();
            $this->post('/seller/settings/price', ['price' => 1, 'trial_days' => 90])->assertForbidden();
            $this->post("/seller/companies/{$this->company->id}/extend", ['days' => 900])->assertForbidden();
            $this->post("/seller/companies/{$this->company->id}", ['name' => 'x', 'price' => 0])->assertForbidden();
        }
        $this->actingAs($this->neha)->get('/billing')->assertForbidden();
        // is_super can't be slipped into the people form
        $this->actingAs($this->boss)->post("/people/{$this->neha->id}", ['name' => 'Neha', 'phone' => '9000000002', 'active' => 1, 'is_super' => 1, 'company_id' => 99]);
        $this->assertFalse($this->neha->fresh()->is_super);
        $this->assertSame($this->company->id, $this->neha->fresh()->company_id);

        $this->actingAs($this->seller())->get('/')->assertRedirect('/seller');
        foreach (['/team', '/people', '/my-day', '/export'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/seller/settings/price', ['price' => 1250, 'trial_days' => 10])->assertSessionHasNoErrors();
        $this->post('/seller/settings/business', ['legal_name' => 'Seller Co', 'email' => 'a@b.in', 'address' => 'Ajmer'])->assertSessionHasNoErrors();
        $this->followingRedirects()->post('/seller/companies', ['name' => 'New Studio', 'person' => 'Asha', 'phone' => '9222222222'])->assertSee('PIN is shown only once');
        foreach (['/seller', '/seller?q=asha', '/seller/payments', '/seller/settings', "/seller/companies/{$this->company->id}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('₹1,250');
        $this->get('/pricing')->assertSee('₹15,000')->assertSee('INR');
        foreach (['/contact', '/terms', '/privacy', '/refund-policy'] as $url) {
            $this->get($url)->assertOk()->assertSee('Seller Co');
        }
    }

    public function test_signup_trial_then_lock_then_open_after_payment(): void
    {
        $this->post('/register', ['company' => 'Fresh Studio', 'name' => 'Ravi Jain', 'phone' => '9333333333', 'password' => '123456'])->assertSessionHasErrors('password');
        $this->post('/register', ['company' => 'Fresh Studio', 'name' => 'Ravi Jain', 'phone' => '9333333333', 'password' => '582913'])->assertRedirect('/');
        $this->get('/team')->assertOk();
        $ravi = User::where('phone', '9333333333')->firstOrFail();
        $staff = User::create(['company_id' => $ravi->company_id, 'name' => 'Staff', 'phone' => '9444444444', 'password' => '482913']);
        Carbon::setTestNow('2026-12-29 10:00:00');
        $this->actingAs($ravi)->get('/team')->assertRedirect('/billing');
        $this->actingAs($staff)->get('/my-day')->assertRedirect('/paused');
        $this->get('/paused')->assertSee('Ravi Jain');

        Platform::putCashfree('app', 'secret', 'sandbox');
        Http::fake([
            'sandbox.cashfree.com/pg/orders' => Http::response(['payment_session_id' => 'sess']),
            'sandbox.cashfree.com/pg/orders/*/payments' => Http::response([['payment_status' => 'SUCCESS', 'cf_payment_id' => 77, 'payment_group' => 'upi']]),
            'sandbox.cashfree.com/pg/orders/*' => Http::sequence()->push(['order_status' => 'ACTIVE'])->push(['order_status' => 'PAID', 'order_amount' => 1, 'order_currency' => 'INR'])->whenEmpty(Http::response(['order_status' => 'PAID', 'order_amount' => 1497, 'order_currency' => 'INR'])),
        ]);
        $this->actingAs($ravi->fresh())->post('/billing', ['months' => 2])->assertSessionHasErrors('months');
        $this->post('/billing', ['months' => 3, 'amount' => 1])->assertRedirect();
        $p = Payment::firstOrFail();
        $this->assertSame(1497, $p->amount);
        $this->get("/billing/return?order_id=$p->order_id")->assertSessionHasErrors('months'); // not paid
        $this->get("/billing/return?order_id=$p->order_id"); // paid too little
        $this->assertFalse($ravi->company->fresh()->isOpen());

        $body = json_encode(['data' => ['order' => ['order_id' => $p->order_id]]]);
        $hook = fn ($sig) => $this->call('POST', '/webhooks/cashfree', [], [], [], ['HTTP_X_WEBHOOK_TIMESTAMP' => '1', 'HTTP_X_WEBHOOK_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body);
        $hook('wrong')->assertStatus(401);
        $hook(base64_encode(hash_hmac('sha256', '1'.$body, 'secret', true)))->assertOk();
        $hook(base64_encode(hash_hmac('sha256', '1'.$body, 'secret', true)))->assertOk();
        $this->get("/billing/return?order_id=$p->order_id")->assertSessionHas('ok');
        $this->assertSame('2027-03-29', $ravi->company->fresh()->ends_at->toDateString()); // three months, once
        $this->actingAs($ravi->fresh())->get('/team')->assertOk();
        $this->get("/receipts/$p->order_id")->assertSee('Fresh Studio');
        $this->get('/billing')->assertOk();
        Tenant::set(null);
        $this->actingAs($this->boss)->get("/receipts/$p->order_id")->assertNotFound();
    }

    public function test_seller_logs_in_with_an_id(): void
    {
        $this->artisan('app:seller', ['name' => 'Owner'])->assertSuccessful();
        $seller = User::where('phone', 'superadmin')->firstOrFail();
        $this->assertTrue($seller->is_super && $seller->company_id === null);
        $seller->update(['password' => 'Long-pass-1']);
        $this->get('/seller-login')->assertSee('Login ID');
        $this->post('/login', ['phone' => 'SuperAdmin', 'password' => 'nope'])->assertSessionHasErrors('phone');
        $this->post('/login', ['phone' => 'SuperAdmin', 'password' => 'Long-pass-1'])->assertRedirect('/');
        $this->get('/seller')->assertOk();
    }

    public function test_demo_data_can_be_made_again_and_removed_without_touching_real_companies(): void
    {
        Storage::fake('local');
        $this->add($this->neha, 'Real work');
        Tenant::set(null);
        $real = Company::create(['name' => 'Demo Interiors']); // a real company that happens to have the same name
        $this->artisan('app:demo')->assertSuccessful();
        $this->artisan('app:demo')->assertSuccessful();
        $this->assertSame(4, Company::count());
        $this->assertSame(9, User::where('phone', 'like', '600000000%')->count());
        $this->actingAs(User::where('phone', '6000000001')->first())->get('/team')->assertOk()->assertSee('Stuck, needs you')->assertDontSee('Real work');
        $this->artisan('app:demo', ['--remove' => true])->assertSuccessful();
        $this->assertSame(['Demo Interiors', 'Studio One'], Company::orderBy('name')->pluck('name')->all());
        $this->assertNotNull($real->fresh());
        $this->assertSame(1, Task::count());
        $this->assertSame(0, Photo::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_manager_notifies_the_right_people_only(): void
    {
        $other = Company::create(['name' => 'Rival', 'ends_at' => '2027-01-31']);
        $rival = User::create(['company_id' => $other->id, 'name' => 'Rival', 'phone' => '9111111111', 'password' => '482913']);
        $this->actingAs($this->neha)->post('/alerts', ['to' => 'all', 'body' => 'x'])->assertForbidden();
        $this->post('/my-day/send', ['day' => '2026-12-21', 'note' => 'done']);

        $this->actingAs($this->boss)->post('/alerts', ['to' => 'waiting', 'body' => 'Send your report'])->assertSessionHas('ok');
        $this->assertSame([$this->imran->id], Alert::pluck('user_id')->all());
        $this->post('/alerts', ['to' => 'all', 'body' => 'Meeting now']);
        $this->assertSame(3, Alert::count());
        $this->post('/alerts', ['to' => (string) $rival->id, 'body' => 'x'])->assertSessionHasErrors('to');
        $this->post('/tasks', ['title' => 'Measure doors', 'day' => '2026-12-21', 'user_id' => $this->neha->id]);

        $this->actingAs($this->neha)->get('/alerts/new')->assertJson(['unread' => 2, 'last' => ['title' => 'New task from Boss', 'body' => 'Measure doors']]);
        $this->get('/alerts')->assertOk()->assertSee('Meeting now')->assertDontSee('Send your report');
        $this->get('/alerts/new')->assertJson(['unread' => 0]);
        Tenant::set(null);
        $this->actingAs($rival)->get('/alerts/new')->assertJson(['unread' => 0, 'last' => null]);
    }

    public function test_device_belongs_to_whoever_is_logged_in_and_goes_on_logout(): void
    {
        $sub = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'p256dh' => str_repeat('B', 87), 'auth' => str_repeat('a', 22)];
        $this->actingAs($this->neha);
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://evil.com/fcm.googleapis.com', 'https://fcm.googleapis.com.evil.com/x', 'https://fcm.googleapis.com:8080/x'] as $bad) {
            $this->postJson('/alerts/device', ['endpoint' => $bad] + $sub)->assertUnprocessable();
        }
        $this->postJson('/alerts/device', $sub)->assertOk();
        $this->actingAs($this->imran)->postJson('/alerts/device', $sub)->assertOk();
        $this->assertSame([$this->imran->id], Device::pluck('user_id')->all());
        $this->post('/logout');
        $this->assertSame(0, Device::count());
    }

    public function test_free_price_and_switched_off_company(): void
    {
        $this->company->update(['price' => 0, 'ends_at' => null]);
        $this->actingAs($this->boss)->get('/team')->assertOk();
        $this->get('/billing')->assertSee('nothing to pay');
        $this->company->update(['active' => false]);
        $this->actingAs($this->boss->fresh())->get('/team')->assertRedirect('/login');
    }

    public function test_cashfree_keys_are_checked_and_hidden(): void
    {
        Http::fake(['*' => Http::sequence()->push([], 401)->push([], 404)]);
        $this->actingAs($this->seller());
        $this->post('/seller/settings/gateway', ['env' => 'production', 'app_id' => 'abc', 'secret' => 'top-secret-1'])->assertSessionHasErrors('app_id');
        $this->post('/seller/settings/gateway', ['env' => 'production', 'app_id' => 'abc', 'secret' => 'top-secret-1'])->assertSessionHasNoErrors();
        $this->get('/seller/settings')->assertSee('Connected')->assertDontSee('top-secret-1');
        $this->assertSame('top-secret-1', Platform::cashfree()['secret']);
        $this->assertDatabaseMissing('settings', ['value' => 'top-secret-1']);
    }
}
