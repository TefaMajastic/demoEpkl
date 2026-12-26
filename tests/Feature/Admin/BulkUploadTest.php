<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BulkUploadTest extends TestCase
{
    use RefreshDatabase;

    private function seedRolesAndPeriode(): array
    {
        $roleAdmin = Role::create(['role_name' => 'admin']);
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleSiswa = Role::create(['role_name' => 'siswa']);

        $admin = User::create([
            'username' => 'admin_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->roles()->attach($roleAdmin->id_role);

        $jurusanRpl = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'RPL'],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak']
        );
        $jurusanTkj = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'TKJ'],
            ['nama_jurusan' => 'Teknik Komputer Jaringan']
        );

        $periodeOld = PeriodePkl::create([
            'nama_periode' => 'PKL 2025/2026',
            'tahun_ajaran' => '2025/2026',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2025-12-31',
            'is_active' => false,
        ]);

        $periodeActive = PeriodePkl::create([
            'nama_periode' => 'PKL 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        return compact('admin', 'roleAdmin', 'roleGuru', 'roleSiswa', 'jurusanRpl', 'jurusanTkj', 'periodeOld', 'periodeActive');
    }

    private function makeRealisticSmkWorkbook(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Ajuan');
        $sheet1->setCellValue('A1', 'Sheet Ajuan Dummy');

        // Sheet 2 persis meniru struktur Data_Pembimbing SMKN 1 Majalengka:
        // merged A:D + H, unmerged blank col I di baris lanjutan, col J jumlah anak, baris total J113, plus #REF!.
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Data_Pembimbing');
        $sheet->setCellValue('A1', 'JADWAL SIDANG PRESENTASI PKL 2026');
        $headers = ['No Perusahaan', 'Perusahaan', 'Alamat', 'Kota', 'NIS', 'Nama Siswa', 'Kelas', 'Jumlah Anak', 'Pembimbing'];
        foreach ($headers as $idx => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}4", $label);
        }

        // Grup 1 (2 siswa): row 5-6 merged A:D & H, pembimbing hanya diisi di I5 (I6 kosong), J5 = jumlah bimbingan (2)
        $sheet->fromArray(['1', 'BBPPMPV BMTI', 'Jl. Pesantren KM 2', 'Cimahi', '102320910', "DERA NUR'AZHARY", 'XII RPL 1', '2', 'Yeni Suhaeni, S.Kom.', '2'], null, 'A5');
        $sheet->fromArray([null, null, null, null, '102320939', 'WINDI JUANIKA', 'XII RPL 1', null, null, null], null, 'A6');
        foreach (['A5:A6', 'B5:B6', 'C5:C6', 'D5:D6', 'H5:H6'] as $range) {
            $sheet->mergeCells($range);
        }

        // Grup 2 (1 siswa): nama guru tanpa titik ("Yeni Suhaeni, S.Kom") -> harus dinormalisasi jadi guru yg sama!
        $sheet->fromArray(['2', 'PT. Mobile Solution', 'Jl. Gading Utama No. 19', 'Bandung', '102320954', 'INDAH MITHA FITRIYAH', 'XII TKJ 1', '1', 'Yeni Suhaeni, S.Kom', '1'], null, 'A7');

        // Grup 3 (1 siswa): formula rusak "=Ajuan!#REF!" -> harus dibersihkan & ditandai "Dikosongkan"
        $sheet->fromArray(['3', '=Ajuan!#REF!', 'Jl. Merdeka', 'Majalengka', '102320999', 'SISWA BERMASALAH', 'XII RPL 2', '1', 'Epik Sopian, M.Kom.', '1'], null, 'A8');

        // Baris footer total di bawah (harus dilewati parser)
        $sheet->setCellValue('J10', '=SUM(J5:J8)');

        $tmp = tempnam(sys_get_temp_dir(), 'smk_bulk_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmp);

        return new UploadedFile($tmp, 'Data_Tempat_PKL_2026_2027.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_admin_login_redirects_to_bulk_upload_and_non_admin_is_forbidden(): void
    {
        $ctx = $this->seedRolesAndPeriode();

        $response = $this->post('/login', [
            'username' => 'admin_test',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('admin.dashboard'));

        $this->actingAs($ctx['admin'])
            ->get('/admin')
            ->assertRedirect('/admin/dashboard');

        $this->actingAs($ctx['admin'])
            ->get('/admin/bulk-upload')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/BulkUpload/Index')
                ->where('activePeriode.tahun_ajaran', '2026/2027')
            );

        $studentUser = User::create([
            'username' => 'siswa_biasa',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $studentUser->roles()->attach($ctx['roleSiswa']->id_role);

        $guruUser = User::create([
            'username' => 'guru_biasa',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $guruUser->roles()->attach($ctx['roleGuru']->id_role);

        $this->actingAs($studentUser)
            ->get('/admin/bulk-upload')
            ->assertStatus(403);

        $this->actingAs($guruUser)
            ->get('/admin')
            ->assertStatus(403);
    }

    public function test_admin_can_download_xlsx_template(): void
    {
        $ctx = $this->seedRolesAndPeriode();

        $res = $this->actingAs($ctx['admin'])->get('/admin/bulk-upload/template');
        $res->assertOk();
        $res->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertNotEmpty($res->getContent());
    }

    public function test_preview_parses_data_pembimbing_merges_forward_fill_and_flags_ref_errors(): void
    {
        $ctx = $this->seedRolesAndPeriode();
        $file = $this->makeRealisticSmkWorkbook();

        $res = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/preview', [
                'mode' => 'insert',
                'file' => $file,
            ]);

        $res->assertOk()
            ->assertJsonPath('sheetName', 'Data_Pembimbing')
            ->assertJsonPath('periode.tahun_ajaran', '2026/2027')
            ->assertJsonPath('summary.total', 4)
            ->assertJsonPath('summary.ready', 3)
            ->assertJsonPath('summary.empty', 1);

        $rows = $res->json('rows');
        // Row ke-2 (WINDI) harus mewarisi BBPPMPV BMTI dan Pembimbing Yeni Suhaeni
        $this->assertSame('BBPPMPV BMTI', $rows[1]['perusahaan']);
        $this->assertSame('Yeni Suhaeni, S.Kom.', $rows[1]['pembimbing']);
        $this->assertSame('RPL', $rows[1]['jurusan_kode']);

        // Row ke-3 (INDAH) adalah TKJ
        $this->assertSame('TKJ', $rows[2]['jurusan_kode']);

        // Row ke-4 (#REF!) harus ditandai Dikosongkan
        $this->assertSame('', $rows[3]['perusahaan']);
        $this->assertSame('empty', $rows[3]['status_code']);
        $this->assertSame('Dikosongkan', $rows[3]['status_label']);
    }

    public function test_commit_creates_accounts_bypass_prapkl_deduplicates_teachers_and_allows_student_access(): void
    {
        $ctx = $this->seedRolesAndPeriode();
        $file = $this->makeRealisticSmkWorkbook();

        $preview = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/preview', [
                'mode' => 'insert',
                'file' => $file,
            ])->json();

        // Admin memperbaiki baris ke-4 yang #REF! lewat modal Edit
        $rows = $preview['rows'];
        $rows[3]['perusahaan'] = 'PT. Radja Digital Indonesia';

        $commit = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/commit', [
                'mode' => 'insert',
                'rows' => $rows,
            ]);

        $commit->assertOk()
            ->assertJsonPath('stats.processed_rows', 4)
            ->assertJsonPath('stats.companies_created', 3)
            // Yeni Suhaeni (S.Kom. & S.Kom) hanya boleh jadi 1 guru, plus Epik Sopian = 2 guru
            ->assertJsonPath('stats.teachers_created', 2)
            ->assertJsonPath('stats.students_created', 4)
            ->assertJsonPath('stats.placements_created', 4);

        $this->assertSame(2, Guru::count());
        $this->assertSame(3, Perusahaan::count());
        $this->assertSame(4, Siswa::count());
        $this->assertSame(4, Pkl::count());

        $guruYeni = Guru::where('nama_guru', 'like', 'Yeni Suhaeni%')->firstOrFail();
        $this->assertSame('yeni.suhaeni', $guruYeni->user->username);

        // Pastikan siswa baru bisa langsung login dan melewati EnsurePklReady menuju /dashboard
        $siswaDeraUser = User::where('username', '102320910')->firstOrFail();
        $this->actingAs($siswaDeraUser)
            ->get('/dashboard')
            ->assertOk();

        // Admin bisa mengunduh CSV daftar akun baru
        $csvRes = $this->actingAs($ctx['admin'])
            ->get('/admin/bulk-upload/accounts-csv');
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('yeni.suhaeni', $csvContent);
        $this->assertStringContainsString('102320910', $csvContent);

        // Upload ulang dengan mode UPDATE tidak membuat akun duplikat & memperbarui penempatan secara aman
        $rows[0]['kelas'] = 'XII RPL 2';
        $rows[0]['perusahaan'] = 'PT. Radja Digital Indonesia';
        $updateRes = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/commit', [
                'mode' => 'update',
                'rows' => [$rows[0]],
            ]);

        $updateRes->assertOk()
            ->assertJsonPath('stats.students_created', 0)
            ->assertJsonPath('stats.students_updated', 1)
            ->assertJsonPath('stats.placements_updated', 1);

        $siswaDera = Siswa::where('nis', '102320910')->firstOrFail();
        $this->assertSame('XII RPL 2', $siswaDera->kelas_siswa);
        $this->assertSame(4, Pkl::count());
    }

    public function test_preview_cleans_nbsp_teacher_duplicates_and_normalizes_xll_kelas_typo(): void
    {
        $ctx = $this->seedRolesAndPeriode();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data_Pembimbing');
        $headers = ['No Perusahaan', 'Perusahaan', 'Alamat', 'Kota', 'NIS', 'Nama Siswa', 'Kelas', 'Jumlah Anak', 'Pembimbing'];
        foreach ($headers as $idx => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}2", $label);
        }

        // Nama guru dengan NBSP (\u00a0) + spasi biasa harus dinormalisasi menjadi 1 guru saja
        $sheet->fromArray(['1', 'PT Alpha', 'Jl. A', 'Majalengka', '20260001', 'Siswa Satu', 'Xll RPL 3', '1', 'Hj. Pipin Supiah Sari, S.Pd.'], null, 'A3');
        $sheet->fromArray(['2', 'PT Beta', 'Jl. B', 'Majalengka', '20260002', 'Siswa Dua', 'Xll RPL 3', '1', "\u{00A0} Hj. Pipin Supiah Sari, S.Pd."], null, 'A4');

        $tmp = tempnam(sys_get_temp_dir(), 'smk_nbsp_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        $file = new UploadedFile($tmp, 'nbsp_test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/preview', ['mode' => 'insert', 'file' => $file])
            ->assertOk()
            ->json();

        $this->assertSame('Hj. Pipin Supiah Sari, S.Pd.', $preview['rows'][1]['pembimbing']);
        $this->assertSame('XII RPL 3', $preview['rows'][0]['kelas']);
        $this->assertSame('XII RPL 3', $preview['rows'][1]['kelas']);

        $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/commit', ['mode' => 'insert', 'rows' => $preview['rows']])
            ->assertOk()
            ->assertJsonPath('stats.teachers_created', 1);

        $this->assertSame(1, Guru::count());
        @unlink($tmp);
    }

    public function test_preview_rejects_workbook_missing_mandatory_headers_even_with_body_text(): void
    {
        $ctx = $this->seedRolesAndPeriode();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('SheetAcak');
        $sheet->fromArray(['Tanggal', 'Kode', 'Keterangan', 'Catatan', 'Kolom E', 'Kolom F'], null, 'A1');
        // Sengaja isi kolom E dan F pada baris >= 5 agar fallback lama tidak diam-diam meloloskan file salah
        $sheet->fromArray(['2026-12-01', 'X1', 'Isi Acak', '-', 'DATA BUKAN NIS', 'DATA BUKAN NAMA'], null, 'A5');

        $tmp = tempnam(sys_get_temp_dir(), 'smk_wrong_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        $file = new UploadedFile($tmp, 'file_salah.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/preview', ['mode' => 'insert', 'file' => $file])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        @unlink($tmp);
    }

    public function test_bulk_upload_normalizes_arabic_kelas_flags_scientific_nis_and_warns_fuzzy_typos(): void
    {
        $ctx = $this->seedRolesAndPeriode();

        Jurusan::create([
            'kode_jurusan' => 'TEI',
            'nama_jurusan' => 'Teknik Elektronika Industri',
        ]);

        Perusahaan::create([
            'nama_perusahaan' => 'PT. Majastic Studio',
            'alamat_perusahaan' => 'Jl. Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $templateRes = $this->actingAs($ctx['admin'])->get('/admin/bulk-upload/template');
        $templateRes->assertOk();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data_Pembimbing');
        $headers = ['No Perusahaan', 'Perusahaan', 'Alamat', 'Kota', 'NIS', 'Nama Siswa', 'Kelas', 'Jumlah Anak', 'Pembimbing'];
        foreach ($headers as $idx => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $label);
        }

        // Baris 1: PT Majestic Studio (typo 1 huruf) + '12 tei 1' (angka + jurusan dinamis baru)
        $sheet->fromArray(['1', 'PT Majestic Studio', 'Jl. Majalengka', 'Majalengka', '20261001', 'Budi Santoso', '12 tei 1', '1', 'Epik Sopian, M.Kom.'], null, 'A2');
        // Baris 2: NIS tersimpan sebagai string notasi ilmiah Excel -> wajib ditandai Dikosongkan + emptied_fields mengandung 'nis'
        $sheet->fromArray(['2', 'CV Baru Maju', 'Jl. Baru', 'Cirebon', '', 'Sari Puspita', '11 rpl 2', '1', 'Epik Sopian, M.Kom.'], null, 'A3');
        $sheet->setCellValueExplicit('E3', '1.0242E+8', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

        $tmp = tempnam(sys_get_temp_dir(), 'smk_anti_typo_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        $file = new UploadedFile($tmp, 'anti_typo.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->actingAs($ctx['admin'])
            ->postJson('/admin/bulk-upload/preview', ['mode' => 'insert', 'file' => $file])
            ->assertOk()
            ->json();

        $row0 = $preview['rows'][0];
        $row1 = $preview['rows'][1];

        $this->assertSame('XII TEI 1', $row0['kelas']);
        $this->assertSame('TEI', $row0['jurusan_kode']);
        $this->assertSame('PT. Majastic Studio', $row0['company_suggestion']['match'] ?? null);

        $this->assertSame('XI RPL 2', $row1['kelas']);
        $this->assertSame('empty', $row1['status_code']);
        $this->assertContains('nis', $row1['emptied_fields']);

        @unlink($tmp);
    }
}
