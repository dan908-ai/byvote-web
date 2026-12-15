<?php

namespace App\Services;

/** Penyaring kata kasar sederhana untuk pesan dukungan (PRD 3.4 #7). */
class ProfanityFilter
{
    private const WORDS = [
        'anjing', 'anjir', 'bangsat', 'babi', 'goblok', 'tolol', 'kontol', 'memek', 'ngentot',
        'bajingan', 'brengsek', 'kampret', 'tai', 'asu', 'jancok', 'jancuk', 'fuck', 'shit', 'bitch',
    ];

    public function clean(string $text): string
    {
        $pattern = '/\b('.implode('|', array_map('preg_quote', self::WORDS)).')\b/iu';

        return preg_replace_callback($pattern, fn ($m) => mb_substr($m[0], 0, 1).str_repeat('*', mb_strlen($m[0]) - 1), $text);
    }

    public function hasProfanity(string $text): bool
    {
        return $this->clean($text) !== $text;
    }
}
