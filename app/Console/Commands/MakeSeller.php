<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeSeller extends Command
{
    protected $signature = 'app:seller {name} {phone}';

    protected $description = 'Create the super admin (seller) login, or give the seller a new password';

    public function handle(): int
    {
        $phone = User::cleanPhone($this->argument('phone'));
        if (! preg_match('/^[6-9]\d{9}$/', $phone)) {
            $this->error('Give a 10-digit mobile number.');

            return self::FAILURE;
        }
        $user = User::firstOrNew(['phone' => $phone]);
        if ($user->exists && ! $user->is_super) {
            $this->error('This number already belongs to someone in a company.');

            return self::FAILURE;
        }
        $password = Str::password(12, symbols: false);
        $user->fill(['name' => $this->argument('name'), 'password' => $password, 'is_super' => true, 'reports' => false, 'active' => true])->save();
        $this->info("Seller login ready. Mobile: $phone  Password: $password  (change it under Me)");

        return self::SUCCESS;
    }
}
