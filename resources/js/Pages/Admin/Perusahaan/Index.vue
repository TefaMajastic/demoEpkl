<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import PerusahaanFormModal from "./Partials/PerusahaanFormModal.vue";

const props = defineProps({
    lastSyncLabel: { type: String, default: "-" },
    stats: { type: Object, required: true },
    topCompanies: { type: Array, default: () => [] },
    completeness: { type: Object, required: true },
    bidangOptions: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    initialSearch: { type: String, default: "" },
});

const searchQuery = ref(props.initialSearch || "");
const bidangFilter = ref("");
const currentPage = ref(1);
const perPage = 6;
const formModalOpen = ref(false);
const editingCompany = ref(null);

const openCreateModal = () => {
    editingCompany.value = null;
    formModalOpen.value = true;
};

const openEditModal = (company) => {
    editingCompany.value = company;
    formModalOpen.value = true;
};

const toggleCompanyActive = (company) => {
    router.post(`/admin/perusahaan/${company.id_perusahaan}/toggle-active`, {}, { preserveScroll: true });
};

const maxTopSiswa = computed(() =>
    Math.max(1, ...props.topCompanies.map((c) => c.siswa_count || 0)),
);

const filteredCompanies = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.companies.filter((c) => {
        const matchQ =
            !q ||
            c.nama_perusahaan.toLowerCase().includes(q) ||
            c.kota.toLowerCase().includes(q) ||
            c.kode.toLowerCase().includes(q);
        const matchBidang = !bidangFilter.value || c.bidang_usaha === bidangFilter.value;
        return matchQ && matchBidang;
    });
});

watch([searchQuery, bidangFilter], () => {
    currentPage.value = 1;
});

const pagedCompanies = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredCompanies.value.slice(start, start + perPage);
});
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        title="Perusahaan Mitra PKL"
        description="Pantau seluruh perusahaan, sebaran siswa, pembimbing perusahaan, dan pembimbing sekolah."
        breadcrumb="Perusahaan"
        active-nav="perusahaan"
    >
        <div class="flex flex-wrap items-center justify-between gap-2 -mt-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#E1F5FE] text-[#0277BD] text-[11px] font-medium">
                <GuruIcon name="upload-cloud" :size="14" />
                <span>Sinkron Bulk: {{ lastSyncLabel }}</span>
            </span>
            <button
                type="button"
                @click="openCreateModal"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition"
            >
                <GuruIcon name="plus" :size="15" />
                <span>Tambah Perusahaan</span>
            </button>
        </div>

        <!-- 4 KPI Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Total Perusahaan</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.totalPerusahaan }}</span>
                    <span class="text-[11px] text-[#607D8B]">mitra aktif</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Total Siswa PKL</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#0277BD]">{{ stats.totalSiswaPkl }}</span>
                    <span class="text-[11px] text-[#607D8B]">siswa terdata</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Pembimbing Perusahaan</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#2E7D32]">{{ stats.totalPembimbingPerusahaan }}</span>
                    <span class="text-[11px] text-[#607D8B]">mentor industri</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Pembimbing Sekolah</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.totalPembimbingSekolah }}</span>
                    <span class="text-[11px] text-[#607D8B]">guru aktif</span>
                </p>
            </div>
        </section>

        <!-- Chart + Completeness Row -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#263238]">Sebaran Siswa per Perusahaan</h2>
                        <p class="text-[11px] text-[#607D8B] mt-0.5">
                            Visualisasi data penempatan siswa terbaru di mitra industri
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#F5F8FA] border border-[#E0E7ED] text-[10px] font-medium text-[#607D8B]">
                        Top 5 Mitra
                    </span>
                </div>

                <div v-if="topCompanies.length === 0" class="py-8 text-center text-[12px] text-[#607D8B]">
                    Belum ada data sebaran siswa.
                </div>

                <div v-else class="flex flex-col gap-3.5">
                    <div v-for="c in topCompanies" :key="c.id_perusahaan" class="flex flex-col gap-1">
                        <div class="flex items-center justify-between text-[12px]">
                            <span class="font-medium text-[#263238]">{{ c.nama_perusahaan }}</span>
                            <span class="text-[#0277BD] font-medium">{{ c.siswa_count }} siswa</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-[#EEF2F5] overflow-hidden">
                            <div
                                class="h-full rounded-full bg-[#039BE5] transition-all"
                                :style="{ width: `${Math.max(4, Math.round((c.siswa_count / maxTopSiswa) * 100))}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#263238]">Kelengkapan Data Bulk</h2>
                        <p class="text-[11px] text-[#607D8B] mt-0.5">
                            Status pemetaan pembimbing & penempatan
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 text-[12px]">
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-[8px] bg-[#EDF7EE] text-[#2E7D32] font-medium">
                            <span class="flex items-center gap-2">
                                <GuruIcon name="check-circle" :size="15" />
                                <span>Data Tervalidasi</span>
                            </span>
                            <span>{{ completeness.tervalidasi }}%</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] font-medium">
                            <span class="flex items-center gap-2">
                                <GuruIcon name="info" :size="15" />
                                <span>Menunggu Pembimbing</span>
                            </span>
                            <span>{{ completeness.menungguPembimbing }}%</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-[8px] bg-[#FFF7E1] text-[#886400] font-medium">
                            <span class="flex items-center gap-2">
                                <GuruIcon name="alert" :size="15" />
                                <span>Dropdown Dikosongkan</span>
                            </span>
                            <span>{{ completeness.belumLengkap }}%</span>
                        </div>
                    </div>
                </div>

                <Link
                    href="/admin/bulk-upload"
                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] hover:bg-[#E1F5FE] hover:text-[#0277BD] hover:border-[#039BE5] transition"
                >
                    <GuruIcon name="upload" :size="14" />
                    <span>Perbarui via Bulk Upload</span>
                </Link>
            </div>
        </section>

        <!-- Daftar Semua Perusahaan Table -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#263238]">Daftar Semua Perusahaan</h2>
                    <p class="text-[11px] text-[#607D8B] mt-0.5">
                        Klik salah satu perusahaan untuk melihat siswa yang dikelompokkan berdasarkan pembimbing perusahaan dan pembimbing sekolah.
                    </p>
                </div>
                <p class="text-[11px] text-[#607D8B]">{{ filteredCompanies.length }} perusahaan terdaftar</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative min-w-[240px] flex-1 sm:flex-initial">
                    <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama perusahaan atau kota..."
                        class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                    />
                </div>
                <select
                    v-model="bidangFilter"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="">Semua Bidang</option>
                    <option v-for="b in bidangOptions" :key="b" :value="b">{{ b }}</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3">Nama Perusahaan</th>
                            <th class="px-4 py-3">Bidang & Lokasi</th>
                            <th class="px-4 py-3">Pembimbing Perusahaan</th>
                            <th class="px-4 py-3">Pembimbing Sekolah</th>
                            <th class="px-4 py-3 whitespace-nowrap">Siswa</th>
                            <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="filteredCompanies.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-[#607D8B]">
                                Tidak ada perusahaan yang sesuai dengan pencarian.
                            </td>
                        </tr>
                        <tr
                            v-for="company in pagedCompanies"
                            :key="company.id_perusahaan"
                            class="hover:bg-[#F8FAFC] transition align-top"
                        >
                            <td class="px-4 py-3.5">
                                <Link
                                    :href="`/admin/perusahaan/${company.id_perusahaan}`"
                                    class="font-semibold text-[#0277BD] hover:underline"
                                >
                                    {{ company.nama_perusahaan }}
                                </Link>
                                <p class="text-[10px] text-[#607D8B] mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span>Kode: {{ company.kode }}</span>
                                    <span
                                        v-if="!company.is_active"
                                        class="px-1.5 py-0.5 rounded bg-[#FEE2E2] text-[#B91C1C] font-semibold"
                                    >
                                        Nonaktif
                                    </span>
                                    <span
                                        v-if="company.latitude !== null && company.longitude !== null"
                                        class="px-1.5 py-0.5 rounded bg-[#DCFCE7] text-[#166534] font-semibold"
                                    >
                                        GPS Aktif
                                    </span>
                                    <span
                                        v-else-if="company.usulan_koordinat_status === 'pending'"
                                        class="px-1.5 py-0.5 rounded bg-[#FEF3C7] text-[#92400E] font-semibold"
                                    >
                                        Usulan GPS
                                    </span>
                                    <span
                                        v-else
                                        class="px-1.5 py-0.5 rounded bg-[#F1F5F9] text-[#64748B]"
                                    >
                                        GPS Belum Diatur
                                    </span>
                                </p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-[#263238]">{{ company.bidang_usaha }}</p>
                                <p class="text-[10px] text-[#607D8B] mt-0.5">{{ company.kota }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-[#263238]">
                                    {{ company.mentors.length ? company.mentors.join(", ") : "Belum ditetapkan" }}
                                </p>
                                <p class="text-[10px] text-[#607D8B] mt-0.5">{{ company.mentor_count }} pembimbing</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-[#263238]">
                                    {{ company.gurus.length ? company.gurus.join(", ") : "Belum ditetapkan" }}
                                </p>
                                <p class="text-[10px] text-[#607D8B] mt-0.5">{{ company.guru_count }} pembimbing</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-[7px] bg-[#E1F5FE] text-[#0277BD] text-[11px] font-semibold">
                                    {{ company.siswa_count }} siswa
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1 text-[11px] font-semibold">
                                    <Link
                                        :href="`/admin/perusahaan/${company.id_perusahaan}`"
                                        class="inline-flex items-center gap-1 text-[#0277BD] hover:underline"
                                    >
                                        <span>Lihat kelompok</span>
                                        <GuruIcon name="chevron-right" :size="13" />
                                    </Link>
                                    <button
                                        type="button"
                                        @click="openEditModal(company)"
                                        class="text-[#263238] hover:text-[#0277BD] hover:underline"
                                    >
                                        Edit data
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleCompanyActive(company)"
                                        :class="company.is_active ? 'text-[#C62828]' : 'text-[#166534]'"
                                        class="hover:underline"
                                    >
                                        {{ company.is_active ? "Nonaktifkan" : "Aktifkan" }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredCompanies.length"
                :per-page="perPage"
                item-label="perusahaan"
            />
        </section>

        <PerusahaanFormModal
            :show="formModalOpen"
            :company="editingCompany"
            :existing-companies="companies"
            @close="formModalOpen = false"
        />
    </AdminLayout>
</template>
