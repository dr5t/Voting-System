<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DatabaseSeeder skipped in production. Create an admin via php artisan campusvote:create-admin.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
