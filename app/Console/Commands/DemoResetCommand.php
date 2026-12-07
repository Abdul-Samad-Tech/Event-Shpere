<?php

namespace App\Console\Commands;

use App\Constants\DemoConstant;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = DemoConstant::COMMAND.' {--force : Replace demo rows even when the app environment is production}';

    protected $description = 'Replace demo events, people, registrations, check-ins, and feedback. Other records stay.';

    public function handle(): int
    {
        if ($this->laravel->environment('production') && ! $this->option('force')) {
            $this->components->error('Demo reset is blocked in production. Pass --force only on a disposable database.');

            return self::FAILURE;
        }

        $this->call('db:seed', [
            '--class' => DemoSeeder::class,
            '--force' => true,
        ]);

        $this->components->info('Demo screens are filled again. Demo accounts use the password "'.DemoConstant::PASSWORD.'".');

        return self::SUCCESS;
    }
}
