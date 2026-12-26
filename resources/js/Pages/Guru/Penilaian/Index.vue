<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import { computeWeightedTotal } from "@/Utils/penilaianHelpers";

const props = defineProps({
    penilaianItems: {
        type: Array,
        default: null,
    },
    initialStatus: {
        type: String,
        default: "",
    },
    isKaprodi: {
        type: Boolean,
        default: false,
    },
    selectedPeriodeId: {
        type: Number,
        default: null,
    },
    periodeOptions: {
        type: Array,
        default: () => [],
    },
});

const onPeriodeChange = (event) => {
    const val = event.target.value;
    router.get(
        "/guru/penilaian",
        val
            ? { periode: Number(val), status: selectedStatus.value || undefined }
            : { status: selectedStatus.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
};

const searchQuery = ref("");
const selectedCompany = ref("");
const selectedStatus = ref(props.initialStatus || "");
const currentPage = ref(1);
const perPage = 6;

const isLiveMode = computed(() => props.penilaianItems !== null);

const sourceRows = computed(() => props.penilaianItems ?? []);

const companyOptions = computed(() =>
    Array.from(new Set(sourceRows.value.map((r) => r.perusahaan))).sort(),
);

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return sourceRows.value.filter((r) => {
        const matchQ =
            !q ||
            r.nama.toLowerCase().includes(q) ||
            String(r.nis).toLowerCase().includes(q);
        const matchComp =
            !selectedCompany.value || r.perusahaan === selectedCompany.value;
        const matchSt =
            !selectedStatus.value || r.statusKelulusan === selectedStatus.value;
        return matchQ && matchComp && matchSt;
    });
});

watch([searchQuery, selectedCompany, selectedStatus], () => {
    currentPage.value = 1;
});

const pagedRows = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredRows.value.slice(start, start + perPage);
});

const formatScore = (val) =>
    val === null || val === undefined || val === "" ? "—" : val;

const formatTotal = (row) => {
    if (isLiveMode.value) {
        return row.totalNilai === null || row.totalNilai === undefined
            ? "—"
            : String(row.totalNilai);
    }
    const total = computeWeightedTotal(row);
    return total === null ? "—" : String(total);
};
</script>

<template>
    <GuruLayout
        title="Penilaian Akhir"
        description="Kelola nilai guru dan siapkan bahan rapat evaluasi kelulusan PKL."
        breadcrumb="Penilaian Akhir"
        active-nav="penilaian"
    >
        <GuruInfoBanner>
            Nilai Soft Skill/Sikap (50%), Keterampilan (20%), dan Keterampilan
            Baru (10%) diisi Pembimbing DUDI (baca-saja bagi Guru). Guru
            Pembimbing menilai Analisis Usaha, Laporan &amp; Presentasi (20%)
            setelah file PDF laporan diunggah siswa. Pengesahan kelulusan tetap
            menjadi kewenangan Kaprodi.
        </GuruInfoBanner>

        <!-- Filter Bar -->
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
                    placeholder="Cari nama atau NIS…"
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
                v-model="selectedStatus"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua kelengkapan</option>
                <option value="Lulus">Lulus</option>
                <option value="Menunggu Pengesahan Kaprodi">
                    Menunggu Pengesahan Kaprodi
                </option>
                <option value="Siap Disahkan (Menunggu Akhir PKL)">
                    Siap Disahkan (Menunggu Akhir PKL)
                </option>
                <option value="Belum lengkap">Belum lengkap</option>
                <option value="Remedial">Remedial</option>
                <option value="Tidak Lulus">Tidak Lulus</option>
            </select>

            <select
                v-if="props.periodeOptions?.length > 0"
                :value="props.selectedPeriodeId ?? ''"
                @change="onPeriodeChange"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Periode Aktif &amp; Belum Selesai</option>
                <option
                    v-for="p in props.periodeOptions"
                    :key="p.id_periode"
                    :value="p.id_periode"
                >
                    {{ p.label }}
                </option>
            </select>
        </div>

        <!-- Tabel Rekapitulasi nilai akhir -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Rekapitulasi nilai akhir
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-2.5 rounded-l-[6px]">
                                Siswa / perusahaan
                            </th>
                            <th class="py-2.5 px-2 leading-tight whitespace-nowrap">
                                Sikap<br />(50%)
                            </th>
                            <th class="py-2.5 px-2 leading-tight whitespace-nowrap">
                                Keterampilan<br />(20%)
                            </th>
                            <th class="py-2.5 px-2 leading-tight whitespace-nowrap">
                                Ket. Baru<br />(10%)
                            </th>
                            <th class="py-2.5 px-2 leading-tight whitespace-nowrap">
                                Laporan<br />(20%)
                            </th>
                            <th class="py-2.5 px-2 whitespace-nowrap">Total</th>
                            <th class="py-2.5 px-2.5">Status</th>
                            <th class="py-2.5 px-2.5 rounded-r-[6px] whitespace-nowrap">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="row in pagedRows"
                            :key="row.id"
                            class="hover:bg-[#F5F8FA]/60 transition"
                        >
                            <td class="py-3 px-3 leading-snug">
                                <p class="font-medium text-[#263238]">
                                    {{ row.nama }}
                                </p>
                                <p class="text-[11px] text-[#607D8B]">
                                    {{ row.perusahaan }}
                                    <span
                                        v-if="
                                            props.isKaprodi &&
                                            row.namaGuruPembimbing
                                        "
                                    >
                                        • Pembimbing:
                                        {{ row.namaGuruPembimbing }}
                                    </span>
                                </p>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ formatScore(row.sikapDudi) }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ formatScore(row.teknisDudi) }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ formatScore(row.keterampilanBaruDudi) }}
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ formatScore(row.laporanPresentasi) }}
                            </td>
                            <td class="py-3 px-3 font-semibold text-[#263238]">
                                {{ formatTotal(row) }}
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.statusKelulusan" />
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-1.5">
                                    <Link
                                        v-if="
                                            row.canEditNilaiGuru !== false &&
                                            row.statusKelulusan === 'Remedial'
                                        "
                                        :href="`/guru/penilaian/${row.id}/edit`"
                                        class="inline-flex items-center px-3 py-2 rounded-[7px] bg-[#FFF7E1] border border-[#E0E7ED] text-[11px] font-medium text-[#886400] hover:bg-[#FFF0C2] transition"
                                    >
                                        Remedial
                                    </Link>
                                    <Link
                                        v-else-if="
                                            row.canEditNilaiGuru !== false &&
                                            row.statusKelulusan === 'Belum lengkap'
                                        "
                                        :href="`/guru/penilaian/${row.id}/edit`"
                                        class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                    >
                                        Input nilai
                                    </Link>
                                    <Link
                                        v-else
                                        :href="`/guru/penilaian/${row.id}`"
                                        class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                    >
                                        {{
                                            props.isKaprodi &&
                                            row.statusKelulusan ===
                                                "Menunggu Pengesahan Kaprodi"
                                                ? "Sahkan / Detail"
                                                : "Detail nilai"
                                        }}
                                    </Link>
                                    <Link
                                        v-if="
                                            row.canEditNilaiGuru !== false &&
                                            (row.statusKelulusan === 'Remedial' ||
                                                row.statusKelulusan === 'Belum lengkap')
                                        "
                                        :href="`/guru/penilaian/${row.id}`"
                                        class="inline-flex items-center px-2.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#607D8B] hover:bg-[#F5F8FA] transition"
                                    >
                                        Detail
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="pagedRows.length === 0">
                            <td
                                colspan="8"
                                class="py-8 text-center text-[#607D8B]"
                            >
                                Belum ada data penilaian untuk filter ini.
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

        <!-- Panduan Kewenangan 2 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4.5">
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-2.5"
            >
                <h3 class="text-[16px] font-semibold text-[#263238]">
                    Penilaian bertahap
                </h3>
                <p class="text-[12px] text-[#607D8B] leading-[1.6]">
                    Tahap 1: Nilai Sikap &amp; Teknis DUDI disinkronkan otomatis
                    dari Pembimbing Perusahaan.<br />
                    Tahap 2: Nilai Analisis Usaha serta Laporan &amp; Presentasi
                    terbuka setelah siswa mengunggah file PDF laporan.<br />
                    Nilai dapat diperbarui setelah remedial selesai.
                </p>
            </section>

            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-2.5"
            >
                <h3 class="text-[16px] font-semibold text-[#263238]">
                    Evaluasi bersama Kaprodi
                </h3>
                <p class="text-[12px] text-[#607D8B] leading-[1.6]">
                    Status Lulus pada rekap adalah hasil evaluasi yang telah
                    disahkan bersama Kaprodi.<br />
                    Guru menyiapkan catatan dan usulan rapat, bukan mengesahkan
                    kelulusan secara sepihak.
                </p>
            </section>
        </div>

        <p class="text-[10px] text-[#607D8B]">
            Bobot resmi Nilai Akhir: Soft Skill/Sikap 50% · Keterampilan 20% ·
            Keterampilan Baru 10% · Analisis Usaha, Laporan &amp; Presentasi 20%.
        </p>
    </GuruLayout>
</template>
