<script setup>
import { ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import logoSmk from "@/assets/images/biglogoSMK.png";

const props = defineProps({
    isMobileOpen: Boolean,
    sudahCheckIn: Boolean,
    presensiToday: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["closeMobileMenu", "openPresensi"]);
const page = usePage();

const todayState = () =>
    props.presensiToday?.state ||
    (props.sudahCheckIn ? "can_checkout" : "can_checkin");

// ================= STATE & NAVIGASI =================
const openPenilaian = ref(page.url.startsWith("/penilaian"));
const openJadwal = ref(page.url.startsWith("/jadwal"));
const openProfile = ref(page.url.startsWith("/profile"));
const isActive = (url) => page.url.startsWith(url);
const closeMobile = () => emit("closeMobileMenu");
const handleOpenPresensi = (mode) => {
    emit("closeMobileMenu");
    emit("openPresensi", mode);
};
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r flex flex-col transition-transform duration-300 ease-in-out md:translate-x-0 md:static md:inset-auto print:hidden"
        :class="isMobileOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <div class="flex items-center justify-between px-6 py-5">
            <div class="flex items-center gap-3">
                <img
                    :src="logoSmk"
                    alt="Logo SMK"
                    class="w-10 h-10 object-contain"
                />
                <div>
                    <h1 class="font-bold text-lg leading-tight">E-PKL</h1>
                    <p class="text-[11px] text-gray-500 font-medium">
                        SMKN 1 Majalengka
                    </p>
                </div>
            </div>
            <button
                type="button"
                @click="closeMobile"
                class="md:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                aria-label="Tutup menu"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="px-6 mb-4 space-y-2">
            <button
                v-if="todayState() === 'can_checkin'"
                @click="handleOpenPresensi('checkin')"
                class="w-full py-3 border-2 border-[#57C48D] text-[#57C48D] rounded-xl font-bold text-lg hover:bg-green-50 transition"
            >
                Check In
            </button>
            <button
                v-else-if="todayState() === 'can_checkout'"
                @click="handleOpenPresensi('checkout')"
                class="w-full py-3 border-2 border-red-500 text-red-500 rounded-xl font-bold text-lg hover:bg-red-50 transition"
            >
                Check Out
            </button>
            <div
                v-else-if="todayState() === 'completed'"
                class="w-full py-2.5 px-3 border border-emerald-200 bg-emerald-50 text-emerald-700 rounded-xl text-center"
            >
                <p class="font-bold text-sm">Presensi Hari Ini Selesai</p>
                <p
                    v-if="presensiToday?.jam_datang || presensiToday?.jam_pulang"
                    class="text-[11px] text-emerald-600 mt-0.5"
                >
                    {{ presensiToday.jam_datang || "-" }} –
                    {{ presensiToday.jam_pulang || "-" }}
                </p>
            </div>
            <div
                v-else-if="todayState() === 'blocked_by_status'"
                class="w-full py-2.5 px-3 border border-amber-200 bg-amber-50 text-amber-800 rounded-xl text-center"
            >
                <p class="font-bold text-sm">
                    Hari Ini: {{ presensiToday?.status || "Tercatat" }}
                </p>
                <p
                    v-if="presensiToday?.status_approval"
                    class="text-[11px] text-amber-700 capitalize mt-0.5"
                >
                    Status: {{ presensiToday.status_approval }}
                </p>
                <Link
                    v-if="presensiToday?.status_approval === 'rejected'"
                    href="/kehadiran"
                    @click="closeMobile"
                    class="inline-block mt-1 text-[11px] font-semibold text-[#039BE5] underline"
                >
                    Lihat &amp; Ajukan Ulang
                </Link>
            </div>
        </div>

        <hr class="mx-6 mb-4 border-gray-100" />

        <nav class="flex-1 px-4 space-y-1 overflow-y-auto custom-scrollbar">
            <Link
                href="/dashboard"
                @click="closeMobile"
                :class="['sidebar-link', isActive('/dashboard') && 'active']"
            >
                <Icon name="navigation/dashboard" class="w-5 h-5" />
                <span class="font-bold">Home</span>
            </Link>

            <Link
                href="/kehadiran"
                @click="closeMobile"
                :class="['sidebar-link', isActive('/kehadiran') && 'active']"
            >
                <Icon name="navigation/kalender" class="w-5 h-5" />
                <span class="font-bold">Sistem Kehadiran</span>
            </Link>

            <div class="space-y-1">
                <button
                    @click="openPenilaian = !openPenilaian"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <Icon name="navigation/penilaian" class="w-5 h-5" />
                        <span class="font-bold">Penilaian</span>
                    </div>
                    <span
                        class="transition-transform text-[10px]"
                        :class="openPenilaian && 'rotate-180'"
                        >▼</span
                    >
                </button>
                <div
                    v-show="openPenilaian"
                    class="ml-10 space-y-1 border-l-2 border-gray-50 pl-2"
                >
                    <Link
                        href="/penilaian/SinkronisasiCP"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/SinkronisasiCP' &&
                                'sub-active',
                        ]"
                        >Sinkronisasi CP</Link
                    >
                    <Link
                        href="/penilaian/SoftSkills"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/SoftSkills' &&
                                'sub-active',
                        ]"
                        >Nilai Soft Skill</Link
                    >
                    <Link
                        href="/penilaian/Keterampilan"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/Keterampilan' &&
                                'sub-active',
                        ]"
                        >Nilai Keterampilan</Link
                    >
                    <Link
                        href="/penilaian/KeterampilanBaru"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/KeterampilanBaru' &&
                                'sub-active',
                        ]"
                        >Nilai Ket.Baru</Link
                    >
                    <Link
                        href="/penilaian/Laporan"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/Laporan' && 'sub-active',
                        ]"
                        >Nilai Laporan</Link
                    >
                    <Link
                        href="/penilaian/akhir"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/akhir' && 'sub-active',
                        ]"
                        >Nilai Akhir</Link
                    >
                </div>
            </div>

            <Link
                href="/journal"
                @click="closeMobile"
                :class="['sidebar-link', isActive('/journal') && 'active']"
            >
                <Icon name="navigation/jurnal" class="w-5 h-5" />
                <span class="font-bold">Jurnal Harian</span>
            </Link>

            <Link
                href="/visit"
                @click="closeMobile"
                :class="['sidebar-link', isActive('/visit') && 'active']"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-5 h-5 shrink-0"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                </svg>
                <span class="font-bold">Visit Guru</span>
            </Link>

            <Link
                href="/bimbingan"
                @click="closeMobile"
                :class="['sidebar-link', isActive('/bimbingan') && 'active']"
            >
                <Icon name="navigation/bimbinglaporan" class="w-5 h-5" />
                <span class="font-bold">Bimbingan Laporan</span>
            </Link>

            <div class="space-y-1">
                <button
                    type="button"
                    @click="openJadwal = !openJadwal"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <Icon name="navigation/jadwal" class="w-5 h-5" />
                        <span class="font-bold">Jadwal</span>
                    </div>
                    <span
                        class="transition-transform text-[10px]"
                        :class="openJadwal && 'rotate-180'"
                        >▼</span
                    >
                </button>
                <div
                    v-show="openJadwal"
                    class="ml-10 space-y-1 border-l-2 border-gray-50 pl-2"
                >
                    <Link
                        href="/jadwal/jadwal-kegiatan"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/jadwal/jadwal-kegiatan' &&
                                'sub-active',
                        ]"
                        >Jadwal Kegiatan</Link
                    >
                    <Link
                        href="/jadwal/jadwal-pembekalan"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/jadwal/jadwal-pembekalan' &&
                                'sub-active',
                        ]"
                        >Jadwal Pembekalan</Link
                    >
                </div>
            </div>

            <div class="space-y-1">
                <button
                    type="button"
                    @click="openProfile = !openProfile"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <Icon name="navigation/profile" class="w-5 h-5" />
                        <span class="font-bold">Profile</span>
                    </div>
                    <span
                        class="transition-transform text-[10px]"
                        :class="openProfile && 'rotate-180'"
                        >▼</span
                    >
                </button>
                <div
                    v-show="openProfile"
                    class="ml-10 space-y-1 border-l-2 border-gray-50 pl-2"
                >
                    <Link
                        href="/profile"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url === '/profile' && 'sub-active',
                        ]"
                        >Profile Siswa</Link
                    >
                    <Link
                        href="/profile/perusahaan"
                        @click="closeMobile"
                        :class="[
                            'sub-link',
                            page.url.startsWith('/profile/perusahaan') &&
                                'sub-active',
                        ]"
                        >Profile Perusahaan</Link
                    >
                </div>
            </div>
        </nav>

        <div class="px-4 py-6 border-t mt-auto">
            <Link
                href="/logout"
                method="post"
                as="button"
                class="flex items-center gap-4 px-4 py-3 text-gray-600 hover:text-red-500 w-full transition font-bold"
            >
                <Icon name="navigation/logout" class="w-5 h-5" />
                <span class="text-sm">Log Out</span>
            </Link>
        </div>
    </aside>
</template>

<style scoped>
.sidebar-link {
    @apply flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-50 transition-all duration-200;
}
.active {
    @apply bg-[#DDF4FF] text-[#039BE5] !important;
}
.sub-link {
    @apply block px-3 py-2 text-sm font-medium text-gray-500 hover:text-blue-600 transition;
}
.sub-active {
    @apply text-[#039BE5] font-bold;
}
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #f1f1f1;
    border-radius: 10px;
}
</style>
