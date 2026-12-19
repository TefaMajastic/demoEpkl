<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\File;
use App\Models\Pkl;
use App\Services\AbsensiService;
use App\Services\GuruBimbinganService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class AbsensiController
 *
 * Mengelola pemantauan presensi harian, verifikasi/approval pengajuan Izin & Sakit
 * (UC-ABS-05), serta penandaan dan pembatalan Alpa manual oleh Guru Pembimbing.
 */
class AbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly GuruBimbinganService $bimbinganService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $guru = $this->absensiService->resolveCurrentGuru($user);
        $initialTab = $request->query('tab') === 'izin' ? 'izin' : 'rekap';

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return Inertia::render('Guru/Presensi/Index', [
                'initialTab' => $initialTab,
                'presensiItems' => [],
                'presensiStats' => [
                    ['label' => 'Masuk', 'value' => 0],
                    ['label' => 'Izin', 'value' => 0],
                    ['label' => 'Sakit', 'value' => 0],
                    ['label' => 'Alpa', 'value' => 0],
                ],
                'izinItems' => [],
                'bimbinganStudents' => [],
            ]);
        }

        $visiblePkls = $this->bimbinganService->getVisiblePklsForUser($guru, $user);

        // Hanya siswa bimbingan guru itu sendiri yang boleh ditandai Alpa manual.
        $bimbinganStudents = $visiblePkls
            ->filter(fn (Pkl $pkl) => $guru && (int) $pkl->id_guru === (int) $guru->id_guru)
            ->map(function (Pkl $pkl) {
                $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
                $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

                return [
                    'id_pkl' => $pkl->id_pkl,
                    'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                    'nis' => $siswa?->nis ?? '-',
                    'kelas' => $siswa?->kelas_siswa ?? '-',
                    'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                ];
            })->values()->all();

        $visiblePklIds = $visiblePkls->pluck('id_pkl')->filter()->values();

        $records = $visiblePklIds->isEmpty()
            ? collect()
            : Absensi::with([
                'files',
                'pkl.guru',
                'pkl.pengajuanPerusahaan.prapkl.siswa',
                'pkl.pengajuanPerusahaan.perusahaan',
            ])
                ->whereIn('id_pkl', $visiblePklIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('id_absensi')
                ->get();

        $presensiItems = $records->map(function (Absensi $item) use ($guru) {
            $siswa = $item->pkl?->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $item->pkl?->pengajuanPerusahaan?->perusahaan;
            $tgl = $item->tanggal ? Carbon::parse($item->tanggal) : null;
            $canManage = $guru !== null && (int) $item->pkl?->id_guru === (int) $guru->id_guru;
            $statusNorm = strtolower(trim((string) ($item->status ?? 'Masuk')));
            $statusLabel = match ($statusNorm) {
                'izin' => 'Izin',
                'sakit' => 'Sakit',
                'alpa' => 'Alpa',
                default => 'Masuk',
            };

            return [
                'id' => $item->id_absensi,
                'id_pkl' => $item->id_pkl,
                'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'namaGuruPembimbing' => $item->pkl?->guru?->nama_guru ?? '-',
                'canManage' => $canManage,
                'tanggal' => $tgl ? $tgl->locale('id')->translatedFormat('d M Y') : '-',
                'tanggalIso' => $tgl ? $tgl->toDateString() : '',
                'tanggalLengkap' => $tgl ? $tgl->locale('id')->translatedFormat('d F Y') : '-',
                'datang' => $item->jam_datang ? substr($item->jam_datang, 0, 5) : '—',
                'pulang' => $item->jam_pulang ? substr($item->jam_pulang, 0, 5) : '—',
                'status' => $statusLabel,
                'statusApproval' => $item->status_approval_izin_sakit,
                'keterangan' => $item->keterangan,
                'isManualAlpa' => $canManage && $statusNorm === 'alpa' && $item->status_approval_izin_sakit === null,
            ];
        })->values()->all();

        $countStatus = fn (string $target): int => $records
            ->filter(fn (Absensi $r) => strtolower(trim((string) $r->status)) === strtolower($target))
            ->count();
        $presensiStats = [
            ['label' => 'Masuk', 'value' => $countStatus('Masuk')],
            ['label' => 'Izin', 'value' => $countStatus('Izin')],
            ['label' => 'Sakit', 'value' => $countStatus('Sakit')],
            ['label' => 'Alpa', 'value' => $countStatus('Alpa')],
        ];

        $izinItems = $this->absensiService->groupIzinRequests($records, $guru);

        return Inertia::render('Guru/Presensi/Index', [
            'initialTab' => $initialTab,
            'presensiItems' => $presensiItems,
            'presensiStats' => $presensiStats,
            'izinItems' => $izinItems,
            'bimbinganStudents' => $bimbinganStudents,
        ]);
    }

    public function show(int|string $id): Response
    {
        if (!is_numeric($id)) {
            abort(404, 'Data presensi tidak ditemukan.');
        }

        $user = Auth::user();
        $guru = $this->absensiService->resolveCurrentGuru($user);
        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            abort(403, 'Profil guru tidak ditemukan.');
        }

        $absensi = Absensi::with([
            'files',
            'pkl.guru',
            'pkl.pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pkl.pengajuanPerusahaan.perusahaan',
        ])->find((int) $id);

        if (!$absensi) {
            abort(404, 'Data presensi tidak ditemukan.');
        }

        if (!$absensi->pkl || !$this->bimbinganService->canAccessPkl($guru, $user, $absensi->pkl, false)) {
            abort(403, 'Akses ditolak. Siswa bukan dalam bimbingan atau jurusan Anda.');
        }

        $siswa = $absensi->pkl?->pengajuanPerusahaan?->prapkl?->siswa;
        $perusahaan = $absensi->pkl?->pengajuanPerusahaan?->perusahaan;
        $tgl = $absensi->tanggal ? Carbon::parse($absensi->tanggal) : null;

        $split = $this->absensiService->splitAbsensiFiles($absensi->files);
        $fotoDatangUrl = $this->absensiService->resolveFileUrl($split['foto_datang']);
        $fotoPulangUrl = $this->absensiService->resolveFileUrl($split['foto_pulang']);
        $dokumenIzin = $split['surat_izin']->map(function (File $file) {
            $ext = strtolower(pathinfo((string) $file->ori_name, PATHINFO_EXTENSION));

            return [
                'id_file' => $file->id_file,
                'ori_name' => $file->ori_name,
                'is_pdf' => $ext === 'pdf' || $file->mime_type === 'application/pdf',
                'url' => $this->absensiService->resolveFileUrl($file),
            ];
        })->values()->all();

        $koordinatDatang = ($absensi->latitude_datang !== null && $absensi->longitude_datang !== null)
            ? "{$absensi->latitude_datang}, {$absensi->longitude_datang}"
            : null;
        $koordinatPulang = ($absensi->latitude_pulang !== null && $absensi->longitude_pulang !== null)
            ? "{$absensi->latitude_pulang}, {$absensi->longitude_pulang}"
            : null;

        $datangFormatted = $absensi->jam_datang ? substr($absensi->jam_datang, 0, 5) : '—';
        $pulangFormatted = $absensi->jam_pulang ? substr($absensi->jam_pulang, 0, 5) : '—';

        $canManage = $guru !== null && (int) $absensi->pkl?->id_guru === (int) $guru->id_guru;
        $statusNorm = strtolower(trim((string) ($absensi->status ?? 'Masuk')));
        $statusLabel = match ($statusNorm) {
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpa' => 'Alpa',
            default => 'Masuk',
        };

        return Inertia::render('Guru/Presensi/Show', [
            'presensiId' => $absensi->id_absensi,
            'presensiData' => [
                'id' => $absensi->id_absensi,
                'id_pkl' => $absensi->id_pkl,
                'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'namaGuruPembimbing' => $absensi->pkl?->guru?->nama_guru ?? '-',
                'canManage' => $canManage,
                'lokasi' => $perusahaan?->alamat_perusahaan
                    ? "{$perusahaan->nama_perusahaan} ({$perusahaan->alamat_perusahaan})"
                    : ($perusahaan?->nama_perusahaan ?? 'Lokasi perusahaan belum tersedia'),
                'tanggal' => $tgl ? $tgl->locale('id')->translatedFormat('d M Y') : '-',
                'tanggalLengkap' => $tgl ? $tgl->locale('id')->translatedFormat('d F Y') : '-',
                'datang' => $datangFormatted,
                'pulang' => $pulangFormatted,
                'status' => $statusLabel,
                'statusApproval' => $absensi->status_approval_izin_sakit,
                'keterangan' => $absensi->keterangan,
                'isManualAlpa' => $canManage && $statusNorm === 'alpa' && $absensi->status_approval_izin_sakit === null,
                'koordinatDatang' => $koordinatDatang,
                'koordinatPulang' => $koordinatPulang,
                'koordinat' => $koordinatDatang ?? 'Tidak tercatat',
                'hasBukti' => $fotoDatangUrl !== null || $fotoPulangUrl !== null || count($dokumenIzin) > 0,
                'fotoDatang' => $fotoDatangUrl
                    ? "Foto selfie saat datang • {$datangFormatted}"
                    : 'Belum ada foto Check-In',
                'fotoPulang' => $fotoPulangUrl
                    ? "Foto bukti selesai kerja • {$pulangFormatted}"
                    : 'Belum ada foto Check-Out',
                'fotoDatangUrl' => $fotoDatangUrl,
                'fotoPulangUrl' => $fotoPulangUrl,
                'dokumenIzin' => $dokumenIzin,
            ],
        ]);
    }

    public function decideIzin(Request $request): RedirectResponse
    {
        $guru = $this->absensiService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru tidak ditemukan.');
        }

        $validated = $request->validate([
            'absensi_ids' => ['required', 'array', 'min:1'],
            'absensi_ids.*' => ['required', 'integer'],
            'decision' => ['required', 'in:approved,rejected'],
            'catatan_penolakan' => ['nullable', 'string', 'max:500'],
        ], [
            'absensi_ids.required' => 'Data pengajuan izin/sakit tidak valid.',
            'decision.required' => 'Keputusan approval wajib dipilih.',
            'decision.in' => 'Keputusan tidak valid.',
            'catatan_penolakan.max' => 'Catatan penolakan maksimal 500 karakter.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['absensi_ids'])));
        $decision = $validated['decision'];
        $rejectNote = trim((string) ($validated['catatan_penolakan'] ?? ''));

        DB::transaction(function () use ($ids, $guru, $decision, $rejectNote) {
            $records = Absensi::with('pkl')
                ->whereIn('id_absensi', $ids)
                ->lockForUpdate()
                ->get();

            if ($records->count() !== count($ids)) {
                abort(404, 'Sebagian data pengajuan tidak ditemukan.');
            }

            foreach ($records as $record) {
                if ((int) $record->pkl?->id_guru !== (int) $guru->id_guru) {
                    abort(403, 'Anda tidak berwenang memproses pengajuan siswa di luar bimbingan Anda.');
                }

                if ($record->status_approval_izin_sakit !== 'pending') {
                    throw ValidationException::withMessages([
                        'decision' => 'Pengajuan izin/sakit ini sudah diproses sebelumnya.',
                    ]);
                }
            }

            foreach ($records as $record) {
                if ($decision === 'approved') {
                    $record->update([
                        'status_approval_izin_sakit' => 'approved',
                        'jam_datang' => null,
                        'jam_pulang' => null,
                    ]);
                } else {
                    $existingNote = trim((string) ($record->keterangan ?? ''));
                    $combinedNote = $rejectNote !== ''
                        ? ($existingNote !== '' ? "{$existingNote} | Ditolak Guru: {$rejectNote}" : "Ditolak Guru: {$rejectNote}")
                        : $existingNote;

                    $record->update([
                        'status' => 'Alpa',
                        'status_approval_izin_sakit' => 'rejected',
                        'keterangan' => $combinedNote !== '' ? $combinedNote : null,
                        'jam_datang' => null,
                        'jam_pulang' => null,
                    ]);
                }
            }
        });

        $msg = $decision === 'approved'
            ? 'Pengajuan izin/sakit disetujui. Status kehadiran resmi tercatat.'
            : 'Pengajuan izin/sakit ditolak. Status kehadiran tercatat sebagai Alpa (siswa dapat mengajukan ulang).';

        return redirect('/guru/presensi?tab=izin')->with('success', $msg);
    }

    public function storeManualAlpa(Request $request): RedirectResponse
    {
        $guru = $this->absensiService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru tidak ditemukan.');
        }

        $todayStr = Carbon::now(AbsensiService::TIMEZONE)->toDateString();

        $validated = $request->validate([
            'id_pkl' => ['required', 'integer', 'exists:pkl,id_pkl'],
            'tanggal' => ['required', 'date', "before_or_equal:{$todayStr}"],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'id_pkl.required' => 'Pilih siswa bimbingan terlebih dahulu.',
            'id_pkl.exists' => 'Data PKL siswa tidak ditemukan.',
            'tanggal.required' => 'Tanggal ketidakhadiran wajib diisi.',
            'tanggal.before_or_equal' => 'Penandaan Alpa manual tidak diperbolehkan untuk tanggal masa depan.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $pkl = Pkl::findOrFail((int) $validated['id_pkl']);
        if ((int) $pkl->id_guru !== (int) $guru->id_guru) {
            abort(403, 'Anda hanya dapat menandai Alpa siswa bimbingan Anda sendiri.');
        }

        $targetDate = Carbon::parse($validated['tanggal'])->toDateString();
        $catatan = trim((string) ($validated['catatan'] ?? ''));

        DB::transaction(function () use ($pkl, $targetDate, $catatan) {
            $existing = Absensi::where('id_pkl', $pkl->id_pkl)
                ->whereDate('tanggal', $targetDate)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'tanggal' => "Siswa sudah memiliki catatan {$existing->status} pada tanggal {$targetDate}.",
                ]);
            }

            Absensi::create([
                'id_pkl' => $pkl->id_pkl,
                'tanggal' => $targetDate,
                'jam_datang' => null,
                'jam_pulang' => null,
                'status' => 'Alpa',
                'keterangan' => $catatan !== '' ? $catatan : 'Ditandai tidak hadir (Alpa) oleh Guru Pembimbing.',
                'status_approval_izin_sakit' => null,
            ]);
        });

        return redirect('/guru/presensi')->with('success', "Status Alpa berhasil dicatat pada tanggal {$targetDate}.");
    }

    public function destroyManualAlpa(int|string $id): RedirectResponse
    {
        if (!is_numeric($id)) {
            abort(404, 'Data presensi tidak ditemukan.');
        }

        $guru = $this->absensiService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru tidak ditemukan.');
        }

        $absensi = Absensi::with('pkl')->findOrFail((int) $id);
        if ((int) $absensi->pkl?->id_guru !== (int) $guru->id_guru) {
            abort(403, 'Anda tidak berwenang mengubah presensi siswa di luar bimbingan Anda.');
        }

        if ($absensi->status !== 'Alpa' || $absensi->status_approval_izin_sakit !== null) {
            throw ValidationException::withMessages([
                'alpa' => 'Hanya catatan Alpa manual oleh Guru yang dapat dibatalkan.',
            ]);
        }

        $absensi->delete();

        return redirect('/guru/presensi')->with('success', 'Penandaan Alpa manual berhasil dibatalkan.');
    }
}
