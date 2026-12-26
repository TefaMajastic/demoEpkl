<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\User;
use App\Services\Admin\AdminMasterDataService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola Master Data Periode PKL, Jurusan, serta Akun Satuan & Reset Password khusus Admin.
 */
class AdminMasterDataController extends Controller
{
    public function __construct(private readonly AdminMasterDataService $masterService)
    {
    }

    public function index(): Response
    {
        return Inertia::render(
            'Admin/MasterData/Index',
            $this->masterService->buildIndexPayload()
        );
    }

    public function storePeriode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_periode' => ['required', 'string', 'max:100'],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'tanggal_selesai.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai.',
        ]);

        $this->masterService->storePeriode($validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', 'Periode PKL baru berhasil ditambahkan.');
    }

    public function updatePeriode(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $periode = PeriodePkl::findOrFail((int) $id);
        $validated = $request->validate([
            'nama_periode' => ['required', 'string', 'max:100'],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->masterService->updatePeriode($periode, $validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', 'Data Periode PKL berhasil diperbarui.');
    }

    public function activatePeriode(string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $periode = PeriodePkl::findOrFail((int) $id);
        $this->masterService->activatePeriode($periode, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', "Periode '{$periode->nama_periode}' sekarang menjadi periode aktif.");
    }

    public function storeJurusan(Request $request): RedirectResponse
    {
        $request->merge([
            'kode_jurusan' => strtoupper(InputSanitizer::cleanWhitespace($request->input('kode_jurusan', ''))),
            'nama_jurusan' => InputSanitizer::cleanWhitespace($request->input('nama_jurusan', '')),
            'bidang_keahlian' => InputSanitizer::cleanWhitespace($request->input('bidang_keahlian', '')),
            'program_keahlian' => InputSanitizer::cleanWhitespace($request->input('program_keahlian', '')),
        ]);

        $validated = $request->validate([
            'kode_jurusan' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', 'unique:jurusan,kode_jurusan'],
            'nama_jurusan' => ['required', 'string', 'max:100'],
            'bidang_keahlian' => ['nullable', 'string', 'max:150'],
            'program_keahlian' => ['nullable', 'string', 'max:150'],
        ], [
            'kode_jurusan.regex' => 'Kode jurusan hanya boleh berisi huruf kapital, angka, atau strip (-).',
            'kode_jurusan.unique' => 'Kode jurusan sudah digunakan.',
        ]);

        $this->masterService->storeJurusan($validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', 'Jurusan baru berhasil ditambahkan.');
    }

    public function updateJurusan(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $jurusan = Jurusan::findOrFail((int) $id);
        $request->merge([
            'kode_jurusan' => strtoupper(InputSanitizer::cleanWhitespace($request->input('kode_jurusan', ''))),
            'nama_jurusan' => InputSanitizer::cleanWhitespace($request->input('nama_jurusan', '')),
            'bidang_keahlian' => InputSanitizer::cleanWhitespace($request->input('bidang_keahlian', '')),
            'program_keahlian' => InputSanitizer::cleanWhitespace($request->input('program_keahlian', '')),
        ]);
        $validated = $request->validate([
            'kode_jurusan' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('jurusan', 'kode_jurusan')->ignore($jurusan->id_jurusan, 'id_jurusan')],
            'nama_jurusan' => ['required', 'string', 'max:100'],
            'bidang_keahlian' => ['nullable', 'string', 'max:150'],
            'program_keahlian' => ['nullable', 'string', 'max:150'],
        ], [
            'kode_jurusan.regex' => 'Kode jurusan hanya boleh berisi huruf kapital, angka, atau strip (-).',
        ]);

        $this->masterService->updateJurusan($jurusan, $validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', 'Data jurusan berhasil diperbarui.');
    }

    public function resetPassword(Request $request, string $userId): RedirectResponse
    {
        if (! ctype_digit($userId)) {
            abort(404);
        }

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
        ], [
            'password.min' => 'Password baru minimal 6 karakter (atau kosongkan untuk memakai password default).',
        ]);

        $target = User::findOrFail((int) $userId);
        $info = $this->masterService->resetUserPassword($target, $validated['password'] ?? null, Auth::user());

        return redirect()->back()->with(
            'success',
            "Password {$info['nama']} (username: {$info['username']}) berhasil direset menjadi: {$info['password_baru']}"
        );
    }

    public function storeGuru(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_guru' => InputSanitizer::cleanWhitespace($request->input('nama_guru', '')),
            'username' => strtolower(InputSanitizer::cleanWhitespace($request->input('username', ''))),
            'nip' => InputSanitizer::cleanWhitespace($request->input('nip', '')),
            'nomor_telepon' => InputSanitizer::cleanPhone($request->input('nomor_telepon', '')),
        ]);

        $validated = $request->validate([
            'nama_guru' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'nip' => ['nullable', 'string', 'max:40'],
            'jabatan' => ['nullable', 'string', 'max:80'],
            'nomor_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'id_jurusan' => ['nullable', 'integer', 'exists:jurusan,id_jurusan'],
            'role' => ['required', 'in:guru,kaprodi'],
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau strip (-).',
            'username.unique' => 'Username tersebut sudah dipakai akun lain.',
            'nomor_telepon.regex' => 'Format nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ]);

        $info = $this->masterService->createSingleGuru($validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', "Akun guru {$info['nama']} berhasil dibuat (username: {$info['username']}, password: {$info['password_baru']}).");
    }

    public function storeSiswa(Request $request): RedirectResponse
    {
        $knownCodes = Jurusan::query()->pluck('kode_jurusan')->all();
        $cleanKelas = InputSanitizer::normalizeKelas($request->input('kelas_siswa', ''), $knownCodes);
        $cleanNis = InputSanitizer::cleanNis($request->input('nis', ''));
        $rawUsername = strtolower(InputSanitizer::cleanWhitespace($request->input('username', '')));

        $request->merge([
            'nis' => $cleanNis,
            'nama_lengkap' => InputSanitizer::cleanWhitespace($request->input('nama_lengkap', '')),
            'kelas_siswa' => $cleanKelas,
            'username' => $rawUsername !== '' ? $rawUsername : null,
        ]);

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/', 'unique:siswa,nis'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'kelas_siswa' => ['required', 'string', 'max:40'],
            'id_jurusan' => ['required', 'integer', 'exists:jurusan,id_jurusan'],
            'username' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
            'id_perusahaan' => ['nullable', 'integer', 'exists:perusahaan,id_perusahaan'],
            'id_guru' => ['nullable', 'integer', 'exists:guru,id_guru'],
        ], [
            'nis.regex' => 'NIS hanya boleh berisi angka/huruf tanpa spasi.',
            'nis.unique' => 'NIS tersebut sudah terdaftar di sistem.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau strip (-).',
            'username.unique' => 'Username tersebut sudah dipakai akun lain.',
        ]);

        // Validasi silang: jika nama kelas memuat kode jurusan lain, cegah data kelas & id_jurusan bertolak belakang.
        $chosenJurusan = Jurusan::find($validated['id_jurusan']);
        $detectedFromKelas = Jurusan::resolveByNameOrCode($validated['kelas_siswa']);
        if ($chosenJurusan && $detectedFromKelas && (int) $detectedFromKelas->id_jurusan !== (int) $chosenJurusan->id_jurusan) {
            throw ValidationException::withMessages([
                'kelas_siswa' => "Nama kelas '{$validated['kelas_siswa']}' mengacu ke jurusan {$detectedFromKelas->kode_jurusan}, tidak cocok dengan jurusan {$chosenJurusan->kode_jurusan} yang dipilih.",
            ]);
        }

        $info = $this->masterService->createSingleSiswa($validated, Auth::user());

        return redirect()->route('admin.master-data.index')
            ->with('success', "Akun siswa {$info['nama']} berhasil dibuat (username: {$info['username']}, password: {$info['password_baru']}).");
    }
}
