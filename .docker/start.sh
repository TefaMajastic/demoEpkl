#!/bin/sh
set -e

cd /var/www

mkdir -p /var/www/storage/app/public \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs \
    /var/www/bootstrap/cache \
    /var/www/database

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chmod 664 "$DB_FILE" 2>/dev/null || true
    chown www-data:www-data "$(dirname "$DB_FILE")" "$DB_FILE" 2>/dev/null || true
fi

if [ ! -L /var/www/public/storage ]; then
    php artisan storage:link || true
fi

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true
php artisan migrate --force

USER_COUNT=$(php -r '
require "/var/www/vendor/autoload.php";
$app = require "/var/www/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    echo \App\Models\User::count();
} catch (\Throwable $e) {
    echo "0";
}
' 2>/dev/null || echo "0")

SEED_MODE="${EPKL_SEED_MODE:-clean_rpl}"

if [ "$USER_COUNT" = "0" ]; then
    if [ "$SEED_MODE" = "demo_dummy" ]; then
        php artisan db:seed --force
        php artisan db:seed --class=PklSeeder --force
    else
        echo "[start-azure] Menginisialisasi mode bersih RPL (tanpa data dummy)..."
        php -r '
require "/var/www/vendor/autoload.php";
$app = require "/var/www/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

DB::transaction(function () {
    foreach (["siswa", "guru", "kaprodi", "pembimbing_dudi", "admin"] as $roleName) {
        Role::firstOrCreate(["role_name" => $roleName]);
    }

    $rpl = Jurusan::updateOrCreate(
        ["kode_jurusan" => "RPL"],
        [
            "nama_jurusan" => "Rekayasa Perangkat Lunak",
            "bidang_keahlian" => "Teknologi Informasi",
            "program_keahlian" => "Pengembangan Perangkat Lunak dan Gim",
        ]
    );

    if (DB::table("siswa")->count() === 0 && DB::table("guru")->count() === 0) {
        DB::table("jurusan")->where("id_jurusan", "!=", $rpl->id_jurusan)->delete();
    }

    if (PeriodePkl::count() === 0) {
        PeriodePkl::create([
            "nama_periode" => "Gelombang 1 E-PKL",
            "tahun_ajaran" => "2026/2027",
            "semester" => "Ganjil",
            "tanggal_mulai" => "2026-07-01",
            "tanggal_selesai" => "2026-12-31",
            "is_active" => true,
        ]);
    }

    $adminPass = env("ADMIN_DEFAULT_PASSWORD") ?: "password";
    $admin = User::firstOrCreate(
        ["username" => "admin_tefa"],
        [
            "password" => Hash::make($adminPass),
            "is_active" => true,
        ]
    );
    $roleAdmin = Role::where("role_name", "admin")->firstOrFail();
    $admin->roles()->syncWithoutDetaching([$roleAdmin->id_role]);
});
'
        php artisan db:seed --class=SinkronisasiCpSeeder --force || true
        php artisan db:seed --class=PenilaianMasterSeeder --force || true
    fi
else
    # Jangan jalankan JurusanSeeder agar jurusan non-RPL yang sudah dihapus tidak muncul kembali saat restart.
    php artisan db:seed --class=SinkronisasiCpSeeder --force || true
    php artisan db:seed --class=PenilaianMasterSeeder --force || true
fi

php artisan optimize:clear || true

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database 2>/dev/null || true
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ]; then
    chown www-data:www-data "$(dirname "$DB_DATABASE")" "$DB_DATABASE" 2>/dev/null || true
fi

php-fpm -D
exec nginx -g "daemon off;"
