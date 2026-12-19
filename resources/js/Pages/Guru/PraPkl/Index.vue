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
    praPklItems: {
        type: Array,
        default: null,
    },
});

const searchQuery = ref("");
const selectedStage = ref("");
const selectedStatus = ref("");
const currentPage = ref(1);
const perPage = 6;

const sourceRows = computed(
    () => props.praPklItems || guruPrototypeState.praPklList,
);

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return sourceRows.value.filter((item) => {
        const matchQ =
            !q ||
            item.nama.toLowerCase().includes(q) ||
            String(item.nis).toLowerCase().includes(q);
        const matchStage =
            !selectedStage.value || item.tahap === selectedStage.value;
        const matchStatus =
            !selectedStatus.value || item.status === selectedStatus.value;
        return matchQ && matchStage && matchStatus;
    });
});

watch([searchQuery, selectedStage, selectedStatus], () => {
    currentPage.value = 1;
});

const pagedRows = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredRows.value.slice(start, start + perPage);
});
</script>

<template>
    <GuruLayout
        title="Verifikasi Pra-PKL"
        description="Periksa kelengkapan dokumen siswa sesuai tahap pengajuan."
        breadcrumb="Verifikasi Pra-PKL"
        active-nav="pra-pkl"
    >
        <template #headerActions>
            <Link
                href="/guru/antrean"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition self-start"
            >
                <span>Buka Antrean Live (/guru/antrean)</span>
                <GuruIcon name="arrow-up-right" :size="14" />
            </Link>
        </template>

        <GuruInfoBanner>
            Guru meninjau dokumen sesuai penugasan. Persetujuan digital final
            tetap menjadi kewenangan Kaprodi.
        </GuruInfoBanner>

        <!-- Search & Filters -->
        <div class="flex flex-wrap items-center gap-2.5">
            <div
                class="relative flex items-center bg-white border border-[#E0E7ED] rounded-[7px] px-3 py-2 min-w-[230px] flex-1 sm:flex-initial"
            >
                <GuruIcon
                    name="search"
                    :size="15"
                    class="text-[#0277BD] mr-2 shrink-0"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari siswa atau NIS…"
                    class="w-full border-0 p-0 text-[12px] text-[#263238] placeholder-[#0277BD]/70 focus:ring-0 bg-transparent"
                />
            </div>

            <select
                v-model="selectedStage"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua tahap</option>
                <option value="Tahap 1 • Pendaftaran">
                    Tahap 1 • Pendaftaran
                </option>
                <option value="Tahap lanjutan">Tahap lanjutan</option>
            </select>

            <select
                v-model="selectedStatus"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua status</option>
                <option value="Pending">Pending</option>
                <option value="Under Review">Under Review</option>
                <option value="Approved">Approved</option>
                <option value="Rejected">Rejected</option>
            </select>
        </div>

        <!-- Tabel Daftar pengajuan Pra-PKL -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Daftar pengajuan Pra-PKL
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[820px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                No.
                            </th>
                            <th class="py-2.5 px-3 w-[225px]">
                                Nama siswa / NIS
                            </th>
                            <th class="py-2.5 px-3 w-[140px]">Tanggal</th>
                            <th class="py-2.5 px-3">Tahap pengajuan</th>
                            <th class="py-2.5 px-3 w-[160px]">Status</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[145px]">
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
                                    {{ row.nis }}
                                </p>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.tanggal }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.tahap }}
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.status" />
                            </td>
                            <td class="py-3 px-3">
                                <Link
                                    :href="`/guru/pra-pkl/${row.id}`"
                                    class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition whitespace-nowrap"
                                >
                                    {{
                                        row.status === "Pending" ||
                                        row.status === "Under Review"
                                            ? "Periksa berkas"
                                            : "Lihat detail"
                                    }}
                                </Link>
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
            Berkas terkunci saat Pending dan Under Review. Membuka detail
            pemeriksaan mengubah status menjadi Under Review.
        </GuruInfoBanner>
    </GuruLayout>
</template>
