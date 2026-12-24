<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DemoData;
use App\Support\Platform;
use Illuminate\Database\Seeder;

/** Seller login, business details and demo companies for a developer's machine. Never runs on the live site. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('This is only for local use. For demo companies run: php artisan app:demo');

            return;
        }
        User::create(['name' => 'Demo Seller', 'phone' => 'superadmin', 'password' => '123456', 'is_super' => true, 'reports' => false]);
        Platform::put('legal_name', 'Demo Software');
        Platform::put('email', 'help@example.com');
        Platform::put('address', '12 Demo Road, Ajmer, Rajasthan 305001');
        DemoData::make('123456', '900000000');
    }
}
