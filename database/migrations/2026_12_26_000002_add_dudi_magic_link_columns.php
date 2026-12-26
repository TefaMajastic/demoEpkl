<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken()->nullable();
            }
        });

        Schema::table('pembimbing_perusahaan', function (Blueprint $table) {
            if (! Schema::hasColumn('pembimbing_perusahaan', 'access_token_hash')) {
                $table->string('access_token_hash', 64)->nullable()->unique()->after('jabatan');
            }
            if (! Schema::hasColumn('pembimbing_perusahaan', 'access_token_expires_at')) {
                $table->timestamp('access_token_expires_at')->nullable()->after('access_token_hash');
            }
            if (! Schema::hasColumn('pembimbing_perusahaan', 'pin_hash')) {
                $table->string('pin_hash', 255)->nullable()->after('access_token_expires_at');
            }
            if (! Schema::hasColumn('pembimbing_perusahaan', 'last_accessed_at')) {
                $table->timestamp('last_accessed_at')->nullable()->after('pin_hash');
            }
            if (! Schema::hasColumn('pembimbing_perusahaan', 'last_accessed_ip')) {
                $table->string('last_accessed_ip', 45)->nullable()->after('last_accessed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken()->nullable();
            }
        });

        Schema::table('pembimbing_perusahaan', function (Blueprint $table) {
            if (Schema::hasColumn('pembimbing_perusahaan', 'access_token_hash')) {
                $table->dropUnique(['access_token_hash']);
            }
            $dropCols = array_values(array_filter([
                'access_token_hash',
                'access_token_expires_at',
                'pin_hash',
                'last_accessed_at',
                'last_accessed_ip',
            ], fn (string $col) => Schema::hasColumn('pembimbing_perusahaan', $col)));
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'remember_token')) {
                $table->dropColumn('remember_token');
            }
        });
    }
};
