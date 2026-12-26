<?php

namespace App\Services\Guru;

use App\Models\Pkl;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Helper pemformatan tanggal Indonesia (WIB), ukuran berkas, label jurusan singkat, dan status siklus PKL.
 */
class GuruDateFormatter
{
    private const MONTH_SHORT_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private const MONTH_LONG_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function resolveProgramShort(?string $jurusan): string
    {
        $normalized = strtolower(trim((string) $jurusan));

        $map = [
            'rekayasa perangkat lunak' => 'RPL',
            'rpl' => 'RPL',
            'teknik komputer' => 'TKJ',
            'tkj' => 'TKJ',
            'desain komunikasi visual' => 'DKV',
            'dkv' => 'DKV',
            'ui/ux' => 'UI/UX',
            'uiux' => 'UI/UX',
        ];

        foreach ($map as $needle => $short) {
            if (str_contains($normalized, $needle)) {
                return $short;
            }
        }

        return $jurusan ? strtoupper(Str::limit(trim($jurusan), 10, '')) : '-';
    }

    public function isPklDurationEnded(Pkl $pkl): bool
    {
        if (! $pkl->tanggal_selesai) {
            return true;
        }

        return Carbon::parse($pkl->tanggal_selesai, AbsensiService::TIMEZONE)
            ->endOfDay()
            ->lt(Carbon::now(AbsensiService::TIMEZONE));
    }

    public function formatPklStatusLabel(mixed $statusOrPkl): string
    {
        if (! $statusOrPkl instanceof Pkl) {
            return strtolower(trim((string) $statusOrPkl)) === 'selesai'
                ? 'Selesai'
                : 'Sedang PKL';
        }

        $pkl = $statusOrPkl;
        $rawPklStatus = strtolower(trim((string) $pkl->status));
        $kelulusan = strtolower(trim((string) ($pkl->nilaiAkhir?->kelulusan ?? '')));
        $isApprovedLulus = $pkl->nilaiAkhir?->approved_lulus_by_kaprodi !== null && $kelulusan === 'lulus';

        if (in_array($kelulusan, ['tidak lulus', 'tidak_lulus'], true) || in_array($rawPklStatus, ['gugur', 'dibatalkan'], true)) {
            return 'Tidak Lulus';
        }

        $durationEnded = $this->isPklDurationEnded($pkl);

        if ($isApprovedLulus && $durationEnded) {
            return 'Selesai';
        }

        if ($durationEnded) {
            return 'Menunggu Penilaian';
        }

        return 'Sedang PKL';
    }

    public function formatDateShort(mixed $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $month = self::MONTH_SHORT_ID[$carbon->month] ?? $carbon->format('M');

        return sprintf('%02d %s %s', $carbon->day, $month, $carbon->year);
    }

    public function formatDateLong(mixed $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $month = self::MONTH_LONG_ID[$carbon->month] ?? $carbon->format('F');

        return sprintf('%02d %s %s', $carbon->day, $month, $carbon->year);
    }

    /**
     * @return array{key: string, label: string}
     */
    public function formatMonthYear(mixed $date): array
    {
        if (! $date) {
            return ['key' => '', 'label' => '-'];
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $shortMonth = self::MONTH_SHORT_ID[$carbon->month] ?? $carbon->format('M');
        $longMonth = self::MONTH_LONG_ID[$carbon->month] ?? $carbon->format('F');

        return [
            'key' => sprintf('%s %s', $shortMonth, $carbon->year),
            'label' => sprintf('%s %s', $longMonth, $carbon->year),
        ];
    }

    public function formatDateRangeLong(mixed $start, mixed $end): string
    {
        if (! $start && ! $end) {
            return '-';
        }

        if ($start && $end) {
            return $this->formatDateLong($start) . ' – ' . $this->formatDateLong($end);
        }

        return $start ? $this->formatDateLong($start) : $this->formatDateLong($end);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }

        return $bytes . ' B';
    }
}
