<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'takkenal:admin {nama=admin}';

    protected $description = 'Buat akun admin, atau ganti kata sandinya';

    public function handle(): int
    {
        $nama = $this->argument('nama');
        $sandi = (string) $this->secret('Kata sandi (minimal 12 karakter)');

        if (mb_strlen($sandi) < 12) {
            $this->error('Terlalu pendek.');

            return self::FAILURE;
        }
        if ($sandi !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Tidak sama.');

            return self::FAILURE;
        }

        User::updateOrCreate(['name' => $nama], ['email' => $nama.'@takkenal.invalid', 'password' => $sandi]);
        $this->info("Admin \"$nama\" siap. Masuk di /admin.");

        return self::SUCCESS;
    }
}
