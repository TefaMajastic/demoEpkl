<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { ref, computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

// Menggunakan layout tunggal untuk konsistensi sidebar
defineOptions({ layout: AuthenticatedLayout });

const page = usePage();
const user = computed(() => page.props.auth.user || { name: "Joe" });

// --- STATE & LOGIC ---
const isEditing = ref(false);
const kkm = 75;

// Data Tabel 1
const itemsAnalisis = ref([
    {
        id: 1,
        no: "01",
        indikator:
            "Peserta didik mampu melakukan analisis usaha secara mandiri melalui pembuatan laporan dan presentasi",
        nilai_bad: "",
        nilai_good: "",
    },
]);

// Data Tabel 2 (Panduan Penilaian)
const itemsPanduan = ref([
    {
        id: 1,
        no: "01",
        indikator: "Laporan PKL",
        isHeader: true,
        nilai_bad: "",
        nilai_good: "",
    },
    {
        id: 2,
        no: "",
        indikator: "a. Bab I Pendahuluan (latar belakang, tujuan)",
        isSub: true,
    },
    {
        id: 3,
        no: "",
        indikator:
            "b. Bab II Proses Pelaksanaan (waktu dan tempat, alat dan perlengkapan, gambar kerja, proses pengerjaan, keselamatan kerja, hasil yang dicapai)",
        isSub: true,
    },
    {
        id: 4,
        no: "",
        indikator:
            "c. Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis dan rencana usaha)",
        isSub: true,
    },
    {
        id: 5,
        no: "",
        indikator: "d. Bab IV Penutup (kesimpulan, saran)",
        isSub: true,
    },
    {
        id: 6,
        no: "",
        indikator:
            "e. Format Penulisan laporan (sistematika, kaidah bahasa sesuai EYD, diketik rapi, dijilid rapi)",
        isSub: true,
    },
    {
        id: 7,
        no: "02",
        indikator: "PRESENTASI",
        isHeader: true,
        nilai_bad: "",
        nilai_good: "",
    },
]);

const toggleEdit = () => {
    isEditing.value = !isEditing.value;
};

const handleInput = (item, type) => {
    if (type === "bad") {
        if (item.nilai_bad !== "") {
            item.nilai_good = "";
            if (item.nilai_bad >= 75) item.nilai_bad = 74;
        }
    } else {
        if (item.nilai_good !== "") {
            item.nilai_bad = "";
            if (item.nilai_good < 75) item.nilai_good = 75;
            if (item.nilai_good > 100) item.nilai_good = 100;
        }
    }
};

const submit = () => {
    isEditing.value = false;
    alert("Data Berhasil Disimpan!");
};
</script>

<template>
    <Head title="Penilaian Laporan" />

    <div class="min-h-screen p-4 sm:p-8 font-sans">
        <div
            class="max-w-7xl mx-auto mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4"
        >
            <div>
                <h1
                    class="text-3xl font-bold text-black tracking-tight leading-none mb-1"
                >
                    Penilaian Laporan & Presentasi
                </h1>
                <p class="text-gray-500 text-sm font-medium">
                    Nilai Analisis Usaha, Laporan PKL, dan Presentasi Peserta
                    Didik
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button
                    class="flex items-center gap-2 px-6 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition shadow-sm"
                >
                    <Icon name="action/cetak" class="h-5 w-5" />
                    Cetak
                </button>
                <button
                    @click="submit"
                    class="flex items-center gap-2 px-6 py-2.5 bg-[#039BE5] text-white rounded-xl text-sm font-bold hover:bg-[#0288d1] transition shadow-md"
                >
                    <Icon name="action/simpan" class="h-5 w-5" />
                    Simpan Data
                </button>
            </div>
        </div>

        <div
            class="max-w-7xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-100 p-8 md:p-12 mb-8 space-y-12"
        >
            <div>
                <h2 class="font-black text-lg text-black tracking-tight mb-6">
                    Daftar Nilai Analisis Usaha/Laporan/Presentasi
                </h2>
                <div
                    class="overflow-x-auto rounded-xl border border-gray-100 overflow-hidden"
                >
                    <table class="w-full border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50 text-black text-[15px] font-black uppercase tracking-wider"
                            >
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-4 py-4 text-center w-16"
                                >
                                    No
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-6 py-4 text-left"
                                >
                                    Tujuan Pembelajaran / Indikator
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-4 py-4 text-center w-24"
                                >
                                    KKM
                                </th>
                                <th
                                    colspan="2"
                                    class="border border-gray-100 px-4 py-3 text-center bg-gray-50/50 text-black"
                                >
                                    Nilai Yang Diperoleh
                                </th>
                            </tr>
                            <tr
                                class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-center border-t border-gray-100"
                            >
                                <th
                                    class="border border-gray-100 px-2 py-3 text-red-500 w-48 font-black"
                                >
                                    Belum Kompeten (< 75)
                                </th>
                                <th
                                    class="border border-gray-100 px-2 py-3 text-green-600 w-48 font-black"
                                >
                                    Kompeten (75-100)
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in itemsAnalisis" :key="item.id">
                                <td
                                    class="border border-gray-100 px-4 py-8 text-center font-bold text-gray-900 text-lg"
                                >
                                    {{ item.no }}
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-8 font-medium text-gray-700 leading-relaxed max-w-md"
                                >
                                    {{ item.indikator }}
                                </td>
                                <td
                                    class="border border-gray-100 px-4 py-8 text-center font-black text-gray-900 text-lg"
                                >
                                    {{ kkm }}
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-4 text-center"
                                >
                                    <input
                                        v-if="isEditing"
                                        type="number"
                                        v-model="item.nilai_bad"
                                        @input="handleInput(item, 'bad')"
                                        :disabled="item.nilai_good !== ''"
                                        class="w-full border border-gray-100 rounded-xl py-3 text-center text-base font-bold focus:border-red-500 focus:ring-0 disabled:bg-gray-50 transition"
                                    />
                                    <span
                                        v-else
                                        class="text-xl font-bold text-gray-400"
                                        >{{ item.nilai_bad || "-" }}</span
                                    >
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-4 text-center"
                                >
                                    <input
                                        v-if="isEditing"
                                        type="number"
                                        v-model="item.nilai_good"
                                        @input="handleInput(item, 'good')"
                                        :disabled="item.nilai_bad !== ''"
                                        class="w-full border border-gray-100 rounded-xl py-3 text-center text-base font-bold focus:border-green-500 focus:ring-0 disabled:bg-gray-50 transition"
                                    />
                                    <span
                                        v-else
                                        class="text-xl font-bold text-gray-400"
                                        >{{ item.nilai_good || "-" }}</span
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <h2
                    class="font-black text-lg text-black uppercase tracking-tight mb-6"
                >
                    Panduan Penilaian Nilai Analisis Usaha/Laporan/Presentasi
                </h2>
                <div
                    class="overflow-x-auto rounded-xl border border-gray-100 overflow-hidden"
                >
                    <table class="w-full border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50 text-black text-[15px] font-black uppercase tracking-wider"
                            >
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-4 py-4 text-center w-16"
                                >
                                    No
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-6 py-4 text-left"
                                >
                                    Indikator
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-100 px-4 py-4 text-center w-24"
                                >
                                    KKM
                                </th>
                                <th
                                    colspan="2"
                                    class="border border-gray-100 px-4 py-3 text-center bg-gray-50/50 text-black font-black"
                                >
                                    Nilai Yang Diperoleh
                                </th>
                            </tr>
                            <tr
                                class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-center border-t border-gray-100"
                            >
                                <th
                                    class="border border-gray-100 px-2 py-3 text-red-500 w-48 font-black"
                                >
                                    Belum Kompeten (< 75)
                                </th>
                                <th
                                    class="border border-gray-100 px-2 py-3 text-green-600 w-48 font-black"
                                >
                                    Kompeten (75-100)
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in itemsPanduan"
                                :key="item.id"
                                :class="item.isHeader ? 'bg-white' : 'bg-white'"
                            >
                                <td
                                    class="border border-gray-100 px-4 py-4 text-center font-bold text-gray-900"
                                >
                                    {{ item.no }}
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-4"
                                    :class="
                                        item.isHeader
                                            ? 'font-bold text-black text-base'
                                            : 'text-xs text-gray-600 pl-10'
                                    "
                                >
                                    {{ item.indikator }}
                                </td>
                                <td
                                    class="border border-gray-100 px-4 py-4 text-center font-bold text-gray-700"
                                >
                                    {{ item.isHeader ? kkm : "" }}
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-4 text-center"
                                >
                                    <template v-if="item.isHeader">
                                        <input
                                            v-if="isEditing"
                                            type="number"
                                            v-model="item.nilai_bad"
                                            @input="handleInput(item, 'bad')"
                                            :disabled="item.nilai_good !== ''"
                                            class="w-full border border-gray-100 rounded-xl py-2 text-center text-sm font-bold focus:border-red-500 focus:ring-0 transition"
                                        />
                                        <span
                                            v-else
                                            class="text-lg font-bold text-gray-400"
                                            >{{ item.nilai_bad || "-" }}</span
                                        >
                                    </template>
                                </td>
                                <td
                                    class="border border-gray-100 px-6 py-4 text-center"
                                >
                                    <template v-if="item.isHeader">
                                        <input
                                            v-if="isEditing"
                                            type="number"
                                            v-model="item.nilai_good"
                                            @input="handleInput(item, 'good')"
                                            :disabled="item.nilai_bad !== ''"
                                            class="w-full border border-gray-100 rounded-xl py-2 text-center text-sm font-bold focus:border-green-500 focus:ring-0 transition"
                                        />
                                        <span
                                            v-else
                                            class="text-lg font-bold text-gray-400"
                                            >{{ item.nilai_good || "-" }}</span
                                        >
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="flex flex-col md:flex-row justify-between items-center gap-4 pt-4"
            >
                <p
                    class="text-[11px] text-gray-400 font-bold uppercase tracking-widest"
                >
                    Terakhir diupdate : Des 20 - 2025 at 12.00
                </p>

                <div class="flex gap-3">
                    <template v-if="!isEditing">
                        <button
                            @click="toggleEdit"
                            class="px-12 py-3 bg-white border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition shadow-sm"
                        >
                            Edit
                        </button>
                    </template>
                    <template v-else>
                        <button
                            @click="toggleEdit"
                            class="px-12 py-3 bg-red-50 text-red-600 border border-red-100 font-bold rounded-xl hover:bg-red-100 transition"
                        >
                            Batal
                        </button>
                    </template>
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
</style>
