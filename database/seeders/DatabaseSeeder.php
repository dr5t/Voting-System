<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('No default records inserted. Run "php artisan campusvote:create-admin" to create the first administrator.');
    }
}
