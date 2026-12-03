<?php

namespace App\Support;

use App\Models\AuditLog;

/** Ubah entri audit log menjadi kalimat yang mudah dibaca admin. */
class AuditText
{
    public const LABELS = [
        'auth' => 'Masuk',
        'order' => 'Transaksi',
        'vote' => 'Vote',
        'bonus' => 'Bonus',
        'moderation' => 'Moderasi',
        'user' => 'Akun',
        'conversion' => 'Konversi',
        'event' => 'Event',
    ];

    public static function describe(AuditLog $log): string
    {
        $p = $log->payload ?? [];

        return match ($log->action) {
            'auth.login' => ! empty($p['new']) ? 'Akun baru mendaftar' : 'Masuk dengan OTP',
            'auth.otp_failed' => 'OTP salah untuk nomor …'.($p['msisdn_tail'] ?? ''),
            'bonus.welcome' => 'Bonus sambutan +'.($p['votes'] ?? 2).' suara',
            'order.paid' => 'Pembayaran '.($p['product'] ?? '').' · +'.($p['votes'] ?? 0).' suara',
            'vote.cast' => 'Memberi '.($p['amount'] ?? 0).' suara ke kandidat #'.($p['candidate_id'] ?? ''),
            'moderation.hide' => 'Pesan dukungan #'.($p['vote_id'] ?? '').' disembunyikan',
            'moderation.show' => 'Pesan dukungan #'.($p['vote_id'] ?? '').' ditampilkan lagi',
            'user.block' => 'Akun #'.($p['user_id'] ?? '').' dibekukan',
            'user.unblock' => 'Akun #'.($p['user_id'] ?? '').' dipulihkan',
            'conversion.update' => 'Konversi “'.($p['product'] ?? '').'” dari '.($p['from'] ?? '').' jadi '.($p['to'] ?? '').' suara'.(isset($p['active']) && ! $p['active'] ? ' (nonaktif)' : ''),
            'conversion.create' => 'Produk baru “'.($p['product'] ?? '').'” dengan '.($p['to'] ?? '').' suara',
            'conversion.edit' => 'Produk “'.($p['product'] ?? '').'” diubah',
            'conversion.delete' => 'Produk “'.($p['product'] ?? '').'” dihapus',
            'event.create' => 'Event baru “'.($p['event'] ?? '').'” dibuat',
            'event.edit' => 'Event “'.($p['event'] ?? '').'” diubah',
            'event.delete' => 'Event “'.($p['event'] ?? '').'” dihapus',
            'event.publish' => 'Event “'.($p['event'] ?? '').'” ditayangkan',
            'event.unpublish' => 'Event “'.($p['event'] ?? '').'” disembunyikan',
            default => $log->action,
        };
    }

    public static function tone(string $action): string
    {
        return match (true) {
            str_starts_with($action, 'auth.otp_failed'), $action === 'user.block', $action === 'moderation.hide' => 'bg-pink-50 text-pink-deep',
            str_starts_with($action, 'order'), str_starts_with($action, 'bonus') => 'bg-success-50 text-success',
            str_starts_with($action, 'conversion'), str_starts_with($action, 'event') => 'bg-yellow-50 text-navy',
            default => 'bg-blue-50 text-blue-deep',
        };
    }
}
