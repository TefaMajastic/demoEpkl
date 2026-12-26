<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id('id_log');
                $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
                $table->string('nama_admin', 120);
                $table->string('aktivitas', 255);
                $table->string('target_data', 255)->nullable();
                $table->string('status', 30)->default('Berhasil');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('riwayat_pengalihan_pembimbing')) {
            Schema::create('riwayat_pengalihan_pembimbing', function (Blueprint $table) {
                $table->id('id_pengalihan');
                $table->foreignId('id_pkl')->constrained('pkl', 'id_pkl')->cascadeOnDelete();
                $table->foreignId('id_guru_lama')->nullable()->constrained('guru', 'id_guru')->nullOnDelete();
                $table->foreignId('id_guru_baru')->nullable()->constrained('guru', 'id_guru')->nullOnDelete();
                $table->foreignId('id_admin')->nullable()->constrained('users', 'id_user')->nullOnDelete();
                $table->string('alasan', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        Schema::table('guru', function (Blueprint $table) {
            if (! Schema::hasColumn('guru', 'alasan_nonaktif')) {
                $table->string('alasan_nonaktif', 255)->nullable()->after('status');
            }
        });

        Schema::table('pengajuan_perusahaan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_perusahaan', 'status_penempatan_admin')) {
                $table->string('status_penempatan_admin', 40)->nullable()->after('status_approval');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_perusahaan', function (Blueprint $table) {
            if (Schema::hasColumn('pengajuan_perusahaan', 'status_penempatan_admin')) {
                $table->dropColumn('status_penempatan_admin');
            }
        });

        Schema::table('guru', function (Blueprint $table) {
            if (Schema::hasColumn('guru', 'alasan_nonaktif')) {
                $table->dropColumn('alasan_nonaktif');
            }
        });

        Schema::dropIfExists('riwayat_pengalihan_pembimbing');
        Schema::dropIfExists('admin_activity_logs');
    }
};
