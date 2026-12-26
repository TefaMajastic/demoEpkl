<?php

namespace Tests\Feature\Admin;

use App\Models\AdminActivityLog;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\NilaiAkhir;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\RiwayatPengalihanPembimbing;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): array
    {
        $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

        $jurusan = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'RPL'],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak']
        );

        $periode = PeriodePkl::create([
            'nama_periode' => 'PKL 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $admin = User::create(['username' => 'admin_portal_test', 'password' => Hash::make('password'), 'is_active' => true]);
        $admin->roles()->attach($roleAdmin->id_role);

        $userGuru1 = User::create(['username' => 'guru_satu', 'password' => Hash::make('password'), 'is_active' => true]);
        $userGuru1->roles()->attach($roleGuru->id_role);
        $guru1 = Guru::create([
            'id_user' => $userGuru1->id_user,
            'nomor_induk_kepegawaian' => '198603152010012006',
            'nama_guru' => 'Siti Wulandari, S.Kom.',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $userGuru2 = User::create(['username' => 'guru_dua', 'password' => Hash::make('password'), 'is_active' => true]);
        $userGuru2->roles()->attach($roleGuru->id_role);
        $guru2 = Guru::create([
            'id_user' => $userGuru2->id_user,
            'nomor_induk_kepegawaian' => '198502042009011008',
            'nama_guru' => 'Hendra Wijaya, S.Pd.',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $userKaprodi = User::create(['username' => 'kaprodi_test', 'password' => Hash::make('password'), 'is_active' => true]);
        $userKaprodi->roles()->attach($roleKaprodi->id_role);
        $kaprodi = Guru::create([
            'id_user' => $userKaprodi->id_user,
            'nomor_induk_kepegawaian' => '198401012011011002',
            'nama_guru' => 'Bapak Kaprodi RPL',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $userDudi = User::create(['username' => 'dudi_test', 'password' => Hash::make('password'), 'is_active' => true]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $companyA = Perusahaan::create([
            'nama_perusahaan' => 'PT Solusi Digital',
            'alamat_perusahaan' => 'Jl. KH. Abdul Halim No. 88',
            'kota' => 'Majalengka',
            'bidang_usaha' => 'Teknologi Informasi',
            'nama_pimpinan_perusahaan' => 'Dewi Kartika',
            'jabatan_pimpinan' => 'HRD',
            'is_active' => true,
        ]);

        $companyB = Perusahaan::create([
            'nama_perusahaan' => 'PT Digital Nusantara',
            'alamat_perusahaan' => 'Jl. Siliwangi No. 12',
            'kota' => 'Cirebon',
            'bidang_usaha' => 'Software House',
            'is_active' => true,
        ]);

        $mentorA = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $companyA->id_perusahaan,
            'nama_pembimbing' => 'Rama Aditya',
            'jabatan' => 'Lead Engineer',
        ]);

        $userSiswa = User::create(['username' => 'siswa_adm_1', 'password' => Hash::make('password'), 'is_active' => true]);
        $userSiswa->roles()->attach($roleSiswa->id_role);
        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '10258',
            'nama_lengkap' => 'Nadia Putri',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => $jurusan->id_jurusan,
        ]);

        $praPkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'status_approval' => 'approved',
        ]);

        $pengajuanApproved = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $companyA->id_perusahaan,
            'approved_by_kaprodi' => $kaprodi->id_guru,
            'status_approval' => 'approved',
        ]);

        $pengajuanRejected = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $companyB->id_perusahaan,
            'status_approval' => 'rejected',
            'catatan' => 'Penyesuaian kuota penerimaan PKL',
            'tanggal_respon' => '2026-12-01',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuanApproved->id_pengajuan,
            'id_guru' => $guru1->id_guru,
            'id_pembimbing' => $mentorA->id_pembimbing,
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return compact(
            'admin',
            'userGuru1',
            'userKaprodi',
            'userSiswa',
            'userDudi',
            'guru1',
            'guru2',
            'kaprodi',
            'companyA',
            'companyB',
            'pkl',
            'praPkl',
            'pengajuanApproved',
            'pengajuanRejected'
        );
    }

    public function test_all_admin_pages_render_for_admin_and_forbid_non_admin_roles(): void
    {
        $ctx = $this->seedFixtures();

        $pages = [
            ['/admin/dashboard', 'Admin/Dashboard'],
            ['/admin/guru', 'Admin/Guru/Index'],
            ['/admin/pengalihan-pembimbing', 'Admin/Pengalihan/Index'],
            ['/admin/penempatan-siswa', 'Admin/Penempatan/Index'],
            ['/admin/catatan-revisi', 'Admin/LaporanRevisi/Index'],
            ['/admin/perusahaan', 'Admin/Perusahaan/Index'],
            ['/admin/perusahaan/' . $ctx['companyA']->id_perusahaan, 'Admin/Perusahaan/Show'],
            ['/admin/profil', 'Admin/Profil/Index'],
            ['/admin/bulk-upload', 'Admin/BulkUpload/Index'],
        ];

        $this->actingAs($ctx['admin'])
            ->get('/admin')
            ->assertRedirect('/admin/dashboard');

        foreach ($pages as [$uri, $component]) {
            $this->actingAs($ctx['admin'])
                ->get($uri)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }

        foreach ([$ctx['userGuru1'], $ctx['userKaprodi'], $ctx['userSiswa'], $ctx['userDudi']] as $nonAdmin) {
            foreach (['/admin/dashboard', '/admin/guru', '/admin/pengalihan-pembimbing', '/admin/penempatan-siswa', '/admin/catatan-revisi', '/admin/perusahaan', '/admin/profil'] as $uri) {
                $this->actingAs($nonAdmin)->get($uri)->assertStatus(403);
            }
        }
    }

    public function test_admin_can_deactivate_reactivate_export_and_safely_delete_guru(): void
    {
        $ctx = $this->seedFixtures();

        // Deactivate guru1 (yang memegang siswa aktif)
        $this->actingAs($ctx['admin'])
            ->post('/admin/guru/' . $ctx['guru1']->id_guru . '/deactivate', [
                'alasan' => 'Resign',
            ])
            ->assertRedirect('/admin/guru');

        $ctx['guru1']->refresh();
        $ctx['userGuru1']->refresh();
        $this->assertSame('tidak_aktif', $ctx['guru1']->status);
        $this->assertSame('Resign', $ctx['guru1']->alasan_nonaktif);
        $this->assertFalse((bool) $ctx['userGuru1']->is_active);
        $this->assertSame(1, AdminActivityLog::count());

        // Guru yang masih punya PKL tidak boleh dihapus
        $this->actingAs($ctx['admin'])
            ->delete('/admin/guru/' . $ctx['guru1']->id_guru)
            ->assertSessionHasErrors('guru');
        $this->assertDatabaseHas('guru', ['id_guru' => $ctx['guru1']->id_guru]);

        // Guru tanpa riwayat (guru2) dinonaktifkan lalu bisa dihapus permanen
        $this->actingAs($ctx['admin'])
            ->post('/admin/guru/' . $ctx['guru2']->id_guru . '/deactivate', ['alasan' => 'Pindah tugas'])
            ->assertRedirect('/admin/guru');

        $this->actingAs($ctx['admin'])
            ->delete('/admin/guru/' . $ctx['guru2']->id_guru)
            ->assertRedirect('/admin/guru');
        $this->assertDatabaseMissing('guru', ['id_guru' => $ctx['guru2']->id_guru]);

        // Aktifkan kembali guru1
        $this->actingAs($ctx['admin'])
            ->post('/admin/guru/' . $ctx['guru1']->id_guru . '/activate')
            ->assertRedirect('/admin/guru');
        $ctx['guru1']->refresh();
        $this->assertSame('aktif', $ctx['guru1']->status);
        $this->assertTrue((bool) $ctx['guru1']->user->is_active);

        // Export CSV
        $csv = $this->actingAs($ctx['admin'])->get('/admin/guru/export');
        $csv->assertOk();
        $this->assertStringContainsString('Siti Wulandari', $csv->streamedContent());
    }

    public function test_admin_can_reassign_student_from_inactive_guru_to_active_guru(): void
    {
        $ctx = $this->seedFixtures();
        $ctx['guru1']->update(['status' => 'tidak_aktif', 'alasan_nonaktif' => 'Resign']);

        // Tidak boleh mengalihkan ke guru lama
        $this->actingAs($ctx['admin'])
            ->post('/admin/pengalihan-pembimbing', [
                'id_pkl' => $ctx['pkl']->id_pkl,
                'id_guru_baru' => $ctx['guru1']->id_guru,
            ])
            ->assertSessionHasErrors('id_guru_baru');

        // Alihkan ke guru2 (aktif)
        $this->actingAs($ctx['admin'])
            ->post('/admin/pengalihan-pembimbing', [
                'id_pkl' => $ctx['pkl']->id_pkl,
                'id_guru_baru' => $ctx['guru2']->id_guru,
            ])
            ->assertRedirect('/admin/pengalihan-pembimbing');

        $this->assertSame($ctx['guru2']->id_guru, $ctx['pkl']->fresh()->id_guru);
        $this->assertSame(1, RiwayatPengalihanPembimbing::count());
    }

    public function test_admin_can_return_rejected_placement_and_update_status_with_new_company(): void
    {
        $ctx = $this->seedFixtures();

        $this->actingAs($ctx['admin'])
            ->post('/admin/penempatan-siswa/' . $ctx['pengajuanRejected']->id_pengajuan . '/kembalikan')
            ->assertRedirect('/admin/penempatan-siswa');

        $this->assertSame('menunggu_pemilihan', $ctx['pengajuanRejected']->fresh()->status_penempatan_admin);

        // Status penempatan_diperbarui wajib disertai perusahaan baru & guru pembimbing aktif
        $this->actingAs($ctx['admin'])
            ->patch('/admin/penempatan-siswa/' . $ctx['pengajuanRejected']->id_pengajuan . '/status', [
                'status' => 'penempatan_diperbarui',
            ])
            ->assertSessionHasErrors('id_perusahaan_baru');

        $this->actingAs($ctx['admin'])
            ->patch('/admin/penempatan-siswa/' . $ctx['pengajuanRejected']->id_pengajuan . '/status', [
                'status' => 'penempatan_diperbarui',
                'id_perusahaan_baru' => $ctx['companyA']->id_perusahaan,
            ])
            ->assertSessionHasErrors('id_guru_baru');

        $this->actingAs($ctx['admin'])
            ->patch('/admin/penempatan-siswa/' . $ctx['pengajuanRejected']->id_pengajuan . '/status', [
                'status' => 'penempatan_diperbarui',
                'id_perusahaan_baru' => $ctx['companyA']->id_perusahaan,
                'id_guru_baru' => $ctx['guru2']->id_guru,
            ])
            ->assertRedirect('/admin/penempatan-siswa');

        $this->assertSame('penempatan_diperbarui', $ctx['pengajuanRejected']->fresh()->status_penempatan_admin);
        $this->assertSame(2, Pkl::count());
    }

    public function test_admin_laporan_monitoring_is_strictly_read_only(): void
    {
        $ctx = $this->seedFixtures();

        $nilai = NilaiAkhir::create([
            'id_pkl' => $ctx['pkl']->id_pkl,
            'approved_lulus_by_kaprodi' => $ctx['kaprodi']->id_guru,
            'total_nilai' => 88,
            'kelulusan' => 'Lulus',
            'catatan' => 'Catatan rapat yudisium asli',
            'updated_at' => now(),
        ]);

        $this->actingAs($ctx['admin'])
            ->get('/admin/catatan-revisi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/LaporanRevisi/Index')
                ->where('uploadedCount', 0)
                ->where('totalCount', 1)
                ->where('items.0.id_pkl', $ctx['pkl']->id_pkl)
                ->where('items.0.status_berkas_label', 'Belum Diunggah')
                ->where('items.0.status_kelulusan', 'Lulus')
                ->missing('items.0.catatan')
            );

        // Endpoint edit catatan revisi telah dihapus sesuai kesepakatan revisi via WhatsApp.
        $this->actingAs($ctx['admin'])
            ->patch('/admin/catatan-revisi/' . $ctx['pkl']->id_pkl, [
                'catatan' => 'Seharusnya tidak tersimpan.',
            ])
            ->assertNotFound();

        $nilai->refresh();
        $this->assertSame('Catatan rapat yudisium asli', $nilai->catatan);
        $this->assertSame(88, $nilai->total_nilai);
        $this->assertSame('Lulus', $nilai->kelulusan);
        $this->assertSame($ctx['kaprodi']->id_guru, $nilai->approved_lulus_by_kaprodi);
    }

    public function test_admin_can_record_cancellation_and_scope_needs_supervision_consistently(): void
    {
        $ctx = $this->seedFixtures();

        // PKL selesai tanpa pengesahan Lulus Kaprodi harus tetap terhitung perlu bimbingan/supervisi
        $ctx['pkl']->update(['status' => 'selesai']);
        $this->assertSame(1, Pkl::needsSupervision()->count());

        $this->actingAs($ctx['admin'])
            ->get('/admin/guru')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Guru/Index')
                ->where('gurus', fn ($gurus) => collect($gurus)->firstWhere('id_guru', $ctx['guru1']->id_guru)['siswa_count'] === 1)
            );

        // Catat pembatalan perusahaan untuk penempatan approved
        $this->actingAs($ctx['admin'])
            ->post('/admin/penempatan-siswa/pembatalan', [
                'id_pengajuan' => $ctx['pengajuanApproved']->id_pengajuan,
                'alasan' => 'Perusahaan membatalkan kuota mendadak.',
            ])
            ->assertRedirect('/admin/penempatan-siswa');

        $ctx['pengajuanApproved']->refresh();
        $ctx['pkl']->refresh();
        $this->assertSame('rejected', $ctx['pengajuanApproved']->status_approval);
        $this->assertSame('perlu_penempatan_ulang', $ctx['pengajuanApproved']->status_penempatan_admin);
        $this->assertSame('dibatalkan', $ctx['pkl']->status);
        $this->assertSame(0, Pkl::needsSupervision()->count());
    }

    public function test_deactivated_user_with_existing_session_is_logged_out_by_check_role(): void
    {
        $ctx = $this->seedFixtures();

        $this->actingAs($ctx['userGuru1'])
            ->get('/guru/dashboard')
            ->assertOk();

        $ctx['userGuru1']->update(['is_active' => false]);

        $this->actingAs($ctx['userGuru1']->fresh())
            ->get('/guru/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest('web');
        app('auth')->forgetGuards();

        $this->get('/guru/dashboard')
            ->assertRedirect('/login');
    }

    public function test_siswa_pra_pkl_service_prefers_latest_pengajuan_and_preserves_rejected_history(): void
    {
        $ctx = $this->seedFixtures();
        $service = app(\App\Services\Siswa\SiswaPraPklService::class);

        // Pastikan pengajuan rejected memiliki id lebih kecil daripada pengajuan approved
        $olderRejected = PengajuanPerusahaan::create([
            'id_prapkl' => $ctx['praPkl']->id_prapkl,
            'id_perusahaan' => $ctx['companyB']->id_perusahaan,
            'status_approval' => 'rejected',
            'catatan' => 'Riwayat lama',
        ]);
        $newerApproved = PengajuanPerusahaan::create([
            'id_prapkl' => $ctx['praPkl']->id_prapkl,
            'id_perusahaan' => $ctx['companyA']->id_perusahaan,
            'status_approval' => 'approved',
        ]);
        $this->assertGreaterThan($olderRejected->id_pengajuan, $newerApproved->id_pengajuan);

        $data = $service->getValidasiDataArray($ctx['userSiswa']);
        $this->assertSame(5, $data['step_aktif']);
        $this->assertSame('approved', $data['status_approval']);

        // Skenario pengajuan terbaru berstatus rejected: pilihPerusahaan wajib menambah baris baru tanpa menimpa riwayat rejected
        $latestRejected = PengajuanPerusahaan::create([
            'id_prapkl' => $ctx['praPkl']->id_prapkl,
            'id_perusahaan' => $ctx['companyB']->id_perusahaan,
            'status_approval' => 'rejected',
            'catatan' => 'Dibatalkan perusahaan',
        ]);
        $countBefore = PengajuanPerusahaan::where('id_prapkl', $ctx['praPkl']->id_prapkl)->count();

        $res = $service->pilihPerusahaan($ctx['userSiswa'], $ctx['companyA']->id_perusahaan);
        $this->assertSame(200, $res['status']);
        $this->assertSame(4, $res['payload']['step_aktif']);
        $this->assertSame($countBefore + 1, PengajuanPerusahaan::where('id_prapkl', $ctx['praPkl']->id_prapkl)->count());
        $this->assertSame('rejected', $latestRejected->fresh()->status_approval);
    }

    public function test_admin_can_update_own_password(): void
    {
        $ctx = $this->seedFixtures();

        $this->actingAs($ctx['admin'])
            ->patch('/admin/profil/password', [
                'current_password' => 'salah123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($ctx['admin'])
            ->patch('/admin/profil/password', [
                'current_password' => 'password',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect('/admin/profil');

        $this->assertTrue(Hash::check('PasswordBaru123', $ctx['admin']->fresh()->password));
    }
}
