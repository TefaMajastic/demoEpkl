<script setup>
import { reactive, computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";

defineOptions({ layout: AppLayout });

const form = reactive({
    indikator: [
        {
            teks: "Lorem Ipsum is simply dummy text of the printing and typesetting industry.",
            nilai: 75,
        },
        { teks: "", nilai: null },
        { teks: "", nilai: null },
        { teks: "", nilai: null },
    ],
});

const rataRata = computed(() => {
    const terisi = form.indikator.filter(
        (i) => i.nilai !== null && i.nilai !== "",
    );
    if (terisi.length === 0) return "-";
    const total = terisi.reduce((sum, i) => sum + Number(i.nilai), 0);
    return (total / terisi.length).toFixed(0);
});

const submit = () => {
    console.log("Data Disimpan:", form.indikator);
};
</script>

<template>
    <Head title="Penilaian Soft Skill" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8">
        <div
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 overflow-hidden pb-10"
        >
            <div class="text-center py-10 border-b border-gray-100 mb-8 px-4">
                <h1
                    class="text-2xl font-bold text-black tracking-tight uppercase"
                >
                    Penilaian Soft Skill PKL
                </h1>
                <p class="text-lg font-bold text-gray-900 mt-2">
                    Daftar Nilai Sikap/Soft Skill Peserta PKL
                </p>
            </div>

            <div class="px-6 mb-8 overflow-x-auto">
                <table
                    class="w-full border-collapse border border-gray-300 rounded-lg overflow-hidden"
                >
                    <thead>
                        <tr class="bg-[#005B7F] text-white">
                            <th
                                rowspan="2"
                                class="border border-gray-400 p-4 text-sm font-bold w-16 text-center"
                            >
                                No
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-400 p-4 text-sm font-bold text-center"
                            >
                                Tujuan Pembelajaran/Indikator
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-400 p-4 text-sm font-bold w-20 text-center uppercase"
                            >
                                KKM
                            </th>
                            <th
                                colspan="2"
                                class="border border-gray-400 p-2 text-sm font-bold text-center uppercase tracking-wider"
                            >
                                Nilai yang diperoleh
                            </th>
                        </tr>
                        <tr class="bg-[#005B7F] text-white text-center">
                            <th
                                class="border border-gray-400 p-3 text-[11px] font-bold uppercase w-48 leading-tight"
                            >
                                Belum Kompeten<br />(< 75)
                            </th>
                            <th
                                class="border border-gray-400 p-3 text-[11px] font-bold uppercase w-48 leading-tight"
                            >
                                Kompeten<br />(75 — 100)
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="(row, i) in form.indikator"
                            :key="i"
                            class="bg-white group"
                        >
                            <td
                                class="border border-gray-300 p-4 text-center align-top pt-6 font-bold text-lg text-gray-700"
                            >
                                {{ i + 1 }}
                            </td>

                            <td class="border border-gray-300 p-6 align-top">
                                <textarea
                                    v-model="row.teks"
                                    class="w-full h-24 bg-transparent border-none focus:ring-0 text-[13px] text-gray-800 leading-relaxed resize-none p-0"
                                    placeholder="Masukkan indikator penilaian di sini..."
                                ></textarea>
                            </td>

                            <td
                                class="border border-gray-300 p-4 text-center align-top pt-6 font-bold text-xl text-gray-700"
                            >
                                75
                            </td>

                            <td
                                class="border border-gray-300 p-4 text-center align-top pt-6 font-bold text-xl text-gray-700"
                            >
                                <span
                                    v-if="row.nilai !== null && row.nilai < 75"
                                    >{{ row.nilai }}</span
                                >
                            </td>

                            <td
                                class="border border-gray-300 p-4 text-center align-top pt-6 font-bold text-xl text-gray-700"
                            >
                                <input
                                    type="number"
                                    v-model="row.nilai"
                                    class="w-full bg-transparent border-none focus:ring-0 text-center font-bold text-xl p-0"
                                    placeholder="..."
                                />
                            </td>
                        </tr>

                        <tr class="bg-white font-bold">
                            <td
                                colspan="3"
                                class="border border-gray-300 p-4 text-center text-sm uppercase tracking-wider"
                            >
                                Nilai Rata-Rata
                            </td>
                            <td
                                colspan="2"
                                class="border border-gray-300 p-4 text-center text-2xl text-gray-800"
                            >
                                {{ rataRata }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-start gap-4 px-6 mt-6">
                <button
                    @click="submit"
                    class="flex items-center gap-2 bg-[#039BE5] text-white px-8 py-3 rounded-lg font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"
                        />
                    </svg>
                    Simpan
                </button>

                <button
                    class="flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-8 py-3 rounded-lg font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                        />
                    </svg>
                    Cetak
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Menghilangkan spin button pada input number */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
    -moz-appearance: textfield;
}

textarea:focus,
input:focus {
    outline: none;
    box-shadow: none;
}
</style>
