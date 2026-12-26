<?php

namespace Tests\Unit;

use App\Support\InputSanitizer;
use Tests\TestCase;

class InputSanitizerTest extends TestCase
{
    public function test_normalizes_kelas_nis_and_detects_scientific_notation(): void
    {
        $this->assertSame('XII RPL 1', InputSanitizer::normalizeKelas('12 rpl 1', ['RPL', 'TKJ']));
        $this->assertSame('XI TKJ 2', InputSanitizer::normalizeKelas('11 tkj 2', ['RPL', 'TKJ']));
        $this->assertSame('XII RPL 3', InputSanitizer::normalizeKelas("Xll\u{00A0}rpl 3", ['RPL']));
        $this->assertSame('102421001', InputSanitizer::cleanNis(' 1024 21001.0 '));
        $this->assertTrue(InputSanitizer::isScientificNotation('1.0242E+8'));
        $this->assertFalse(InputSanitizer::isScientificNotation('102421001'));
    }

    public function test_fuzzy_matcher_flags_near_typos_without_false_positives(): void
    {
        $companies = [
            'pt majastic studio' => 'PT. Majastic Studio',
            'cv karya mandiri' => 'CV. Karya Mandiri',
        ];

        $hit = InputSanitizer::findClosestMasterMatch('PT Majestic Studio', $companies);
        $this->assertNotNull($hit);
        $this->assertSame('PT. Majastic Studio', $hit['match']);

        $exact = InputSanitizer::findClosestMasterMatch('PT Majastic Studio', $companies);
        $this->assertNull($exact);

        $unrelated = InputSanitizer::findClosestMasterMatch('Bank Rakyat Indonesia', $companies);
        $this->assertNull($unrelated);
    }

    public function test_zero_coordinate_detection(): void
    {
        $this->assertTrue(InputSanitizer::isZeroCoordinate(0, 0));
        $this->assertTrue(InputSanitizer::isZeroCoordinate('0.0', '0.00'));
        $this->assertFalse(InputSanitizer::isZeroCoordinate(-6.8364, 108.2278));
    }
}
