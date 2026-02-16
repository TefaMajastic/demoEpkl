<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { ref, computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

// Menggunakan layout tunggal agar Sidebar tetap konsisten
defineOptions({ layout: AuthenticatedLayout });

const page = usePage();
const user = computed(() => page.props.auth.user || { name: "Joe" });

// --- STATE & LOGIC ---
const isEditing = ref(false);
const items = ref([
    {
        id: 1,
        no: "01",
        indikator: "Mengoperasikan perangkat lunak desain",
        nilai_bad: "",
        nilai_good: "",
    },
    {
        id: 2,
        no: "02",
        indikator: "Membuat mockup UI aplikasi mobile",
        nilai_bad: "",
        nilai_good: "",
    },
    {
        id: 3,
        no: "03",
        indikator: "Menerapkan prinsip user experience",
        nilai_bad: "",
        nilai_good: "",
    },
    {
        id: 4,
        no: "04",
        indikator: "Menyusun dokumentasi desain",
        nilai_bad: "",
        nilai_good: "",
    },
    {
        id: 5,
        no: "05",
        indikator: "Melakukan prototyping interaktif",
        nilai_bad: "",
        nilai_good: "",
    },
]);
const kkm = 75;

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

// Fungsi simpan data yang sekarang dipicu oleh tombol di header
const submit = () => {
    isEditing.value = false;
    alert("Data Berhasil Disimpan!");
};
</script>

<template>
    <Head title="Daftar Nilai Keterampilan" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8 font-sans">
        <div
            class="max-w-7xl mx-auto mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4"
        >
            <div class="flex items-center gap-5">
                <div>
                    <h1
                        class="text-3xl font-bold text-black tracking-tight leading-none mb-1"
                    >
                        Daftar Nilai Keterampilan
                    </h1>
                    <p class="text-gray-500 text-sm font-medium">
                        Masukkan skor penilaian keterampilan untuk siswa:
                        <span class="text-black font-bold">{{
                            user.name
                        }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button
                    class="flex items-center gap-2 px-6 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition shadow-sm"
                >
                    <Icon name="action/cetak" class="h-6 w-6" />
                    Cetak
                </button>
                <button
                    @click="submit"
                    class="flex items-center gap-2 px-6 py-2.5 bg-[#039BE5] text-white rounded-xl text-sm font-bold hover:bg-[#0288d1] transition shadow-md"
                >
                    <Icon name="action/simpan" class="h-6 w-6" />
                    Simpan Data
                </button>
            </div>
        </div>

        <div
            class="max-w-7xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-200 p-8 md:p-12 mb-8"
        >
            <!-- HEADER CARD -->
            <div
                class="-mx-8 md:-mx-12 -mt-8 md:-mt-12 mb-8 bg-gray-200 px-8 md:px-12 py-6 rounded-t-[10px]"
            >
                <h2
                    class="font-black text-xl text-black uppercase tracking-tight"
                >
                    Daftar Nilai Keterampilan
                </h2>
            </div>

            <div
                class="overflow-x-auto rounded-xl border border-gray-100 overflow-hidden"
            >
                <table class="tebal-table w-full border-collapse">
                    <thead>
                        <tr
                            class="bg-gray-50 text-black text-[13px] font-black uppercase tracking-[0.1em]"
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
                                TUJUAN PEMBELAJARAN / INDIKATOR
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
                                NILAI YANG DIPEROLEH
                            </th>
                        </tr>
                        <tr
                            class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-center"
                        >
                            <th
                                class="border border-gray-100 px-2 py-3 text-red-500 w-48 font-black uppercase"
                            >
                                Belum Kompeten (&lt; 75)
                            </th>
                            <th
                                class="border border-gray-100 px-2 py-3 text-green-600 w-48 font-black uppercase"
                            >
                                Kompeten (75-100)
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in items"
                            :key="item.id"
                            class="group hover:bg-gray-50/50 transition-colors"
                        >
                            <td
                                class="border border-gray-100 px-4 py-6 text-center font-bold text-gray-900 text-lg"
                            >
                                {{ item.no }}
                            </td>
                            <td
                                class="border border-gray-100 px-6 py-6 font-medium text-gray-700"
                            >
                                <input
                                    v-model="item.indikator"
                                    type="text"
                                    :disabled="!isEditing"
                                    class="w-full border-none bg-transparent p-0 text-base focus:ring-0 disabled:text-gray-700"
                                />
                            </td>
                            <td
                                class="border border-gray-100 px-4 py-6 text-center font-black text-gray-900 text-lg"
                            >
                                {{ kkm }}
                            </td>
                            <td class="border border-gray-100 px-6 py-4">
                                <input
                                    type="number"
                                    v-model="item.nilai_bad"
                                    @input="handleInput(item, 'bad')"
                                    :disabled="
                                        !isEditing || item.nilai_good !== ''
                                    "
                                    class="w-full border border-gray-100 rounded-xl py-3 px-3 text-center text-base font-bold focus:border-red-500 focus:ring-red-500 disabled:bg-gray-50 transition"
                                />
                            </td>
                            <td class="border border-gray-100 px-6 py-4">
                                <input
                                    type="number"
                                    v-model="item.nilai_good"
                                    @input="handleInput(item, 'good')"
                                    :disabled="
                                        !isEditing || item.nilai_bad !== ''
                                    "
                                    class="w-full border border-gray-100 rounded-xl py-3 px-3 text-center text-base font-bold focus:border-green-500 focus:ring-green-500 disabled:bg-gray-50 transition"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-3 mt-12">
                <!-- kiri -->
                <p class="text-xs text-gray-400 font-medium">
                    Terakhir diupdate : Des 20 - 2025 at 12.00
                </p>

                <!-- kanan -->
                <div>
                    <template v-if="!isEditing">
                        <button
                            @click="toggleEdit"
                            class="px-10 py-3 bg-white border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition shadow-sm"
                        >
                            Edit
                        </button>
                    </template>
                    <template v-else>
                        <button
                            @click="toggleEdit"
                            class="px-10 py-3 bg-red-50 text-red-600 border border-red-100 font-bold rounded-xl hover:bg-red-100 transition"
                        >
                            Batal
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6">
            <div
                class="bg-white rounded-[25px] shadow-sm border border-gray-100 p-10 flex gap-6"
            >
                <div class="shrink-0">
                    <Icon name="info/jadwal" class="h-7 w-7 text-orange-500" />
                </div>
                <div>
                    <h3
                        class="font-black text-black mb-4 uppercase tracking-tight text-lg"
                    >
                        Panduan Penilaian
                    </h3>
                    <ul
                        class="text-xs text-gray-500 space-y-2 list-disc pl-4 font-medium"
                    >
                        <li>
                            Isi kolom
                            <span
                                class="text-red-500 font-bold uppercase tracking-tight"
                                >Belum Kompeten</span
                            >
                            jika nilai di bawah 75.
                        </li>
                        <li>
                            Isi kolom
                            <span
                                class="text-green-600 font-bold uppercase tracking-tight"
                                >Kompeten</span
                            >
                            untuk nilai 75 - 100.
                        </li>
                    </ul>
                </div>
            </div>

            <div
                class="bg-white rounded-[25px] shadow-sm border border-gray-100 p-10 flex gap-6"
            >
                <div class="shrink-0">
                    <Icon name="info/peapol" class="h-7 w-7 text-sky-500" />
                </div>
                <div class="w-full">
                    <h3
                        class="font-black text-black mb-4 uppercase tracking-tight text-lg"
                    >
                        Mentor / Pembimbing
                    </h3>
                    <div class="flex items-center gap-5 mt-2">
                        <div
                            class="w-12 h-12 rounded-full bg-sky-500 flex items-center justify-center text-white font-bold text-xl shadow-md"
                        >
                            S
                        </div>
                        <div>
                            <p
                                class="font-black text-xl text-black leading-none"
                            >
                                Steph Curry
                            </p>
                            <p
                                class="text-[11px] text-gray-400 font-bold uppercase mt-1 tracking-widest"
                            >
                                Senior UI/UX Designer
                            </p>
                        </div>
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
</style>
