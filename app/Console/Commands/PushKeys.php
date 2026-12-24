<?php

namespace App\Console\Commands;

use App\Support\Notify;
use Illuminate\Console\Command;

class PushKeys extends Command
{
    protected $signature = 'app:push-keys';

    protected $description = 'Make the keys for browser notifications, if there are none yet';

    public function handle(): int
    {
        $this->info(Notify::makeKeys() ? 'Notification keys made.' : 'Notification keys are already there.');

        return self::SUCCESS;
    }
}
