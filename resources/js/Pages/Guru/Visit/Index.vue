<script setup>
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    visits: {
        type: Array,
        default: null,
    },
});

const searchQuery = ref("");
const selectedMonth = ref("");
const selectedCompany = ref("");
const currentPage = ref(1);
const perPage = 6;

const sourceVisits = computed(
    () => props.visits ?? guruPrototypeState.visitList,
);

const companyOptions = computed(() =>
    Array.from(new Set(sourceVisits.value.map((v) => v.perusahaan))).sort(),
);

const monthOptions = computed(() => {
    if (props.visits === null) {
        return [
            { value: "Des 2026", label: "Desember 2026" },
            { value: "Nov 2026", label: "November 2026" },
        ];
    }

    const map = new Map();
    sourceVisits.value.forEach((v) => {
        if (v.bulanKey && !map.has(v.bulanKey)) {
            map.set(v.bulanKey, v.bulanLabel || v.bulanKey);
        }
    });

    return Array.from(map.entries()).map(([value, label]) => ({
        value,
        label,
    }));
});

const filteredVisits = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return sourceVisits.value.filter((v) => {
        const matchQ =
            !q ||
            v.perusahaan.toLowerCase().includes(q) ||
            v.siswaDisplay.toLowerCase().includes(q) ||
            v.catatanSingkat.toLowerCase().includes(q);
        const matchMonth =
            !selectedMonth.value ||
            (v.bulanKey
                ? v.bulanKey === selectedMonth.value
                : v.tanggal.includes(selectedMonth.value));
        const matchComp =
            !selectedCompany.value || v.perusahaan === selectedCompany.value;
        return matchQ && matchMonth && matchComp;
    });
});

watch([searchQuery, selectedMonth, selectedCompany], () => {
    currentPage.value = 1;
});

const pagedVisits = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredVisits.value.slice(start, start + perPage);
});
</script>

<template>
    <GuruLayout
        title="Monitoring Visit"
        description="Catat kunjungan lapangan dan perkembangan siswa di industri."
        breadcrumb="Monitoring Visit"
        active-nav="visit"
    >
        <!-- CTA Input Monitoring Visit -->
        <div>
            <Link
                href="/guru/visit/create"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition shadow-sm"
            >
                <GuruIcon name="plus" :size="15" />
                <span>Input Monitoring Visit</span>
            </Link>
        </div>

        <GuruInfoBanner>
            Tanggal kunjungan menggunakan tanggal server dan terkunci. Kunjungan
            yang sudah tersimpan tidak dapat diubah atau dihapus.
        </GuruInfoBanner>

        <!-- Pencarian dan filter -->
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
                    placeholder="Cari perusahaan atau siswa…"
                    class="w-full border-0 p-0 text-[12px] text-[#263238] placeholder-[#0277BD]/70 focus:ring-0 bg-transparent"
                />
            </div>

            <select
                v-model="selectedMonth"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Semua bulan</option>
                <option
                    v-for="m in monthOptions"
                    :key="m.value"
                    :value="m.value"
                >
                    {{ m.label }}
                </option>
            </select>

            <select
                v-model="selectedCompany"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Semua perusahaan</option>
                <option v-for="c in companyOptions" :key="c" :value="c">
                    {{ c }}
                </option>
            </select>
        </div>

        <!-- Tabel Riwayat monitoring visit -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Riwayat monitoring visit
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[820px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                No.
                            </th>
                            <th class="py-2.5 px-3 w-[130px]">Tanggal visit</th>
                            <th class="py-2.5 px-3 w-[230px]">
                                Perusahaan / siswa
                            </th>
                            <th class="py-2.5 px-3">
                                Catatan evaluasi lapangan
                            </th>
                            <th class="py-2.5 px-3 w-[115px]">Paraf guru</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[105px]">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="(visit, idx) in pagedVisits"
                            :key="visit.id"
                            class="hover:bg-[#F5F8FA]/60 transition"
                        >
                            <td class="py-3 px-3 text-[#263238]">
                                {{ (currentPage - 1) * perPage + idx + 1 }}
                            </td>
                            <td class="py-3 px-3 text-[#263238] whitespace-nowrap">
                                {{ visit.tanggal }}
                            </td>
                            <td class="py-3 px-3 leading-snug">
                                <p class="font-medium text-[#263238]">
                                    {{ visit.perusahaan }}
                                </p>
                                <p class="text-[11px] text-[#607D8B]">
                                    {{ visit.siswaDisplay }}
                                </p>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ visit.catatanSingkat }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ visit.parafGuru }}
                            </td>
                            <td class="py-3 px-3">
                                <Link
                                    :href="`/guru/visit/${visit.id}`"
                                    class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="pagedVisits.length === 0">
                            <td
                                colspan="6"
                                class="py-8 text-center text-[#607D8B]"
                            >
                                Belum ada catatan monitoring visit untuk filter
                                ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredVisits.length"
                :per-page="perPage"
                item-label="data"
            />
        </section>

        <GuruInfoBanner>
            Satu perusahaan hanya dapat memiliki satu catatan visit per tanggal.
            Siswa di perusahaan terkait dapat membaca catatan visit ini secara
            baca-saja.
        </GuruInfoBanner>
    </GuruLayout>
</template>
