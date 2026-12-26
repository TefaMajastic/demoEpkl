<script setup>
/**
 * Komponen Dashboard Utama Siswa (Fitur DSH-01)
 * 
 * Menampilkan ringkasan informasi PKL siswa secara dinamis via Inertia Props:
 * 1. Salam pembuka dengan nama siswa yang sedang login.
 * 2. Kartu penempatan magang (Nama Perusahaan, Bidang Usaha, Mentor DUDI).
 * 3. Titik koordinat lokasi kantor (Latitude & Longitude) TERINTEGRASI LANGSUNG (EMBED) dengan Google Maps.
 * 4. Zero loading delay dengan props murni dari server-side Inertia.
 */
import { computed } from "vue";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import PklInitialSetupCard from "./Partials/PklInitialSetupCard.vue";

// =========================================================================
// 1. PROPS DARI BACKEND INERTIA (ZERO LOADING DELAY)
// =========================================================================
const props = defineProps({
    dashboardData: {
        type: Object,
        default: () => ({}),
    },
});

// URL Embed Google Maps interaktif langsung di dalam iframe dashboard
const mapEmbedUrl = computed(() => {
    if (props.dashboardData?.perusahaan?.map_embed_url) {
        return props.dashboardData.perusahaan.map_embed_url;
    }
    const p = props.dashboardData?.perusahaan;
    if (p?.latitude && p?.longitude) {
        return `https://maps.google.com/maps?q=${p.latitude},${p.longitude}&hl=id&z=15&output=embed`;
    }
    return null;
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="py-2 sm:py-6 sm:px-2 lg:px-4 max-w-7xl mx-auto space-y-6">
            
            <!-- ============================================================= -->
            <!-- SECTION 1: HEADER SAMBUTAN SISWA                              -->
            <!-- ============================================================= -->
            <div
                class="bg-white p-5 sm:p-8 rounded-[20px] shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4"
            >
                <div class="w-full md:w-auto">
                    <h1 class="text-3xl font-bold">
                        <span class="text-[#039BE5]">Hallo,</span>
                        {{ dashboardData?.siswa?.nama_lengkap || $page.props.auth?.user?.username || 'Siswa' }}!
                    </h1>
                    <p class="text-gray-500 text-lg mt-1">
                        Selamat datang di home page E - PKL anda!
                    </p>
                </div>

                <Link
                    :href="route('bimbingan.index')"
                    class="bg-[#039BE5] hover:bg-[#0288d1] text-white px-6 py-3 rounded-xl font-medium transition-colors w-full md:w-auto text-center"
                >
                    Konsultasi Laporan
                </Link>
            </div>

            <PklInitialSetupCard
                v-if="dashboardData?.has_penempatan && dashboardData?.perusahaan"
                :jadwal-kerja="dashboardData.jadwal_kerja || {}"
                :koordinat-usulan="dashboardData.perusahaan.koordinat_usulan || {}"
                :nama-perusahaan="dashboardData.perusahaan.nama"
            />

            <!-- ============================================================= -->
            <!-- SECTION 2: GRID KONTEN UTAMA                                  -->
            <!-- ============================================================= -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- KOLOM KIRI (LEBAR: 2 SPAN) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- KARTU PENEMPATAN MAGANG SISWA -->
                    <div
                        class="bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden"
                    >
                        <!-- Header Kartu -->
                        <div
                            class="p-4 border-b border-gray-100 flex items-center justify-between"
                        >
                            <div class="flex items-center gap-2">
                                <Icon
                                    name="info/perusahaan"
                                    class="h-6 w-6 text-[#039BE5]"
                                />
                                <h3 class="font-bold text-gray-700">
                                    Penempatan Magang Siswa
                                </h3>
                            </div>
                            <!-- Badge Live Map Info -->
                            <span v-if="dashboardData?.perusahaan?.latitude" class="text-xs text-emerald-600 font-semibold bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-100 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live Peta Aktif
                            </span>
                        </div>

                        <!-- Konten Saat Siswa Telah Memiliki Penempatan Magang -->
                        <div
                            v-if="dashboardData?.has_penempatan && dashboardData?.perusahaan"
                            class="p-6 flex flex-col md:flex-row justify-between gap-6 items-stretch"
                        >
                            <!-- Kolom Informasi Rincian Perusahaan & Mentor -->
                            <div class="space-y-4 flex-1 flex flex-col justify-between">
                                <div class="space-y-2">
                                    <!-- Nama Perusahaan / DUDI -->
                                    <h2 class="text-2xl font-black text-gray-900 leading-snug">
                                        {{ dashboardData.perusahaan.nama }}
                                    </h2>
                                    
                                    <!-- Nama Mentor Lapangan Industri -->
                                    <p class="text-gray-600 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-sm font-medium">
                                        <Icon
                                            name="info/peapol"
                                            class="h-4 w-4 text-[#039BE5] flex-shrink-0"
                                        />
                                        <span class="whitespace-nowrap shrink-0">Mentor:</span>
                                        <span class="text-gray-900 font-semibold">
                                            {{ dashboardData.mentor?.nama || 'Belum ditentukan' }}
                                        </span>
                                        <span v-if="dashboardData.mentor?.jabatan" class="text-xs text-gray-400">
                                            ({{ dashboardData.mentor.jabatan }})
                                        </span>
                                    </p>

                                    <!-- Alamat Perusahaan -->
                                    <p v-if="dashboardData.perusahaan.alamat" class="text-xs text-gray-500 line-clamp-2">
                                        {{ dashboardData.perusahaan.alamat }}
                                    </p>
                                </div>

                                <!-- Bidang Usaha & Jadwal Kerja -->
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-block bg-sky-50 text-[#039BE5] border border-sky-100 text-xs font-bold px-3 py-1 rounded-md uppercase tracking-wider"
                                    >
                                        {{ dashboardData.perusahaan.bidang_usaha }}
                                    </span>
                                    <span
                                        v-if="dashboardData.jadwal_kerja?.is_configured"
                                        class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold px-3 py-1 rounded-md"
                                    >
                                        Jadwal: {{ dashboardData.jadwal_kerja.hari_kerja_label }}<template v-if="dashboardData.jadwal_kerja.jam_masuk && dashboardData.jadwal_kerja.jam_pulang"> ({{ dashboardData.jadwal_kerja.jam_masuk }}–{{ dashboardData.jadwal_kerja.jam_pulang }})</template>
                                    </span>
                                </div>

                                <!-- Tombol Buka Lokasi di Google Maps & Koordinat GPS -->
                                <div class="pt-2 flex flex-wrap items-center gap-3">
                                    <a
                                        v-if="dashboardData.perusahaan.google_maps_url"
                                        :href="dashboardData.perusahaan.google_maps_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 text-[#039BE5] border border-[#039BE5] hover:bg-sky-50 px-4 py-2 rounded-lg text-sm font-bold transition-colors"
                                    >
                                        <span>Lihat Peta Lengkap</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                    
                                    <!-- Koordinat GPS Badge -->
                                    <span
                                        v-if="dashboardData.perusahaan.latitude && dashboardData.perusahaan.longitude"
                                        class="text-xs text-gray-500 font-mono bg-gray-50 border border-gray-200 px-2.5 py-1.5 rounded-lg"
                                        title="Koordinat Lintang dan Bujur Kantor"
                                    >
                                        📍 {{ Number(dashboardData.perusahaan.latitude).toFixed(4) }}, {{ Number(dashboardData.perusahaan.longitude).toFixed(4) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Box Peta Interaktif Langsung (Embedded Google Maps iFrame) -->
                            <div class="w-full md:w-80 h-52 md:h-auto min-h-[200px] rounded-xl overflow-hidden border border-gray-200 shadow-sm relative flex-shrink-0 bg-gray-100">
                                <iframe
                                    v-if="mapEmbedUrl"
                                    :src="mapEmbedUrl"
                                    width="100%"
                                    height="100%"
                                    style="border:0;"
                                    allowfullscreen=""
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    class="w-full h-full min-h-[200px]"
                                    title="Peta Interaktif Lokasi Kantor"
                                ></iframe>
                                
                                <div
                                    v-else
                                    class="w-full h-full min-h-[200px] flex flex-col items-center justify-center p-4 text-center text-gray-400 space-y-2"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="text-xs font-medium">Titik koordinat GPS belum diatur</span>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State: Ketika Siswa Belum Memiliki Penempatan Resmi -->
                        <div v-else class="p-8 text-center space-y-3">
                            <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h4 class="text-base font-bold text-gray-800">Belum Ada Penempatan Magang Aktif</h4>
                            <p class="text-sm text-gray-500 max-w-md mx-auto">
                                Anda belum terdaftar di perusahaan mitra atau tahap verifikasi lanjutan masih berlangsung.
                            </p>
                            <div class="pt-2">
                                <Link
                                    :href="route('prapkl.validasi')"
                                    class="text-sm font-semibold text-[#039BE5] hover:underline"
                                >
                                    Periksa Status Pra-PKL &rarr;
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU SURAT IZIN -->
                    <div
                        class="bg-white rounded-[20px] shadow-sm border border-gray-100"
                    >
                        <div
                            class="p-4 border-b border-gray-100 flex items-center gap-2"
                        >
                            <Icon
                                name="info/surat"
                                class="h-6 w-6 text-[#039BE5]"
                            />
                            <h3 class="font-bold text-gray-700">Surat Izin</h3>
                        </div>
                        <div class="p-8 flex flex-wrap gap-4">
                            <Link
                                :href="route('kehadiran.izin')"
                                class="flex items-center gap-2 bg-[#039BE5] hover:bg-[#0288d1] text-white px-6 py-3 rounded-xl font-medium transition-colors"
                            >
                                <Icon name="navigation/surat" class="h-5 w-5" />
                                Isi Surat Izin
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN (LEBAR: 1 SPAN) -->
                <div
                    class="bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden self-start"
                >
                    <div
                        class="p-4 border-b border-gray-100 flex items-center gap-2"
                    >
                        <Icon
                            name="info/jadwal"
                            class="h-6 w-6 text-[#039BE5]"
                        />
                        <h3 class="font-bold text-gray-700">Jadwal E-pkl</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <Link
                            :href="route('jadwal.kegiatan')"
                            class="w-full bg-[#039BE5] text-white py-4 rounded-xl font-poppins text-lg transition block text-center"
                        >
                            Jadwal Kegiatan
                        </Link>

                        <Link
                            :href="route('jadwal.pembekalan')"
                            class="w-full bg-[#039BE5] text-white py-4 rounded-xl font-poppins text-lg transition block text-center"
                        >
                            Jadwal Pembekalan
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
