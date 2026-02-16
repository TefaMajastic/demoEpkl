<script setup>
import { ref, nextTick } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import logoSmk from "@/assets/images/biglogoSMK.png";

defineProps({
    isMobileOpen: Boolean,
});

const emit = defineEmits(["closeMobileMenu"]);

const page = usePage();

const openPenilaian = ref(true);
const openJadwal = ref(false);
const openProfile = ref(false);

const isActive = (url) => page.url.startsWith(url);

// ================= PRESENSI =================
const showParafModal = ref(false);
const mode = ref("checkin");
const sudahCheckIn = ref(false);

// ================= CANVAS =================
const canvasSiswa = ref(null);
const canvasPembimbing = ref(null);

let ctxSiswa = null;
let ctxPembimbing = null;

let drawing = false;
let targetCtx = null;
let activeCanvas = null;

const initCanvas = () => {
    if (!canvasSiswa.value || !canvasPembimbing.value) return;

    ctxSiswa = canvasSiswa.value.getContext("2d");
    ctxPembimbing = canvasPembimbing.value.getContext("2d");

    [ctxSiswa, ctxPembimbing].forEach((c) => {
        c.lineWidth = 2;
        c.lineCap = "round";
    });
};

const bukaParaf = async (tipe) => {
    mode.value = tipe;
    showParafModal.value = true;

    await nextTick();
    initCanvas();
};

const start = (e, who) => {
    drawing = true;
    activeCanvas = who === "siswa" ? canvasSiswa.value : canvasPembimbing.value;
    targetCtx = who === "siswa" ? ctxSiswa : ctxPembimbing;

    if (!activeCanvas || !targetCtx) return;

    const rect = activeCanvas.getBoundingClientRect();
    targetCtx.beginPath();
    targetCtx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
};

const draw = (e) => {
    if (!drawing || !activeCanvas || !targetCtx) return;

    const rect = activeCanvas.getBoundingClientRect();
    targetCtx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
    targetCtx.stroke();
};

const stop = () => {
    drawing = false;
};

const clearSiswa = () => {
    if (!ctxSiswa) return;
    ctxSiswa.clearRect(0, 0, canvasSiswa.value.width, canvasSiswa.value.height);
};

const clearPembimbing = () => {
    if (!ctxPembimbing) return;
    ctxPembimbing.clearRect(
        0,
        0,
        canvasPembimbing.value.width,
        canvasPembimbing.value.height,
    );
};

const isSigned = () => {
    if (!canvasSiswa.value || !canvasPembimbing.value) return false;

    const blank = document.createElement("canvas");
    blank.width = canvasSiswa.value.width;
    blank.height = canvasSiswa.value.height;

    return (
        canvasSiswa.value.toDataURL() !== blank.toDataURL() &&
        canvasPembimbing.value.toDataURL() !== blank.toDataURL()
    );
};

const submitParaf = () => {
    if (!isSigned()) return;

    sudahCheckIn.value = mode.value !== "checkout";
    showParafModal.value = false;
};
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r flex flex-col transition-transform duration-300 ease-in-out md:translate-x-0 md:static md:inset-auto"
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
        </div>

        <div class="px-6 mb-4">
            <button
                v-if="!sudahCheckIn"
                @click="bukaParaf('checkin')"
                class="w-full py-3 border-2 border-[#57C48D] text-[#57C48D] rounded-xl font-bold text-lg hover:bg-green-50 transition duration-200"
            >
                Check In
            </button>

            <button
                v-else
                @click="bukaParaf('checkout')"
                class="w-full py-3 border-2 border-red-500 text-red-500 rounded-xl font-bold text-lg hover:bg-red-50 transition duration-200"
            >
                Check Out
            </button>
        </div>

        <hr class="mx-6 mb-4 border-gray-100" />

        <nav class="flex-1 px-4 space-y-1 overflow-y-auto custom-scrollbar">
            <Link
                href="/dashboard"
                :class="['sidebar-link', isActive('/dashboard') && 'active']"
            >
                <div class="w-5 h-5 flex-shrink-0">
                    <Icon name="navigation/dashboard" />
                </div>
                <span class="font-bold">Home</span>
            </Link>

            <Link
                href="/kehadiran"
                :class="['sidebar-link', isActive('/kehadiran') && 'active']"
            >
                <div class="w-5 h-5 flex-shrink-0">
                    <Icon name="navigation/kalender" />
                </div>
                <span class="font-bold">Sistem Kehadiran</span>
            </Link>

            <div class="space-y-1">
                <button
                    @click="openPenilaian = !openPenilaian"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <div class="w-5 h-5 flex-shrink-0">
                            <Icon name="navigation/penilaian" />
                        </div>
                        <span class="font-bold">Penilaian</span>
                    </div>
                    <span
                        class="transition-transform duration-200 text-[10px]"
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
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/SinkronisasiCP' &&
                                'sub-active',
                        ]"
                        >Sinkronisasi CP</Link
                    >
                    <Link
                        href="/penilaian/SoftSkills"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/SoftSkills' &&
                                'sub-active',
                        ]"
                        >Nilai Soft Skill</Link
                    >
                    <Link
                        href="/penilaian/Keterampilan"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/Keterampilan' &&
                                'sub-active',
                        ]"
                        >Nilai Keterampilan</Link
                    >
                    <Link
                        href="/penilaian/KeterampilanBaru"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/KeterampilanBaru' &&
                                'sub-active',
                        ]"
                        >Nilai Ket.Baru</Link
                    >
                    <Link
                        href="/penilaian/Laporan"
                        :class="[
                            'sub-link',
                            page.url === '/penilaian/Laporan' && 'sub-active',
                        ]"
                        >Nilai Laporan</Link
                    >
                    <Link
                        href="/penilaian/akhir"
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
                :class="['sidebar-link', isActive('/journal') && 'active']"
            >
                <div class="w-5 h-5 flex-shrink-0">
                    <Icon name="navigation/jurnal" />
                </div>
                <span class="font-bold">Jurnal Harian</span>
            </Link>

            <Link
                href="/bimbingan"
                :class="['sidebar-link', isActive('/bimbingan') && 'active']"
            >
                <div class="w-5 h-5 flex-shrink-0">
                    <Icon name="navigation/bimbinglaporan" />
                </div>
                <span class="font-bold">Bimbingan Laporan</span>
            </Link>

            <div class="space-y-1">
                <button
                    @click="openJadwal = !openJadwal"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <div class="w-5 h-5 flex-shrink-0">
                            <Icon name="navigation/jadwal" />
                        </div>
                        <span class="font-bold">Jadwal</span>
                    </div>
                    <span
                        class="transition-transform duration-200 text-[10px]"
                        :class="openJadwal && 'rotate-180'"
                        >▼</span
                    >
                </button>
                <div
                    v-show="openJadwal"
                    class="ml-10 space-y-1 border-l-2 border-gray-50 pl-2"
                >
                    <Link
                        href="/jadwal/Jkegiatan"
                        :class="[
                            'sub-link',
                            page.url === '/jadwal/jadwal-kegiatan' &&
                                'sub-active',
                        ]"
                        >Edit J. Kegiatan</Link
                    >
                    <Link
                        href="/jadwal/Jpembekalan"
                        :class="[
                            'sub-link',
                            page.url === '/jadwal/jadwal-pembekalan' &&
                                'sub-active',
                        ]"
                        >Edit J. Pembekalan</Link
                    >
                </div>
            </div>

            <div class="space-y-1">
                <button
                    @click="openProfile = !openProfile"
                    class="sidebar-link w-full justify-between"
                >
                    <div class="flex items-center gap-4">
                        <div class="w-5 h-5 flex-shrink-0">
                            <Icon name="navigation/profile" />
                        </div>
                        <span class="font-bold">Profile</span>
                    </div>
                    <span
                        class="transition-transform duration-200 text-[10px]"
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
                        :class="[
                            'sub-link',
                            page.url === '/profile' && 'sub-active',
                        ]"
                        >Profile Siswa</Link
                    >
                    <Link
                        href="/profile/perusahaan"
                        :class="[
                            'sub-link',
                            page.url === '/profile/perusahaan' && 'sub-active',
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
                <div class="w-5 h-5 flex-shrink-0">
                    <Icon name="navigation/logout" />
                </div>
                <span class="text-sm">Log Out</span>
            </Link>
        </div>
    </aside>
    <div
        v-if="showParafModal"
        class="fixed inset-0 z-[99999] flex items-center justify-center"
    >
        <!-- background -->
        <div
            class="absolute inset-0 bg-black/50 backdrop-blur-sm"
            @click="showParafModal = false"
        ></div>

        <!-- konten modal -->
        <div
            class="relative bg-white w-[500px] rounded-xl p-6 space-y-5 shadow-2xl"
        >
            <h2 class="font-bold text-lg text-center">
                {{ mode === "checkin" ? "Paraf Check In" : "Paraf Check Out" }}
            </h2>

            <!-- Siswa -->
            <div>
                <p class="font-semibold mb-2">Paraf Siswa</p>
                <canvas
                    ref="canvasSiswa"
                    width="450"
                    height="120"
                    class="border rounded-lg w-full bg-white"
                    @mousedown="(e) => start(e, 'siswa')"
                    @mousemove="draw"
                    @mouseup="stop"
                    @mouseleave="stop"
                />

                <button @click="clearSiswa" class="text-sm text-red-500 mt-1">
                    Hapus
                </button>
            </div>

            <!-- Pembimbing -->
            <div>
                <p class="font-semibold mb-2">Paraf Pembimbing</p>
                <canvas
                    ref="canvasPembimbing"
                    width="450"
                    height="120"
                    class="border rounded-lg w-full bg-white"
                    @mousedown="(e) => start(e, 'pembimbing')"
                    @mousemove="draw"
                    @mouseup="stop"
                    @mouseleave="stop"
                />

                <button
                    @click="clearPembimbing"
                    class="text-sm text-red-500 mt-1"
                >
                    Hapus
                </button>
            </div>

            <button
                @click="submitParaf"
                :disabled="!isSigned()"
                class="w-full py-2 rounded-lg font-bold text-white transition"
                :class="
                    isSigned() ? 'bg-blue-500 hover:bg-blue-600' : 'bg-gray-300'
                "
            >
                Konfirmasi
            </button>

            <button
                @click="showParafModal = false"
                class="w-full text-sm text-gray-500"
            >
                Batal
            </button>
        </div>
    </div>
</template>

<style scoped>
.sidebar-link {
    @apply flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-50 transition-all duration-200;
}

/* Kembali ke fitur sebelumnya: merubah background saat aktif */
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
