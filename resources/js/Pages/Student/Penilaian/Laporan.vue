<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import PenilaianTable from "@/Components/PenilaianTable.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    analisisItems: {
        type: Array,
        default: () => [],
    },
    panduanItems: {
        type: Array,
        default: () => [],
    },
    kkm: {
        type: Number,
        default: 75,
    },
    lastUpdated: {
        type: String,
        default: null,
    },
});

const kkm = computed(() => props.kkm ?? 75);

// Data Tabel 1 - Analisis Usaha (Read-Only dari Inertia Props)
const itemsAnalisis = computed(() => props.analisisItems);

// Data Tabel 2 - Panduan Penilaian (Read-Only dari Inertia Props)
const itemsPanduan = computed(() => props.panduanItems);

const hitungRataRataSub = (headerId) => {
    const subItems = itemsPanduan.value.filter(
        (item) => item.parentId === headerId && item.isSub,
    );

    const terisi = subItems.filter(
        (sub) =>
            sub.nilai !== null && sub.nilai !== "" && sub.nilai !== undefined,
    );

    if (terisi.length === 0) return null;

    const total = terisi.reduce((sum, sub) => sum + Number(sub.nilai), 0);
    return Math.round(total / terisi.length);
};

const getNilaiUntukHeader = (item) => {
    if (!item.isHeader) return item.nilai;
    const rataRata = hitungRataRataSub(item.id);
    return rataRata !== null ? rataRata : item.nilai || "";
};

const nilaiRataRataAkhir = computed(() => {
    const headers = itemsPanduan.value.filter((item) => item.isHeader);
    const nilaiHeaders = [];

    headers.forEach((header) => {
        const nilai = hitungRataRataSub(header.id);
        if (nilai !== null) {
            nilaiHeaders.push(nilai);
        }
    });

    if (nilaiHeaders.length === 0) return "-";

    const total = nilaiHeaders.reduce((sum, n) => sum + n, 0);
    return Math.round(total / nilaiHeaders.length);
});

const statusNilaiAkhir = computed(() => {
    const nilai = nilaiRataRataAkhir.value;
    if (nilai === "-" || nilai === "") return null;
    return nilai >= kkm.value ? "Kompeten" : "Belum Kompeten";
});

const statusClassNilaiAkhir = computed(() => {
    const nilai = nilaiRataRataAkhir.value;
    if (nilai === "-" || nilai === "") return "";
    return nilai >= kkm.value
        ? "text-green-700 bg-green-100"
        : "text-red-700 bg-red-100";
});
const printPage = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <Head title="Penilaian Laporan" />

    <div class="min-h-screen bg-[#f4f7f9] sm:p-2 md:p-4 font-sans">
        <div class="max-w-7xl mx-auto">
            <!-- Header & Tombol Aksi -->
            <div
                class="flex flex-col md:flex-row justify-between items-start md:items-end mb-6 gap-4"
            >
                <div>
                    <h1
                        class="text-[32px] font-bold text-gray-900 tracking-tight"
                    >
                        Penilaian Laporan & Presentasi
                    </h1>
                    <p class="text-xl font-medium text-gray-400 mt-1">
                        Nilai Analisis Usaha, Laporan PKL, dan Presentasi
                        Peserta Didik
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- GURU/ADMIN ONLY: tombol Edit & Simpan Data disembunyikan untuk Siswa (UC-NIL-04 bersifat Read-Only; penilaian diinput Guru pada Portal Guru) -->
                    <button
                        type="button"
                        @click="printPage"
                        class="flex items-center gap-2 px-6 sm:px-8 py-3 bg-white border border-gray-200 rounded-lg text-gray-800 font-bold hover:bg-gray-50 transition shadow-sm"
                    >
                        <Icon name="action/cetak" class="w-5 h-5" />
                        Cetak
                    </button>
                </div>
            </div>

            <hr class="border-gray-300 mb-8" />

            <!-- Card Tabel -->
            <div
                class="bg-white rounded-xl shadow-sm border border-gray-300 overflow-hidden mb-8"
            >
                <div class="bg-[#f8fafc] px-8 py-6 border-b border-gray-300">
                    <h2 class="font-bold text-lg text-black">
                        Daftar Nilai Analisis Usaha/Laporan/Presentasi
                    </h2>
                </div>

                <div class="p-8 space-y-12">
                    <!-- Tabel 1: Analisis Usaha -->
                    <div>
                        <h3
                            class="font-bold text-base text-black uppercase tracking-tight mb-4"
                        >
                            Analisis Usaha
                        </h3>
                        <div
                            class="rounded-xl overflow-hidden border border-gray-300"
                        >
                            <PenilaianTable
                                :items="itemsAnalisis"
                                :kkm="kkm"
                                :showAverage="false"
                                :readonly="true"
                                :statusLabels="{
                                    competent: 'Kompeten',
                                    notCompetent: 'Belum Kompeten',
                                }"
                            />
                        </div>
                    </div>

                    <!-- Tabel 2: Panduan Penilaian -->
                    <div>
                        <h3
                            class="font-bold text-base text-black uppercase tracking-tight mb-4"
                        >
                            Panduan Penilaian
                        </h3>
                        <div
                            class="rounded-xl overflow-x-auto border border-gray-300"
                        >
                            <table class="w-full min-w-[640px] border-collapse">
                                <thead>
                                    <tr class="bg-[#025E88] text-white">
                                        <th
                                            rowspan="2"
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold w-16 text-center align-middle"
                                        >
                                            NO
                                        </th>
                                        <th
                                            rowspan="2"
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold text-center align-middle"
                                        >
                                            INDIKATOR
                                        </th>
                                        <th
                                            rowspan="2"
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold w-24 text-center align-middle"
                                        >
                                            KKM
                                        </th>
                                        <th
                                            colspan="2"
                                            class="border-b border-[#044a6b] p-4 text-xs font-bold text-center align-middle"
                                        >
                                            NILAI YANG DIPEROLEH
                                        </th>
                                    </tr>
                                    <tr class="bg-[#025E88] text-white">
                                        <th
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold text-center w-56"
                                        >
                                            Nilai
                                        </th>
                                        <th
                                            class="p-4 text-xs font-bold text-center w-56"
                                        >
                                            KOMPETEN ATAU TIDAK KOMPETEN
                                            (75-100)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="item in itemsPanduan"
                                        :key="item.id"
                                        class="border-t border-gray-300 hover:bg-gray-50/50 transition-colors"
                                    >
                                        <td
                                            class="border-r border-gray-400 p-4 text-center font-bold text-gray-900"
                                        >
                                            {{ item.no }}
                                        </td>
                                        <td
                                            class="border-r border-gray-400 p-4"
                                            :class="
                                                item.isHeader
                                                    ? 'font-bold text-black text-sm'
                                                    : item.isSub
                                                      ? 'text-xs text-gray-600 pl-6'
                                                      : 'text-sm text-gray-700'
                                            "
                                        >
                                            {{ item.indikator }}
                                        </td>
                                        <td
                                            class="border-r border-gray-400 p-4 text-center font-bold text-gray-700"
                                        >
                                            {{ item.isHeader ? kkm : "" }}
                                        </td>
                                        <td
                                            class="border-r border-gray-400 p-4 text-center"
                                            :class="
                                                item.isSub
                                                    ? 'bg-red-50/10'
                                                    : item.isHeader
                                                      ? 'bg-gray-50'
                                                      : ''
                                            "
                                        >
                                            <template v-if="item.isSub">
                                                <span
                                                    class="text-sm font-bold"
                                                    :class="
                                                        item.nilai !== null &&
                                                        item.nilai !== '' &&
                                                        item.nilai !== undefined
                                                            ? 'text-gray-800'
                                                            : 'text-gray-400'
                                                    "
                                                >
                                                    {{
                                                        item.nilai !== null &&
                                                        item.nilai !== "" &&
                                                        item.nilai !== undefined
                                                            ? item.nilai
                                                            : "-"
                                                    }}
                                                </span>
                                            </template>
                                            <template v-else-if="item.isHeader">
                                                <!-- Parent/Header: kolom kosong, hanya tanda "-" -->
                                                <span
                                                    class="text-lg font-bold text-gray-400"
                                                    >-</span
                                                >
                                            </template>
                                        </td>
                                        <td
                                            class="p-4 text-center"
                                            :class="
                                                item.isSub
                                                    ? 'bg-green-50/10'
                                                    : item.isHeader
                                                      ? 'bg-gray-50'
                                                      : ''
                                            "
                                        >
                                            <template v-if="item.isSub">
                                                <span
                                                    v-if="
                                                        item.nilai !== null &&
                                                        item.nilai !== ''
                                                    "
                                                    class="text-xs font-bold px-3 py-1 rounded-lg inline-block"
                                                    :class="
                                                        item.nilai >= kkm
                                                            ? 'text-green-700 bg-green-100'
                                                            : 'text-red-700 bg-red-100'
                                                    "
                                                >
                                                    {{
                                                        item.nilai >= kkm
                                                            ? "Kompeten"
                                                            : "Belum Kompeten"
                                                    }}
                                                </span>
                                                <span
                                                    v-else
                                                    class="text-xs font-bold text-gray-400"
                                                    >-</span
                                                >
                                            </template>
                                            <template v-else-if="item.isHeader">
                                                <!-- Parent/Header: kolom kosong, hanya tanda "-" -->
                                                <span
                                                    class="text-sm font-bold text-gray-400"
                                                    >-</span
                                                >
                                            </template>
                                        </td>
                                    </tr>
                                </tbody>

                                <!-- REVISI: Menggabungkan baris Rata-Rata dan Status menjadi satu baris sejajar -->
                                <tfoot class="border-t-2 border-gray-400">
                                    <tr class="bg-white">
                                        <td
                                            colspan="3"
                                            class="border-r-2 border-gray-400 p-6 text-center text-sm font-bold text-gray-900"
                                        >
                                            Nilai Rata-Rata Akhir
                                        </td>

                                        <!-- Kolom Nilai Rata-Rata Akhir -->
                                        <td
                                            class="border-r-2 border-gray-400 p-6 text-center text-2xl font-bold text-gray-700 bg-gray-50"
                                        >
                                            {{ nilaiRataRataAkhir }}
                                        </td>

                                        <!-- Kolom Status Akhir Otomatis -->
                                        <td class="p-6 text-center bg-gray-50">
                                            <span
                                                v-if="statusNilaiAkhir"
                                                class="text-sm font-bold px-4 py-2 rounded-lg inline-block"
                                                :class="statusClassNilaiAkhir"
                                            >
                                                {{ statusNilaiAkhir }}
                                            </span>
                                            <span
                                                v-else
                                                class="text-sm font-bold text-gray-400"
                                            >
                                                Otomatis
                                            </span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div
                        class="flex flex-col md:flex-row justify-between items-center gap-4 pt-4"
                    >
                        <p
                            class="text-[11px] text-gray-400 font-bold uppercase tracking-widest"
                        >
                            Terakhir diupdate :
                            {{ props.lastUpdated || "Belum ada penilaian" }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
input:focus {
    outline: none;
    box-shadow: none;
}
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type="number"] {
    -moz-appearance: textfield;
}

/* Custom Scrollbar Majastic */
.custom-scrollbar::-webkit-scrollbar {
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
</style>
