<?php

namespace Tests\Unit;

use App\Support\DemoDatabase;
use PDO;
use PHPUnit\Framework\TestCase;

class DemoDatabaseTest extends TestCase
{
    public function test_snapshot_is_copied_and_dates_are_shifted_to_now(): void
    {
        $snapshot = __DIR__.'/../../database/demo.sqlite';
        $this->assertFileExists($snapshot, 'Jalankan php artisan byvote:snapshot');

        // Simulasikan snapshot yang dibuat 10 hari lalu.
        $old = sys_get_temp_dir().'/byvote-old-'.uniqid().'.sqlite';
        copy($snapshot, $old);
        $pdo = new PDO('sqlite:'.$old);
        $seededAt = (int) $pdo->query('SELECT seeded_at FROM demo_meta')->fetchColumn();
        $pdo->exec('UPDATE demo_meta SET seeded_at = '.($seededAt - 10 * 86400));
        $endBefore = $pdo->query("SELECT end_at FROM events WHERE slug = 'pemilihan-duta-kampus-2026'")->fetchColumn();
        $pdo = null;

        $target = sys_get_temp_dir().'/byvote-target-'.uniqid().'.sqlite';
        DemoDatabase::prepare($old, $target);

        $pdo = new PDO('sqlite:'.$target);
        $endAfter = $pdo->query("SELECT end_at FROM events WHERE slug = 'pemilihan-duta-kampus-2026'")->fetchColumn();
        $diff = strtotime($endAfter) - strtotime($endBefore);

        $this->assertGreaterThanOrEqual(10 * 86400, $diff + (time() - $seededAt) * 0);
        $this->assertLessThan(10 * 86400 + 3600 + (time() - $seededAt), $diff);

        // Target yang sudah ada tidak ditimpa (instance hangat menyimpan datanya).
        $pdo->exec("UPDATE events SET name = 'diubah'");
        DemoDatabase::prepare($old, $target);
        $this->assertSame('diubah', (new PDO('sqlite:'.$target))->query('SELECT name FROM events LIMIT 1')->fetchColumn());

        @unlink($old);
        @unlink($target);
    }
}
