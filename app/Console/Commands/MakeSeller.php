<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeSeller extends Command
{
    protected $signature = 'app:seller {name} {login=superadmin : Login ID, 4 to 10 small letters}';

    protected $description = 'Create the super admin (seller) login, or give the seller a new password';

    public function handle(): int
    {
        // Not a mobile number, so the seller can still use their own number inside a company.
        $phone = strtolower($this->argument('login'));
        if (! preg_match('/^[a-z]{4,10}$/', $phone)) {
            $this->error('The login ID needs 4 to 10 letters.');

            return self::FAILURE;
        }
        $user = User::firstOrNew(['phone' => $phone]);
        if ($user->exists && ! $user->is_super) {
            $this->error('This login already belongs to someone in a company.');

            return self::FAILURE;
        }
        $password = Str::password(12, symbols: false);
        $user->fill(['name' => $this->argument('name'), 'password' => $password, 'is_super' => true, 'reports' => false, 'active' => true])->save();
        $this->info("Seller login ready. Open /seller-login  Login ID: $phone  Password: $password  (change it under Me)");

        return self::SUCCESS;
    }
}
