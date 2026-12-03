<?php

namespace Tests\Unit;

use App\Services\OtpService;
use App\Services\ProfanityFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_rupiah_and_angka_formatting(): void
    {
        $this->assertSame('Rp 75.000', rupiah(75000));
        $this->assertSame('12.480', angka(12480));
        $this->assertSame('1,2 jt', angka_ringkas(1_240_000));
        $this->assertSame('32,1 rb', angka_ringkas(32_104));
        $this->assertSame('9.210', angka_ringkas(9210));
    }

    #[DataProvider('numbers')]
    public function test_msisdn_normalization(string $input, ?string $expected): void
    {
        $this->assertSame($expected, OtpService::normalize($input));
    }

    public static function numbers(): array
    {
        return [
            'lokal 08' => ['0851 2345 6789', '6285123456789'],
            'internasional' => ['+62 812-3456-0001', '6281234560001'],
            'tanpa nol' => ['81234560001', '6281234560001'],
            'terlalu pendek' => ['0812', null],
            'bukan seluler' => ['022 1234567', null],
            'huruf' => ['halo', null],
        ];
    }

    public function test_profanity_filter_masks_bad_words_only(): void
    {
        $f = new ProfanityFilter;
        $this->assertSame('Semangat terus!', $f->clean('Semangat terus!'));
        $this->assertSame('dasar b******', $f->clean('dasar bangsat'));
        $this->assertTrue($f->hasProfanity('GOBLOK'));
        $this->assertFalse($f->hasProfanity('taiwan')); // tidak menyensor potongan kata
    }
}
