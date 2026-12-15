<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    /** Format angka gaya Indonesia: 12480 -> 12.480 */
    function angka(int|float $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}

if (! function_exists('angka_ringkas')) {
    /** 1250000 -> 1,2 jt ; 32104 -> 32,1 rb */
    function angka_ringkas(int|float $n): string
    {
        if ($n >= 1_000_000) {
            return rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }
        if ($n >= 10_000) {
            return rtrim(rtrim(number_format($n / 1_000, 1, ',', '.'), '0'), ',').' rb';
        }

        return angka($n);
    }
}
