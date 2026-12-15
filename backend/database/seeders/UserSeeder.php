<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Akun demo. Masuk dengan nomor ini; kode OTP tampil di layar (mode prototipe). */
    public const DEMO = [
        ['6281100000001', 'Admin by.vote', User::ROLE_ADMIN, 'p14.webp'],
        ['6281100000002', 'BEM Univ. Nusantara', User::ROLE_PANITIA, 'p10.webp'],
        ['6281234560001', 'Raka Pratama', User::ROLE_USER, 'p08.webp'],
        ['6281234560002', 'Bu Sari', User::ROLE_USER, 'p13.webp'],
        ['6281234560003', 'Dimas A.', User::ROLE_USER, 'p09.webp'],
    ];

    private const SUPPORTERS = [
        'Fajar', 'Putri W.', 'Bayu', 'Intan', 'Rizky', 'Nabila', 'Galih', 'Sinta', 'Hendra', 'Maya',
        'Yusuf', 'Laras', 'Andi', 'Tari', 'Ilham', 'Wulan', 'Reza', 'Dewi K.', 'Arga', 'Nisa',
    ];

    public function run(): void
    {
        foreach (self::DEMO as [$msisdn, $name, $role, $avatar]) {
            $u = User::updateOrCreate(['msisdn' => $msisdn], ['name' => $name, 'avatar' => $avatar]);
            $u->forceFill(['role' => $role, 'welcome_bonus_claimed' => true])->save();
        }

        foreach (self::SUPPORTERS as $i => $name) {
            $u = User::updateOrCreate(
                ['msisdn' => '62813000000'.str_pad((string) ($i + 10), 2, '0', STR_PAD_LEFT)],
                ['name' => $name, 'hide_name' => $i % 7 === 3]
            );
            $u->forceFill(['welcome_bonus_claimed' => true])->save();
        }
    }
}
