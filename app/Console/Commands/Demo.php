<?php

namespace App\Console\Commands;

use App\Http\Controllers\PersonController;
use App\Support\DemoData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Demo extends Command
{
    protected $signature = 'app:demo {--remove : Delete the demo companies}';

    protected $description = 'Create fresh demo companies for testing, or remove them. Real companies are not touched';

    public function handle(): int
    {
        if ($this->option('remove')) {
            $this->info(DemoData::remove().' demo companies removed.');

            return self::SUCCESS;
        }
        $pin = PersonController::pin();
        DB::transaction(fn () => DemoData::make($pin));
        $this->info("Demo ready. PIN for everyone: $pin");
        $this->line('Admin 6000000001, staff 6000000002 to 6000000007. Expired company: admin 6000000008, staff 6000000009.');

        return self::SUCCESS;
    }
}
