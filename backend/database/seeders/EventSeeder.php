<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $panitia = User::where('role', User::ROLE_PANITIA)->first();
        $now = now()->startOfHour();

        $events = [
            [
                'slug' => 'pemilihan-duta-kampus-2026',
                'name' => 'Pemilihan Duta Kampus 2026',
                'organizer' => 'BEM Universitas Nusantara',
                'location' => 'Bandung',
                'theme' => 'blue',
                'owner_id' => $panitia?->id,
                'start_at' => $now->copy()->subDays(2),
                'end_at' => $now->copy()->addDays(17)->setTime(21, 0),
                'description' => 'Ajang tahunan untuk memilih Duta Kampus yang akan mewakili Universitas Nusantara di kegiatan kemahasiswaan dan sosial selama satu tahun. Juri menilai wawasan dan public speaking; suara pendukung menentukan kategori Duta Favorit.',
                'rules' => "Hasil vote menentukan kategori Duta Favorit (100%).\nMaksimal 500 suara per akun per kategori per hari.\nSuara yang sudah diberikan tidak bisa ditarik kembali.",
                'categories' => [
                    'Duta Putri' => [
                        ['Nadia Putri', 'Fakultas Hukum', 'p01.webp'],
                        ['Rani Saputri', 'Fakultas Teknik', 'p02.webp'],
                        ['Ayu Lestari', 'Fakultas Ekonomi', 'p04.webp'],
                        ['Salsa Amelia', 'Fakultas Kedokteran', 'p06.webp'],
                        ['Dinda Maharani', 'Fakultas Ilmu Komputer', 'p03.webp'],
                        ['Citra Ananda', 'Fakultas Psikologi', 'p16.webp'],
                    ],
                    'Duta Putra' => [
                        ['Bima Saputra', 'Fakultas Pertanian', 'p07.webp'],
                        ['Fikri Ramadhan', 'Fakultas Ilmu Komputer', 'p08.webp'],
                        ['Yoga Pratama', 'Fakultas Teknik', 'p09.webp'],
                        ['Arief Nugraha', 'Fakultas Ekonomi', 'p10.webp'],
                        ['Damar Wicaksono', 'Fakultas Seni Rupa', 'p12.webp'],
                        ['Kevin Hartono', 'Fakultas Hukum', 'p14.webp'],
                    ],
                    'Duta Favorit' => [
                        ['Nadia Putri', 'Fakultas Hukum', 'p01.webp'],
                        ['Fikri Ramadhan', 'Fakultas Ilmu Komputer', 'p08.webp'],
                        ['Salsa Amelia', 'Fakultas Kedokteran', 'p06.webp'],
                        ['Damar Wicaksono', 'Fakultas Seni Rupa', 'p12.webp'],
                    ],
                ],
            ],
            [
                'slug' => 'lomba-paskibra-antar-sma',
                'name' => 'Lomba Paskibra Antar SMA',
                'organizer' => 'Forum OSIS Jawa Barat',
                'location' => 'Bandung',
                'theme' => 'blue',
                'owner_id' => $panitia?->id,
                'start_at' => $now->copy()->subDays(4),
                'end_at' => $now->copy()->addDays(6)->setTime(20, 0),
                'description' => 'Kompetisi baris-berbaris dan formasi antar SMA se-Jawa Barat. Dukung tim sekolahmu untuk penghargaan Tim Favorit pilihan penonton.',
                'rules' => "Hasil vote menentukan penghargaan Tim Favorit.\nJuara umum tetap ditentukan dewan juri.\nMaksimal 500 suara per akun per kategori per hari.",
                'categories' => [
                    'Tim Favorit SMA' => [
                        ['Tim Garuda', 'SMAN 3 Bandung', null],
                        ['Tim Elang', 'SMAN 5 Cimahi', null],
                        ['Tim Rajawali', 'SMA Pasundan 1', null],
                        ['Tim Merpati', 'SMAN 1 Sumedang', null],
                        ['Tim Kasuari', 'SMAN 2 Garut', null],
                        ['Tim Cendrawasih', 'SMAN 1 Lembang', 'g01.webp'],
                    ],
                    'Tim Favorit SMP' => [
                        ['Tim Banteng', 'SMPN 2 Bandung', null],
                        ['Tim Harimau', 'SMPN 7 Bandung', null],
                        ['Tim Badak', 'SMP Taruna Bakti', null],
                        ['Tim Komodo', 'SMPN 1 Cimahi', null],
                    ],
                ],
            ],
            [
                'slug' => 'festival-band-pelajar',
                'name' => 'Festival Band Pelajar',
                'organizer' => 'Komunitas Musik Kota Kembang',
                'location' => 'Bandung',
                'theme' => 'pink',
                'owner_id' => $panitia?->id,
                'start_at' => $now->copy()->addDays(33)->setTime(10, 0),
                'end_at' => $now->copy()->addDays(47)->setTime(21, 0),
                'description' => 'Panggung untuk band pelajar se-Bandung Raya. Voting dibuka saat babak final dimulai.',
                'rules' => "Hasil vote menentukan Band Favorit Penonton.\nMaksimal 500 suara per akun per kategori per hari.",
                'categories' => [
                    'Band Favorit' => [
                        ['Senja Kala', 'SMAN 8 Bandung', null],
                        ['Nada Pagi', 'SMA Santa Angela', null],
                        ['Rimba Raya', 'SMKN 4 Bandung', null],
                        ['Kopi Susu', 'SMAN 20 Bandung', null],
                    ],
                ],
            ],
            [
                'slug' => 'pedagang-pasar-favorit-2026',
                'name' => 'Apresiasi Pedagang Pasar Favorit',
                'organizer' => 'Paguyuban Pasar Rakyat',
                'location' => 'Yogyakarta',
                'theme' => 'navy',
                'owner_id' => $panitia?->id,
                'start_at' => $now->copy()->subDays(40),
                'end_at' => $now->copy()->subDays(10)->setTime(20, 0),
                'announced_at' => $now->copy()->subDays(8),
                'description' => 'Warga memilih pedagang pasar yang paling ramah dan jujur. Pemenang mendapat renovasi kios dan pelatihan usaha.',
                'rules' => "Hasil vote 100% menentukan pemenang.\nVoting sudah ditutup dan hasil final sudah dikunci.",
                'categories' => [
                    'Pedagang Favorit' => [
                        ['Pak Wayan', 'Los Bumbu', 'p11.webp'],
                        ['Bu Ketut', 'Los Sayur', 'p13.webp'],
                        ['Mbah Sumi', 'Los Jamu', 'p15.webp'],
                        ['Pak Darto & Pak Slamet', 'Los Beras', 'g02.webp'],
                        ['Bu Ijah & Bu Tini', 'Los Buah', 'g03.webp'],
                    ],
                ],
            ],
        ];

        foreach ($events as $data) {
            $categories = $data['categories'];
            unset($data['categories']);

            $event = Event::updateOrCreate(['slug' => $data['slug']], $data);

            $sort = 0;
            foreach ($categories as $catName => $candidates) {
                $category = $event->categories()->updateOrCreate(
                    ['slug' => Str::slug($catName)],
                    ['name' => $catName, 'sort' => $sort++]
                );

                foreach ($candidates as $i => [$name, $origin, $photo]) {
                    $category->candidates()->updateOrCreate(['number' => $i + 1], [
                        'name' => $name,
                        'origin' => $origin,
                        'photo' => $photo,
                        'bio' => "{$name} dari {$origin}. Aktif di kegiatan sosial dan komunitas, ingin membawa semangat positif lewat ajang {$event->name}.",
                    ]);
                }
            }
        }
    }
}
