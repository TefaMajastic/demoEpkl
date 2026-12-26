<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perusahaan', function (Blueprint $table) {
            if (! Schema::hasColumn('perusahaan', 'usulan_latitude')) {
                $table->decimal('usulan_latitude', 10, 8)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('perusahaan', 'usulan_longitude')) {
                $table->decimal('usulan_longitude', 11, 8)->nullable()->after('usulan_latitude');
            }
            if (! Schema::hasColumn('perusahaan', 'usulan_koordinat_status')) {
                $table->string('usulan_koordinat_status', 20)->nullable()->after('usulan_longitude');
            }
            if (! Schema::hasColumn('perusahaan', 'usulan_koordinat_by_siswa')) {
                $table->unsignedBigInteger('usulan_koordinat_by_siswa')->nullable()->after('usulan_koordinat_status');
                $table->foreign('usulan_koordinat_by_siswa')
                    ->references('id_siswa')->on('siswa')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('perusahaan', 'usulan_koordinat_catatan')) {
                $table->text('usulan_koordinat_catatan')->nullable()->after('usulan_koordinat_by_siswa');
            }
            if (! Schema::hasColumn('perusahaan', 'koordinat_confirmed_by_guru')) {
                $table->unsignedBigInteger('koordinat_confirmed_by_guru')->nullable()->after('usulan_koordinat_catatan');
                $table->foreign('koordinat_confirmed_by_guru')
                    ->references('id_guru')->on('guru')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('perusahaan', 'koordinat_confirmed_by_dudi')) {
                $table->unsignedBigInteger('koordinat_confirmed_by_dudi')->nullable()->after('koordinat_confirmed_by_guru');
                $table->foreign('koordinat_confirmed_by_dudi')
                    ->references('id_pembimbing')->on('pembimbing_perusahaan')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('perusahaan', 'koordinat_confirmed_at')) {
                $table->timestamp('koordinat_confirmed_at')->nullable()->after('koordinat_confirmed_by_dudi');
            }
        });

        Schema::table('pkl', function (Blueprint $table) {
            if (! Schema::hasColumn('pkl', 'hari_kerja')) {
                $table->json('hari_kerja')->nullable()->after('tanggal_selesai');
            }
            if (! Schema::hasColumn('pkl', 'jam_masuk_jadwal')) {
                $table->string('jam_masuk_jadwal', 8)->nullable()->after('hari_kerja');
            }
            if (! Schema::hasColumn('pkl', 'jam_pulang_jadwal')) {
                $table->string('jam_pulang_jadwal', 8)->nullable()->after('jam_masuk_jadwal');
            }
            if (! Schema::hasColumn('pkl', 'jadwal_kerja_set_at')) {
                $table->timestamp('jadwal_kerja_set_at')->nullable()->after('jam_pulang_jadwal');
            }
            if (! Schema::hasColumn('pkl', 'jadwal_kerja_confirmed_by_dudi')) {
                $table->unsignedBigInteger('jadwal_kerja_confirmed_by_dudi')->nullable()->after('jadwal_kerja_set_at');
                $table->foreign('jadwal_kerja_confirmed_by_dudi')
                    ->references('id_pembimbing')->on('pembimbing_perusahaan')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pkl', function (Blueprint $table) {
            if (Schema::hasColumn('pkl', 'jadwal_kerja_confirmed_by_dudi')) {
                $table->dropForeign(['jadwal_kerja_confirmed_by_dudi']);
            }
            $dropCols = array_values(array_filter([
                'hari_kerja',
                'jam_masuk_jadwal',
                'jam_pulang_jadwal',
                'jadwal_kerja_set_at',
                'jadwal_kerja_confirmed_by_dudi',
            ], fn (string $col) => Schema::hasColumn('pkl', $col)));
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('perusahaan', function (Blueprint $table) {
            foreach (['usulan_koordinat_by_siswa', 'koordinat_confirmed_by_guru', 'koordinat_confirmed_by_dudi'] as $fkCol) {
                if (Schema::hasColumn('perusahaan', $fkCol)) {
                    $table->dropForeign([$fkCol]);
                }
            }
            $dropCols = array_values(array_filter([
                'usulan_latitude',
                'usulan_longitude',
                'usulan_koordinat_status',
                'usulan_koordinat_by_siswa',
                'usulan_koordinat_catatan',
                'koordinat_confirmed_by_guru',
                'koordinat_confirmed_by_dudi',
                'koordinat_confirmed_at',
            ], fn (string $col) => Schema::hasColumn('perusahaan', $col)));
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
