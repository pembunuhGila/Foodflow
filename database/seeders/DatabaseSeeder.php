<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with core accounts and operational dataset.
     */
    public function run(): void
    {
        $this->call([
            CoreAccountsSeeder::class,
            DemoOperationalDataSeeder::class,
        ]);
    }
}
