<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            EssentialDataSeeder::class,
            SampleEventsSeeder::class,
            DummyEventMediaSeeder::class,
            SampleDataSeeder::class,
        ]);
    }
}
