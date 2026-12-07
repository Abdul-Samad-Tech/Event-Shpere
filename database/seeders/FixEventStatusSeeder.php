<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Seeder;

class FixEventStatusSeeder extends Seeder
{
    public function run(): void
    {
        // Update all events to Approved status so they show up in the browse page
        Event::query()->update(['status' => EventStatus::Approved]);
        
        $this->command->info('All events updated to Approved status!');
    }
}