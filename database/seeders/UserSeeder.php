<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Password "password" hanya aman dipakai di environment local. Di environment
        // lain (staging/production), generate password acak supaya akun default tidak
        // gampang ditebak — dicetak sekali ke console saat seeding, wajib dicatat & diganti.
        $isLocal = app()->environment('local');

        $adminPassword   = $isLocal ? 'password' : Str::password(16);
        $cashierPassword = $isLocal ? 'password' : Str::password(16);

        User::updateOrCreate(
            ['email' => 'admin@buildpro.test'],
            [
                'name'     => 'Rani Prameswari',
                'password' => Hash::make($adminPassword),
                'role'     => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@buildpro.test'],
            [
                'name'     => 'Surya Andika',
                'password' => Hash::make($cashierPassword),
                'role'     => 'cashier',
            ]
        );

        if (! $isLocal) {
            $this->command?->warn('PENTING: password akun default di-generate acak untuk environment ini.');
            $this->command?->warn("admin@buildpro.test  => {$adminPassword}");
            $this->command?->warn("kasir@buildpro.test  => {$cashierPassword}");
            $this->command?->warn('Catat password ini sekarang dan segera ganti setelah login pertama — tidak akan ditampilkan lagi.');
        }
    }
}
