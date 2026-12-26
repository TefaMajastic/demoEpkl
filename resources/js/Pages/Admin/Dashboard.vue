<script setup>
import { computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    periodeOptions: {
        type: Array,
        default: () => [],
    },
    selectedPeriodeId: {
        type: Number,
        default: null,
    },
    selectedRange: {
        type: String,
        default: "all",
    },
    kpis: {
        type: Object,
        required: true,
    },
    activities: {
        type: Object,
        required: true,
    },
});

const kpiCards = computed(() => [
    {
        label: "Total Guru",
        value: props.kpis.totalGuru,
        sub: "Seluruh guru pembimbing terdaftar",
        icon: "users",
        iconBg: "bg-[#E1F5FE] text-[#0277BD]",
        href: "/admin/guru",
    },
    {
        label: "Guru Aktif",
        value: props.kpis.guruAktif,
        sub: "Guru aktif yang siap membimbing",
        icon: "users",
        iconBg: "bg-[#EDF7EE] text-[#2E7D32]",
        href: "/admin/guru?status=aktif",
    },
    {
        label: "Guru Tidak Aktif",
        value: props.kpis.guruTidakAktif,
        sub: "Tidak lagi menerima penugasan",
        icon: "users",
        iconBg: "bg-[#EEF2F5] text-[#607D8B]",
        href: "/admin/guru?status=tidak_aktif",
    },
    {
        label: "Siswa yang Perlu Dialihkan",
        value: props.kpis.siswaPerluDialihkan,
        sub: "Menunggu guru pembimbing baru",
        icon: "refresh",
        iconBg: "bg-[#FFF7E1] text-[#886400]",
        href: "/admin/pengalihan-pembimbing",
    },
    {
        label: "Perusahaan Membatalkan Penerimaan",
        value: props.kpis.perusahaanBatal,
        sub: `${props.kpis.siswaPerluPenempatanUlang} siswa memerlukan penempatan ulang`,
        icon: "briefcase",
        iconBg: "bg-[#FDEEEE] text-[#D32F2F]",
        href: "/admin/penempatan-siswa",
    },
    {
        label: "Laporan PKL Terunggah",
        value: props.kpis.laporanTerunggah,
        sub: "Berkas PDF aktif siap dipantau",
        icon: "file",
        iconBg: "bg-[#EDE7F6] text-[#5E35B1]",
        href: "/admin/catatan-revisi",
    },
]);

const needsAttention = computed(
    () => props.kpis.siswaPerluDialihkan > 0 || props.kpis.siswaPerluPenempatanUlang > 0,
);

const onPeriodeChange = (event) => {
    const val = event.target.value;
    router.get(
        "/admin/dashboard",
        {
            periode: val ? Number(val) : undefined,
            range: props.selectedRange !== "all" ? props.selectedRange : undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onRangeChange = (event) => {
    router.get(
        "/admin/dashboard",
        {
            periode: props.selectedPeriodeId || undefined,
            range: event.target.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const goActivityPage = (pageNum) => {
    if (pageNum < 1 || pageNum > props.activities.last_page) return;
    router.get(
        "/admin/dashboard",
        {
            periode: props.selectedPeriodeId || undefined,
            range: props.selectedRange,
            page: pageNum,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const pageNumbers = computed(() => {
    const last = props.activities.last_page || 1;
    const current = props.activities.current_page || 1;
    const start = Math.max(1, current - 2);
    const end = Math.min(last, start + 4);
    return Array.from({ length: end - start + 1 }, (_, i) => start + i);
});
</script>

<template>
    <AdminLayout
        title="Dashboard"
        description="Selamat datang, Admin. Berikut ringkasan administrasi PKL sekolah Anda."
        breadcrumb="Dashboard"
        active-nav="dashboard"
    >
        <div class="flex flex-wrap items-center justify-end gap-3 -mt-2">
            <div class="relative inline-flex items-center">
                <GuruIcon
                    name="calendar"
                    :size="15"
                    class="absolute left-3 text-[#0277BD] pointer-events-none"
                />
                <select
                    :value="selectedPeriodeId || ''"
                    @change="onPeriodeChange"
                    class="h-9 pl-9 pr-8 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] focus:border-[#039BE5] focus:ring-0"
                >
                    <option v-if="periodeOptions.length === 0" value="">Belum ada periode</option>
                    <option
                        v-for="p in periodeOptions"
                        :key="p.id_periode"
                        :value="p.id_periode"
                    >
                        {{ p.label }}
                    </option>
                </select>
            </div>
        </div>

        <!-- 6 KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <Link
                v-for="card in kpiCards"
                :key="card.label"
                :href="card.href"
                class="group rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col justify-between gap-3 hover:border-[#039BE5] transition"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[12px] font-medium text-[#607D8B] leading-snug">
                        {{ card.label }}
                    </p>
                    <div
                        class="w-9 h-9 rounded-[9px] flex items-center justify-center shrink-0"
                        :class="card.iconBg"
                    >
                        <GuruIcon :name="card.icon" :size="18" />
                    </div>
                </div>
                <div>
                    <p class="text-[28px] font-semibold text-[#263238] leading-tight">
                        {{ card.value }}
                    </p>
                    <p class="text-[11px] text-[#607D8B] mt-1">
                        {{ card.sub }}
                    </p>
                </div>
            </Link>
        </section>

        <!-- Attention Alert Banner -->
        <section
            v-if="needsAttention"
            class="rounded-[12px] bg-[#FFF7E1] border border-[#F2DF9F] px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
            <p class="text-[12px] sm:text-[13px] text-[#5D4600] leading-relaxed">
                <span class="font-semibold">Perlu perhatian:</span>
                {{ kpis.siswaPerluDialihkan }} siswa menunggu pengalihan dan
                {{ kpis.siswaPerluPenempatanUlang }} siswa perlu penempatan ulang.
                Tindak lanjuti agar proses PKL siswa tetap berjalan dengan baik.
            </p>
            <Link
                :href="kpis.siswaPerluDialihkan > 0 ? '/admin/pengalihan-pembimbing' : '/admin/penempatan-siswa'"
                class="inline-flex items-center justify-center px-4 py-2 rounded-[8px] border border-[#E0C878] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition shrink-0"
            >
                Kelola penempatan
            </Link>
        </section>

        <!-- Aktivitas Terbaru -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#263238]">Aktivitas Terbaru</h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        Riwayat perubahan data oleh administrator sekolah.
                    </p>
                </div>

                <select
                    :value="selectedRange"
                    @change="onRangeChange"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="all">Semua waktu</option>
                    <option value="today">Hari ini</option>
                    <option value="7d">7 hari terakhir</option>
                    <option value="30d">30 hari terakhir</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3 whitespace-nowrap">Waktu Aktivitas</th>
                            <th class="px-4 py-3 whitespace-nowrap">Nama Admin</th>
                            <th class="px-4 py-3">Aktivitas</th>
                            <th class="px-4 py-3">Data yang Diubah</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="activities.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-[#607D8B]">
                                Belum ada riwayat aktivitas admin pada rentang waktu ini.
                            </td>
                        </tr>
                        <tr
                            v-for="row in activities.data"
                            :key="row.id"
                            class="hover:bg-[#F8FAFC] transition"
                        >
                            <td class="px-4 py-3 text-[#607D8B] whitespace-nowrap">{{ row.waktu }}</td>
                            <td class="px-4 py-3 font-medium text-[#263238] whitespace-nowrap">{{ row.nama_admin }}</td>
                            <td class="px-4 py-3 text-[#263238]">{{ row.aktivitas }}</td>
                            <td class="px-4 py-3 text-[#607D8B]">{{ row.data_diubah }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <GuruBadge :status="row.status" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <p class="text-[11px] text-[#607D8B]">
                    Menampilkan {{ activities.data.length }} dari {{ activities.total }} aktivitas
                </p>

                <div v-if="activities.last_page > 1" class="flex items-center gap-1.5">
                    <button
                        type="button"
                        :disabled="activities.current_page <= 1"
                        @click="goActivityPage(activities.current_page - 1)"
                        class="w-8 h-8 rounded-[7px] border border-[#E0E7ED] bg-white text-[#0277BD] disabled:opacity-40 hover:bg-[#E1F5FE] transition"
                    >
                        ‹
                    </button>
                    <button
                        v-for="p in pageNumbers"
                        :key="p"
                        type="button"
                        @click="goActivityPage(p)"
                        class="min-w-[32px] h-8 px-2 rounded-[7px] text-[12px] font-medium transition"
                        :class="
                            p === activities.current_page
                                ? 'bg-[#039BE5] text-white border border-[#039BE5]'
                                : 'bg-white text-[#0277BD] border border-[#E0E7ED] hover:bg-[#E1F5FE]'
                        "
                    >
                        {{ p }}
                    </button>
                    <button
                        type="button"
                        :disabled="activities.current_page >= activities.last_page"
                        @click="goActivityPage(activities.current_page + 1)"
                        class="w-8 h-8 rounded-[7px] border border-[#E0E7ED] bg-white text-[#0277BD] disabled:opacity-40 hover:bg-[#E1F5FE] transition"
                    >
                        ›
                    </button>
                </div>
            </div>
        </section>

        <!-- Quick Actions Card -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Kelola administrasi</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Akses cepat ke pekerjaan harian Anda.
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <Link
                    href="/admin/guru"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] hover:border-[#039BE5] transition"
                >
                    <span>Manajemen Guru</span>
                    <GuruIcon name="chevron-right" :size="14" />
                </Link>
                <Link
                    href="/admin/pengalihan-pembimbing"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] hover:border-[#039BE5] transition"
                >
                    <span>Pengalihan Pembimbing</span>
                    <GuruIcon name="chevron-right" :size="14" />
                </Link>
                <Link
                    href="/admin/catatan-revisi"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] hover:border-[#039BE5] transition"
                >
                    <span>Catatan Revisi</span>
                    <GuruIcon name="chevron-right" :size="14" />
                </Link>
            </div>
        </section>
    </AdminLayout>
</template>
