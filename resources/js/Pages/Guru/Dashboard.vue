<script setup>
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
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
</script>

<template>
    <GuruLayout
        title="Dashboard"
        description="Ringkasan bimbingan, aktivitas, dan pekerjaan Anda hari ini."
        breadcrumb="Dashboard"
        active-nav="dashboard"
    >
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
    </GuruLayout>
</template>
