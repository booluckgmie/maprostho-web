<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Demo data (accounts with password "password") is for a developer's PC only. It needs an explicit
        // opt-in flag so a copied .env on staging can never create super_admin@demo.test.
        if (! config('app.seed_demo_data') || app()->isProduction()) {
            return;
        }

        $this->call(DemoSeeder::class);
    }
}
