<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // Demo accounts exist ONLY on a developer laptop (APP_ENV=local).
        if (app()->environment('local')) {
            $this->call(DevelopmentUserSeeder::class);
        }
    }
}
