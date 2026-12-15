<?php

namespace App\Support;

use PDO;

/**
 * Database demo berbasis SQLite untuk hosting serverless (Vercel).
 *
 * Snapshot `database/demo.sqlite` dibuat sekali dengan `php artisan byvote:snapshot`.
 * Saat cold start, file disalin ke /tmp (satu-satunya lokasi yang bisa ditulis),
 * lalu semua kolom waktu digeser sejauh (sekarang - waktu snapshot) supaya event demo
 * selalu terlihat "sedang berlangsung" kapan pun situs dibuka.
 */
class DemoDatabase
{
    /** @var array<string, string[]> */
    public const TIME_COLUMNS = [
        'users' => ['created_at', 'updated_at'],
        'products' => ['created_at', 'updated_at'],
        'orders' => ['paid_at', 'created_at', 'updated_at'],
        'vote_credits' => ['expires_at', 'created_at', 'updated_at'],
        'events' => ['start_at', 'end_at', 'announced_at', 'created_at', 'updated_at'],
        'categories' => ['created_at', 'updated_at'],
        'candidates' => ['created_at', 'updated_at'],
        'votes' => ['created_at'],
        'audit_logs' => ['created_at'],
    ];

    public static function prepare(string $snapshot, string $target): void
    {
        if (is_file($target) || ! is_file($snapshot)) {
            return;
        }

        $tmp = $target.'.'.getmypid().'.part';
        copy($snapshot, $tmp);

        $pdo = new PDO('sqlite:'.$tmp);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $seededAt = (int) $pdo->query('SELECT seeded_at FROM demo_meta LIMIT 1')->fetchColumn();
        $offset = max(0, time() - $seededAt);

        if ($offset > 0) {
            $pdo->beginTransaction();
            foreach (self::TIME_COLUMNS as $table => $columns) {
                $sets = implode(', ', array_map(
                    fn ($c) => "{$c} = CASE WHEN {$c} IS NULL THEN NULL ELSE datetime({$c}, '+{$offset} seconds') END",
                    $columns
                ));
                $pdo->exec("UPDATE {$table} SET {$sets}");
            }
            $pdo->exec('UPDATE demo_meta SET seeded_at = '.time());
            $pdo->commit();
        }
        $pdo = null;

        // rename() atomik: request paralel tidak pernah membaca file setengah jadi.
        rename($tmp, $target);
    }
}
