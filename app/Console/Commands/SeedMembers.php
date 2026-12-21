<?php

namespace App\Console\Commands;

use Database\Seeders\MemberSeeder;
use Illuminate\Console\Command;

class SeedMembers extends Command
{
    protected $signature = 'kakak:seed-members {--reset-passwords : Reset semua password anggota dari environment}';

    protected $description = 'Seed akun anggota tanpa menimpa password yang sudah diganti';

    public function handle(): int
    {
        (new MemberSeeder)->run((bool) $this->option('reset-passwords'));
        $this->info('Akun anggota sudah diproses.');

        return self::SUCCESS;
    }
}
