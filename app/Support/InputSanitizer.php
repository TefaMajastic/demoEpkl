<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Helper terpusat untuk sanitasi input, normalisasi format sekolah (kelas/NIS/telepon),
 * deteksi kemiripan nama (fuzzy guard anti-duplikat), serta validasi koordinat & jam kerja.
 */
class InputSanitizer
{
    private const GRADE_NUMBER_MAP = [
        '10' => 'X',
        '11' => 'XI',
        '12' => 'XII',
        '13' => 'XIII',
    ];

    /**
     * Menghapus karakter spasi tak terlihat (NBSP/ZWSP) dan merapikan spasi ganda.
     */
    public static function cleanWhitespace(mixed $value): string
    {
        $str = (string) ($value ?? '');
        $str = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}\s]+/u', ' ', $str) ?? $str;

        return trim($str);
    }

    /**
     * Menormalkan nomor telepon dengan menjaga karakter baca standar (+, -, spasi) agar format tampilan tetap rapi.
     */
    public static function cleanPhone(mixed $value): ?string
    {
        $cleaned = self::cleanWhitespace($value);

        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * Mengecek apakah sel angka Excel berubah menjadi notasi ilmiah (mis. '1.0242E+8').
     */
    public static function isScientificNotation(mixed $value): bool
    {
        $str = self::cleanWhitespace($value);

        return $str !== '' && preg_match('/^\d+(?:[.,]\d+)?e[+\-]?\d+$/i', $str) === 1;
    }

    /**
     * Membersihkan input NIS dari spasi dalam angka atau akhiran desimal Excel (.0 / .00).
     */
    public static function cleanNis(mixed $value): string
    {
        $str = self::cleanWhitespace($value);
        if ($str === '') {
            return '';
        }

        if (preg_match('/^[0-9\s]+(?:\.0+)?$/', $str) === 1) {
            $str = preg_replace('/\s+/', '', $str) ?? $str;
        }

        if (preg_match('/^\d+\.0+$/', $str) === 1) {
            $str = (string) (int) (float) $str;
        }

        return $str;
    }

    /**
     * Menormalisasi format nama kelas SMK:
     * - 'Xll RPL 3' -> 'XII RPL 3'
     * - '12 rpl 1'  -> 'XII RPL 1'
     * - 'xi tkj 2'  -> 'XI TKJ 2'
     */
    public static function normalizeKelas(mixed $value, array $knownCodes = []): string
    {
        $str = self::cleanWhitespace($value);
        if ($str === '') {
            return '';
        }

        // Tangani typo umum huruf 'l' kecil menggantikan angka Romawi 'I' (Xll -> XII, Xl -> XI)
        $str = preg_replace('/^xll(?=\s|$)/i', 'XII', $str) ?? $str;
        $str = preg_replace('/^xl(?=\s+[a-z])/i', 'XI', $str) ?? $str;

        $parts = preg_split('/\s+/', $str) ?: [];
        if ($parts === []) {
            return $str;
        }

        $first = $parts[0];
        if (isset(self::GRADE_NUMBER_MAP[$first])) {
            $parts[0] = self::GRADE_NUMBER_MAP[$first];
        } elseif (in_array(strtoupper($first), ['X', 'XI', 'XII', 'XIII'], true)) {
            $parts[0] = strtoupper($first);
        }

        $upperCodes = array_map(static fn (string $c): string => strtoupper(trim($c)), $knownCodes);
        foreach ($parts as $idx => $token) {
            if ($idx === 0) {
                continue;
            }
            $upper = strtoupper($token);
            if (in_array($upper, $upperCodes, true) || preg_match('/^[a-z]{2,5}$/i', $token) === 1) {
                $parts[$idx] = $upper;
            }
        }

        return implode(' ', $parts);
    }

    /**
     * Kunci pembanding bebas huruf besar/kecil, tanda baca titik/koma, dan spasi ganda.
     */
    public static function normalizeMasterKey(?string $name): string
    {
        $clean = self::cleanWhitespace($name);
        if ($clean === '') {
            return '';
        }

        $clean = mb_strtolower($clean);
        $clean = str_replace(['.', ','], ' ', $clean);

        return preg_replace('/\s+/u', ' ', trim($clean)) ?? '';
    }

    /**
     * Mencari entri master terdekat jika teks belum cocok persis agar Admin mendapat peringatan potensi typo/duplikat.
     *
     * @param  array<string, string>  $masterByKey  peta `[normalized_key => original_display_name]`
     * @return array{match: string, percent: int}|null
     */
    public static function findClosestMasterMatch(string $candidate, array $masterByKey, float $minPercent = 82.0): ?array
    {
        $candidateKey = self::stripCommonOrgAffixes(self::normalizeMasterKey($candidate));
        if (mb_strlen($candidateKey) < 4) {
            return null;
        }

        if (isset($masterByKey[self::normalizeMasterKey($candidate)])) {
            return null;
        }

        $bestMatch = null;
        $bestPercent = 0.0;

        foreach ($masterByKey as $key => $displayName) {
            $targetKey = self::stripCommonOrgAffixes($key);
            if ($targetKey === '') {
                continue;
            }

            if ($targetKey === $candidateKey) {
                return ['match' => $displayName, 'percent' => 100];
            }

            similar_text($candidateKey, $targetKey, $pct);
            $lenDiff = abs(mb_strlen($candidateKey) - mb_strlen($targetKey));

            // Hindari false-positive saat satu nama jauh lebih panjang kecuali skornya sangat tinggi
            $threshold = $lenDiff <= 4 ? $minPercent : max($minPercent, 88.0);
            if ($pct >= $threshold && $pct > $bestPercent) {
                $bestPercent = $pct;
                $bestMatch = $displayName;
            }
        }

        return $bestMatch !== null
            ? ['match' => $bestMatch, 'percent' => (int) round($bestPercent)]
            : null;
    }

    public static function isZeroCoordinate(mixed $lat, mixed $lng): bool
    {
        return is_numeric($lat)
            && is_numeric($lng)
            && abs((float) $lat) < 0.0001
            && abs((float) $lng) < 0.0001;
    }

    /**
     * Memastikan koordinat GPS bukan titik nol samudra (0, 0) saat keduanya terisi.
     */
    public static function assertNonZeroCoordinates(mixed $lat, mixed $lng, string $field = 'latitude'): void
    {
        if (self::isZeroCoordinate($lat, $lng)) {
            throw ValidationException::withMessages([
                $field => 'Koordinat GPS tidak boleh tepat (0, 0). Pastikan mengambil titik lokasi sebenarnya.',
            ]);
        }
    }

    /**
     * Memastikan jam pulang lebih akhir daripada jam masuk apabila keduanya diisi.
     */
    public static function assertValidWorkHours(?string $jamMasuk, ?string $jamPulang, string $field = 'jam_pulang'): void
    {
        if ($jamMasuk !== null && $jamMasuk !== '' && $jamPulang !== null && $jamPulang !== '' && $jamPulang <= $jamMasuk) {
            throw ValidationException::withMessages([
                $field => 'Jam pulang harus lebih akhir daripada jam masuk.',
            ]);
        }
    }

    private static function stripCommonOrgAffixes(string $key): string
    {
        return preg_replace('/^(pt|cv|ud|yayasan|smk|smkn)\s+/u', '', trim($key)) ?? trim($key);
    }
}
