<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    stats: {
        type: Object,
        default: null,
    },
    activities: {
        type: Array,
        default: null,
    },
    guruInfo: {
        type: Object,
        default: null,
    },
    tahunAjaran: {
        type: String,
        default: "2026/2027",
    },
    isKaprodi: {
        type: Boolean,
        default: false,
    },
    isAdmin: {
        type: Boolean,
        default: false,
    },
    demoReset: {
        type: Object,
        default: () => ({ enabled: false, todayLabel: null, students: [] }),
    },
});

const currentPage = ref(1);
const perPage = 4;

const profile = computed(() => props.guruInfo ?? guruPrototypeState.profile);
const activityRows = computed(
    () => props.activities ?? guruPrototypeState.recentActivities,
);

const computedStats = computed(() => {
    if (props.stats) return props.stats;
    const students = guruPrototypeState.students;
    const companies = new Set(
        students
            .map((s) => s.perusahaan)
            .filter((p) => p && p !== "Belum ditetapkan"),
    );
    return {
        totalSiswa: 24,
        totalPerusahaan: Math.max(6, companies.size),
        sedangPkl: 18,
        praPklPending: guruPrototypeState.praPklList.filter(
            (p) => p.status === "Pending" || p.status === "Under Review",
        ).length,
        izinPending: guruPrototypeState.izinRequests.filter(
            (r) => r.status === "Menunggu approval",
        ).length,
        laporanUploaded: guruPrototypeState.laporanList.filter(
            (l) => l.statusUpload === "Terunggah",
        ).length,
        remedialCount: guruPrototypeState.penilaianList.filter(
            (n) => n.statusKelulusan === "Remedial",
        ).length,
    };
});

const kpiRow1 = computed(() => [
    {
        value: computedStats.value.totalSiswa,
        label: "Total Siswa Bimbingan",
        sub: "Siswa dalam penugasan Anda",
        icon: "users",
        href: "/guru/siswa",
    },
    {
        value: computedStats.value.sedangPkl,
        label: "Siswa Sedang PKL",
        sub: `Aktif di ${computedStats.value.totalPerusahaan} perusahaan mitra`,
        icon: "users",
        href: "/guru/siswa?status=Sedang+PKL",
    },
    {
        value: computedStats.value.praPklPending,
        label: "Pra-PKL Menunggu Review",
        sub: "Periksa kelengkapan dokumen",
        icon: "file",
        href: "/guru/antrean",
    },
]);

const kpiRow2 = computed(() => [
    {
        value: computedStats.value.izinPending,
        label: "Izin/Sakit Menunggu Approval",
        sub: "Butuh keputusan Anda",
        icon: "calendar",
        href: "/guru/presensi?tab=izin",
    },
    {
        value: computedStats.value.laporanUploaded,
        label: "Laporan PKL Terunggah",
        sub: "Pantau berkas & penilaian laporan",
        icon: "file",
        href: "/guru/laporan",
    },
    {
        value: computedStats.value.remedialCount,
        label: "Siswa Memerlukan Remedial",
        sub: "Pantau tindak lanjut evaluasi",
        icon: "grad",
        href: "/guru/penilaian?status=Remedial",
    },
]);

const quickActions = [
    { label: "Periksa Pra-PKL", href: "/guru/antrean" },
    { label: "Approval Izin/Sakit", href: "/guru/presensi?tab=izin" },
    { label: "Lihat Jurnal Siswa", href: "/guru/jurnal" },
    { label: "Input Monitoring Visit", href: "/guru/visit/create" },
    { label: "Lihat Laporan PKL", href: "/guru/laporan" },
];

const pagedActivities = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return activityRows.value.slice(start, start + perPage);
});

const pendingFollowUpCount = computed(
    () =>
        computedStats.value.praPklPending +
        computedStats.value.izinPending +
        computedStats.value.laporanUploaded,
);

const demoResetEnabled = computed(() => Boolean(props.demoReset?.enabled));
const demoStudents = computed(() => props.demoReset?.students ?? []);
const selectedResetPklId = ref(demoStudents.value[0]?.id_pkl ?? "");

watch(demoStudents, (list) => {
    if (!list.length) {
        selectedResetPklId.value = "";
        return;
    }
    const stillExists = list.some(
        (s) => Number(s.id_pkl) === Number(selectedResetPklId.value),
    );
    if (!stillExists) {
        selectedResetPklId.value = list[0].id_pkl;
    }
});

const selectedResetStudent = computed(
    () =>
        demoStudents.value.find(
            (s) => Number(s.id_pkl) === Number(selectedResetPklId.value),
        ) ?? null,
);

const pendingResetAction = ref(null);
const resettingDemo = ref(false);

const resetModuleCards = computed(() => {
    const s = selectedResetStudent.value;
    if (!s) return [];
    return [
        {
            module: "presensi_hari_ini",
            title: "Reset Presensi Hari Ini",
            desc: `Hapus check-in/out & izin tanggal ${props.demoReset?.todayLabel || "hari ini"} agar tombol Check In aktif lagi.`,
            status: s.todayAbsensiLabel,
            active: s.todayAbsensiExists,
        },
        {
            module: "presensi_semua",
            title: "Reset Semua Riwayat Presensi",
            desc: "Hapus seluruh riwayat absensi & lampiran foto siswa ini.",
            status: `${s.totalAbsensi} catatan`,
            active: s.totalAbsensi > 0,
        },
        {
            module: "jurnal_hari_ini",
            title: "Reset Jurnal Hari Ini",
            desc: "Hapus entri logbook jurnal tanggal hari ini agar bisa diinput ulang.",
            status: s.todayJurnalExists ? "Sudah diisi hari ini" : "Belum diisi",
            active: s.todayJurnalExists,
        },
        {
            module: "visit_hari_ini",
            title: "Reset Monitoring Visit Hari Ini",
            desc: `Buka kunci input visit hari ini untuk ${s.perusahaan}.`,
            status: s.todayVisitExists ? `${s.todayVisitCount} visit hari ini` : "Belum ada visit",
            active: s.todayVisitExists,
        },
        {
            module: "pengesahan_kelulusan",
            title: "Reset Pengesahan Yudisium",
            desc: "Buka kunci Lulus/Remedial Kaprodi (PDF & nilai rubrik tetap aman).",
            status: s.isRatified ? s.ratifiedLabel : "Belum disahkan",
            active: s.isRatified,
        },
        {
            module: "laporan_dan_nilai",
            title: "Reset PDF Laporan & Nilai Guru",
            desc: "Hapus file PDF laporan aktif, 9 skor rubrik Guru, & status yudisium.",
            status: `${s.hasPdf ? "PDF ada" : "Tanpa PDF"} • ${s.reportScoreCount}/9 skor`,
            active: s.hasPdf || s.reportScoreCount > 0 || s.isRatified,
        },
        {
            module: "sinkronisasi_cp",
            title: "Reset Sinkronisasi CP",
            desc: "Kosongkan 4 uraian teks pekerjaan DU/DI milik siswa.",
            status: `${s.cpFilledCount}/4 terisi`,
            active: s.cpFilledCount > 0,
        },
    ];
});

const openResetConfirm = (action) => {
    if (!selectedResetStudent.value || resettingDemo.value) return;
    pendingResetAction.value = action;
};

const executeDemoReset = () => {
    if (!selectedResetStudent.value || !pendingResetAction.value) return;
    router.post(
        "/guru/demo-reset",
        {
            id_pkl: selectedResetStudent.value.id_pkl,
            module: pendingResetAction.value.module,
        },
        {
            preserveScroll: true,
            onStart: () => {
                resettingDemo.value = true;
            },
            onFinish: () => {
                resettingDemo.value = false;
                pendingResetAction.value = null;
            },
        },
    );
};
</script>

<template>
    <GuruLayout
        title="Dashboard"
        description="Ringkasan bimbingan, aktivitas, dan pekerjaan Anda hari ini."
        breadcrumb="Dashboard"
        active-nav="dashboard"
        :wide="demoResetEnabled"
    >
        <div
            :class="
                demoResetEnabled
                    ? 'grid grid-cols-1 xl:grid-cols-[1fr_340px] gap-6 items-start'
                    : 'flex flex-col gap-[24px]'
            "
        >
            <div class="flex flex-col gap-[24px] min-w-0">
        <!-- Hero Selamat Datang -->
        <section
            class="rounded-[12px] bg-[#E1F5FE] p-5 sm:p-[26px] flex flex-col lg:flex-row lg:items-center justify-between gap-6"
        >
            <div class="flex flex-col gap-[10px]">
                <span
                    class="text-[10px] font-semibold tracking-wider uppercase text-[#0277BD]"
                >
                    TAHUN AKADEMIK {{ props.tahunAjaran }}
                </span>
                <h2
                    class="text-[21px] sm:text-[23px] font-semibold text-[#263238] leading-snug"
                >
                    Selamat Datang, Bapak/Ibu Guru!
                </h2>
                <p class="text-[12px] text-[#607D8B] leading-[1.55] max-w-xl">
                    Pantau perkembangan dan aktivitas siswa PKL Anda melalui satu
                    dashboard.
                </p>
            </div>

            <div
                class="rounded-[10px] bg-white p-[18px] w-full lg:w-[295px] shrink-0 flex flex-col gap-[6px] border border-[#E0E7ED]/70"
            >
                <p class="text-[15px] font-semibold text-[#263238]">
                    {{ profile.nama_guru }}
                </p>
                <p class="text-[11px] text-[#607D8B]">
                    NIP {{ profile.nomor_induk_kepegawaian }}
                </p>
                <p class="text-[10px] text-[#607D8B]">
                    {{ profile.jabatan || "Guru Pembimbing Sekolah" }}
                </p>
                <p class="text-[11px] font-medium text-[#0277BD] pt-0.5">
                    {{ computedStats.totalSiswa }} siswa bimbingan •
                    {{ computedStats.totalPerusahaan }} perusahaan
                </p>
            </div>
        </section>

        <!-- Ringkasan KPI (2 rows x 3 cards) -->
        <div class="flex flex-col gap-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <Link
                    v-for="card in kpiRow1"
                    :key="card.label"
                    :href="card.href"
                    class="group rounded-[10px] bg-white border border-[#E0E7ED] p-5 flex items-start gap-4 hover:border-[#039BE5] transition"
                >
                    <div
                        class="w-[58px] shrink-0 rounded-[10px] bg-[#E1F5FE] py-2 px-2 flex items-center justify-center"
                    >
                        <span
                            class="text-[26px] font-semibold text-[#0277BD] leading-[1.3]"
                        >
                            {{ card.value }}
                        </span>
                    </div>
                    <div class="min-w-0 flex flex-col gap-1">
                        <GuruIcon
                            :name="card.icon"
                            :size="18"
                            class="text-[#607D8B] group-hover:text-[#039BE5] transition"
                        />
                        <p class="text-[11px] font-medium text-[#263238] leading-snug">
                            {{ card.label }}
                        </p>
                        <p class="text-[10px] text-[#607D8B]">
                            {{ card.sub }}
                        </p>
                    </div>
                </Link>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <Link
                    v-for="card in kpiRow2"
                    :key="card.label"
                    :href="card.href"
                    class="group rounded-[10px] bg-white border border-[#E0E7ED] p-5 flex items-start gap-4 hover:border-[#039BE5] transition"
                >
                    <div
                        class="w-[58px] shrink-0 rounded-[10px] bg-[#E1F5FE] py-2 px-2 flex items-center justify-center"
                    >
                        <span
                            class="text-[26px] font-semibold text-[#0277BD] leading-[1.3]"
                        >
                            {{ card.value }}
                        </span>
                    </div>
                    <div class="min-w-0 flex flex-col gap-1">
                        <GuruIcon
                            :name="card.icon"
                            :size="18"
                            class="text-[#607D8B] group-hover:text-[#039BE5] transition"
                        />
                        <p class="text-[11px] font-medium text-[#263238] leading-snug">
                            {{ card.label }}
                        </p>
                        <p class="text-[10px] text-[#607D8B]">
                            {{ card.sub }}
                        </p>
                    </div>
                </Link>
            </div>
        </div>

        <!-- Akses cepat -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">
                    Akses cepat
                </h2>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    Selesaikan pekerjaan rutin Anda dengan lebih mudah.
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <Link
                    v-for="qa in quickActions"
                    :key="qa.label"
                    :href="qa.href"
                    class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] hover:border-[#039BE5]/40 transition"
                >
                    <span>{{ qa.label }}</span>
                    <GuruIcon name="arrow-up-right" :size="14" />
                </Link>
            </div>
        </section>

        <!-- Aktivitas terbaru -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Aktivitas terbaru
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[125px]">
                                Tanggal
                            </th>
                            <th class="py-2.5 px-3 w-[180px]">Nama siswa</th>
                            <th class="py-2.5 px-3 w-[150px]">Jenis aktivitas</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[150px]">
                                Status
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="row in pagedActivities"
                            :key="row.id"
                            @click="row.href && router.visit(row.href)"
                            class="hover:bg-[#F5F8FA]/80 cursor-pointer transition"
                        >
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.tanggal }}
                            </td>
                            <td class="py-3 px-3 font-medium text-[#263238]">
                                {{ row.nama }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                <GuruBadge
                                    v-if="row.jenis === 'Pra-PKL'"
                                    status="Pra-PKL"
                                />
                                <span v-else>{{ row.jenis }}</span>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.keterangan }}
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.status" />
                            </td>
                        </tr>
                        <tr v-if="pagedActivities.length === 0">
                            <td
                                colspan="5"
                                class="py-8 text-center text-[#607D8B]"
                            >
                                Belum ada aktivitas bimbingan terbaru.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="activityRows.length"
                :per-page="perPage"
                item-label="data"
            />
        </section>

        <!-- Informasi bawah -->
        <GuruInfoBanner>
            Ada {{ pendingFollowUpCount }} pengajuan dan laporan yang perlu
            ditindaklanjuti. Prioritaskan pengajuan izin untuk memastikan rekap
            presensi tetap akurat.
        </GuruInfoBanner>
            </div>

            <!-- Kolom Kanan Khusus Mode Demo / Presentasi -->
            <aside
                v-if="demoResetEnabled"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4 xl:sticky xl:top-[104px]"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-[5px] bg-amber-50 border border-amber-200 text-[10px] font-semibold uppercase tracking-wide text-amber-800"
                        >
                            Mode Presentasi
                        </span>
                        <h2 class="text-[15px] font-semibold text-[#263238] mt-1.5">
                            Reset Data Uji Coba
                        </h2>
                        <p class="text-[11px] text-[#607D8B] mt-0.5 leading-snug">
                            Reset spesifik per siswa &amp; fitur agar demo bisa diulang tanpa error. Data Pra-PKL diabaikan.
                        </p>
                    </div>
                    <div class="p-2 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] shrink-0">
                        <GuruIcon name="refresh" :size="18" />
                    </div>
                </div>

                <div v-if="demoStudents.length === 0" class="rounded-[8px] bg-[#F5F8FA] p-4 text-[11px] text-[#607D8B]">
                    Belum ada siswa PKL aktif dalam cakupan akun ini.
                </div>

                <template v-else>
                    <div class="flex flex-col gap-1.5">
                        <label
                            for="demo-reset-student"
                            class="text-[11px] font-semibold text-[#263238]"
                        >
                            Pilih Siswa Target
                        </label>
                        <select
                            id="demo-reset-student"
                            v-model="selectedResetPklId"
                            class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2 text-[12px] font-medium text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5]"
                        >
                            <option
                                v-for="student in demoStudents"
                                :key="student.id_pkl"
                                :value="student.id_pkl"
                            >
                                {{ student.nama }} ({{ student.username }}) — {{ student.perusahaan }}
                            </option>
                        </select>
                        <p
                            v-if="selectedResetStudent"
                            class="text-[10px] text-[#607D8B] leading-snug"
                        >
                            {{ selectedResetStudent.kelas }} • {{ selectedResetStudent.perusahaan }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <div
                            v-for="action in resetModuleCards"
                            :key="action.module"
                            class="rounded-[9px] border border-[#E0E7ED] bg-[#F8FBFD] p-3 flex flex-col gap-2"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-[12px] font-semibold text-[#263238] leading-tight">
                                    {{ action.title }}
                                </p>
                                <span
                                    class="px-2 py-0.5 rounded-[5px] text-[10px] font-medium shrink-0"
                                    :class="
                                        action.active
                                            ? 'bg-[#E1F5FE] text-[#0277BD]'
                                            : 'bg-gray-100 text-[#607D8B]'
                                    "
                                >
                                    {{ action.status }}
                                </span>
                            </div>
                            <p class="text-[10px] text-[#607D8B] leading-snug">
                                {{ action.desc }}
                            </p>
                            <button
                                type="button"
                                :disabled="!action.active || resettingDemo"
                                @click="openResetConfirm(action)"
                                class="w-full py-1.5 px-3 rounded-[7px] text-[11px] font-semibold transition border"
                                :class="
                                    action.active
                                        ? 'bg-white border-amber-300 text-amber-800 hover:bg-amber-50'
                                        : 'bg-gray-50 border-[#E0E7ED] text-[#90A4AE] cursor-not-allowed'
                                "
                            >
                                Reset Bagian Ini
                            </button>
                        </div>
                    </div>
                </template>
            </aside>
        </div>

        <GuruModal
            :show="Boolean(pendingResetAction)"
            title="Konfirmasi Reset Data Demo"
            :subtitle="selectedResetStudent ? `${selectedResetStudent.nama} • ${selectedResetStudent.perusahaan}` : ''"
            max-width-class="max-w-md"
            @close="pendingResetAction = null"
        >
            <div class="flex flex-col gap-2 text-[13px] text-[#263238]">
                <p>
                    Anda akan menjalankan
                    <span class="font-semibold">{{ pendingResetAction?.title }}</span>
                    untuk siswa
                    <span class="font-semibold">{{ selectedResetStudent?.nama }}</span>.
                </p>
                <p class="text-[12px] text-[#607D8B]">
                    {{ pendingResetAction?.desc }} Data Pra-PKL dan penempatan siswa tetap dipertahankan.
                </p>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="pendingResetAction = null"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA] transition"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="resettingDemo"
                    @click="executeDemoReset"
                    class="px-4 py-2 rounded-[7px] bg-amber-600 text-white text-[12px] font-medium hover:bg-amber-700 transition disabled:opacity-60"
                >
                    {{ resettingDemo ? "Mereset..." : "Ya, Reset Sekarang" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
