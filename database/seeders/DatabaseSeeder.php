<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Needed everywhere: departments and categories.
        $this->call(ReferenceDataSeeder::class);

        // Development machine and tests only: the seeder checks the environment itself.
        $this->call(DemoSeeder::class);
    }
}
