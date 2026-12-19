<script setup>
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    laporanItems: {
        type: Array,
        default: null,
    },
});

const searchQuery = ref("");
const selectedCompany = ref("");
const selectedUploadStatus = ref("");
const currentPage = ref(1);
const perPage = 6;

const sourceRows = computed(
    () => props.laporanItems ?? guruPrototypeState.laporanList,
);

const companyOptions = computed(() =>
    Array.from(new Set(sourceRows.value.map((r) => r.perusahaan))).sort(),
);

const summaryStats = computed(() => {
    const uploaded = sourceRows.value.filter(
        (r) => r.statusUpload === "Terunggah",
    ).length;
    const notUploaded = sourceRows.value.filter(
        (r) => r.statusUpload !== "Terunggah",
    ).length;
    return [
        { label: "Laporan PDF terunggah", value: uploaded, tone: "blue" },
        { label: "Belum mengunggah PDF", value: notUploaded, tone: "amber" },
        { label: "Siap untuk penilaian laporan", value: uploaded, tone: "green" },
    ];
});

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return sourceRows.value.filter((r) => {
        const matchQ =
            !q ||
            r.nama.toLowerCase().includes(q) ||
            String(r.nis).toLowerCase().includes(q) ||
            (r.fileName && r.fileName.toLowerCase().includes(q));
        const matchComp =
            !selectedCompany.value || r.perusahaan === selectedCompany.value;
        const matchStatus =
            !selectedUploadStatus.value ||
            r.statusUpload === selectedUploadStatus.value;
        return matchQ && matchComp && matchStatus;
    });
});

watch([searchQuery, selectedCompany, selectedUploadStatus], () => {
    currentPage.value = 1;
});

const pagedRows = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredRows.value.slice(start, start + perPage);
});
</script>

<template>
    <GuruLayout
        title="Bimbingan Laporan"
        description="Pantau file laporan PDF siswa dan unduh berkas sebelum penilaian akhir."
        breadcrumb="Bimbingan Laporan"
        active-nav="laporan"
    >
        <!-- Summary Cards (3 columns matching Figma) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div
                v-for="card in summaryStats"
                :key="card.label"
                class="rounded-[10px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-1.5"
            >
                <p class="text-[28px] font-semibold text-[#0277BD] leading-tight">
                    {{ card.value }}
                </p>
                <p class="text-[12px] text-[#607D8B]">{{ card.label }}</p>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="flex flex-wrap items-center gap-2.5">
            <div
                class="relative flex items-center bg-white border border-[#E0E7ED] rounded-[7px] px-3 py-2 min-w-[240px] flex-1 sm:flex-initial"
            >
                <GuruIcon
                    name="search"
                    :size="15"
                    class="text-[#0277BD] mr-2 shrink-0"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari siswa atau file laporan…"
                    class="w-full border-0 p-0 text-[12px] text-[#263238] placeholder-[#0277BD]/70 focus:ring-0 bg-transparent"
                />
            </div>

            <select
                v-model="selectedCompany"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua perusahaan</option>
                <option v-for="c in companyOptions" :key="c" :value="c">
                    {{ c }}
                </option>
            </select>

            <select
                v-model="selectedUploadStatus"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua status unggahan</option>
                <option value="Terunggah">Terunggah</option>
                <option value="Belum diunggah">Belum diunggah</option>
            </select>
        </div>

        <!-- Tabel Daftar laporan PKL -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Daftar laporan PKL
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[820px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                No.
                            </th>
                            <th class="py-2.5 px-3 w-[230px]">
                                Nama siswa / perusahaan
                            </th>
                            <th class="py-2.5 px-3">Berkas Laporan (PDF)</th>
                            <th class="py-2.5 px-3 w-[135px]">
                                Tanggal upload
                            </th>
                            <th class="py-2.5 px-3 w-[140px]">Status berkas</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[115px]">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="(row, idx) in pagedRows"
                            :key="row.id"
                            class="hover:bg-[#F5F8FA]/60 transition"
                        >
                            <td class="py-3 px-3 text-[#263238]">
                                {{ (currentPage - 1) * perPage + idx + 1 }}
                            </td>
                            <td class="py-3 px-3 leading-snug">
                                <p class="font-medium text-[#263238]">
                                    {{ row.nama }}
                                </p>
                                <p class="text-[11px] text-[#607D8B]">
                                    {{ row.perusahaan }}
                                </p>
                            </td>
                            <td class="py-3 px-3 leading-snug">
                                <template v-if="row.fileName">
                                    <p class="font-medium text-[#0277BD]">
                                        {{ row.fileName }}
                                    </p>
                                    <p class="text-[11px] text-[#607D8B]">
                                        {{ row.fileSize }}
                                    </p>
                                </template>
                                <p v-else class="text-[#607D8B]">
                                    Belum mengunggah file PDF
                                </p>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.tanggalUpload }}
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.statusUpload" />
                            </td>
                            <td class="py-3 px-3">
                                <Link
                                    :href="`/guru/laporan/${row.id}`"
                                    class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                >
                                    {{
                                        row.statusUpload === "Terunggah"
                                            ? "Lihat berkas"
                                            : "Detail"
                                    }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="pagedRows.length === 0">
                            <td
                                colspan="6"
                                class="py-8 text-center text-[#607D8B]"
                            >
                                Belum ada data laporan PKL untuk filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredRows.length"
                :per-page="perPage"
                item-label="data"
            />
        </section>

        <GuruInfoBanner>
            Berkas laporan aktif bertipe PDF (maksimal 10 MB). Sistem menyimpan
            1 file aktif terbaru per siswa (pengunggahan baru otomatis
            menggantikan file lama), dan arahan revisi disampaikan langsung oleh
            Guru Pembimbing sebelum proses cetak.
        </GuruInfoBanner>
    </GuruLayout>
</template>
