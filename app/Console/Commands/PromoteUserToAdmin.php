<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteUserToAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Email akun warga yang akan diberi akses admin}';

    protected $description = 'Promosikan akun warga yang sudah terdaftar menjadi admin.';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info('Akun tersebut sudah memiliki akses admin.');

            return self::SUCCESS;
        }

        $user->role = 'admin';
        $user->save();

        $this->info('Akses admin berhasil diberikan kepada '.$user->email.'.');

        return self::SUCCESS;
    }
}
