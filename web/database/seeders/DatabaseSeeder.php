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

        // Demo data is for LOCAL development only. Never seed fake people into production.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(DemoSeeder::class);
    }
}
