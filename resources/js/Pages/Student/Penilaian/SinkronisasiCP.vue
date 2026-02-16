<script setup>
import { reactive } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";

defineOptions({ layout: AppLayout });

const form = reactive({
    cp_inputs: [
        "Lorem Ipsum is simply dummy text of the printing and typesetting industry.",
        "",
        "",
        "",
    ],
});

const cp_descriptions = [
    "Pada akhir fase F, peserta didik mampu menerapkan etika berkomunikasi secara lisan dan tulisan, integritas (antara lain jujur, disiplin, komitmen, dan tanggung jawab), etos kerja, bekerja secara mandiri dan/atau bekerja di dalam tim, kepedulian sosial dan lingkungan, serta ketaatan terhadap norma, K3LH, dan POS yang berlaku di dunia kerja.",
    "Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis pada pekerjaan sesuai POS yang berlaku di dunia kerja.**",
    "Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis baru sesuai kompetensi teknis yang belum tuntas dipelajari sesuai konsekuensi keahlian.",
    "Pada akhir fase F, peserta didik mampu melakukan analisis usaha secara mandiri.",
];

const submit = () => {
    console.log("Data Disimpan:", form.cp_inputs);
};
</script>

<template>
    <Head title="Sinkronisasi CP" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8">
        <div
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 overflow-hidden pb-10"
        >
            <div class="text-center py-10 border-b border-gray-100 mb-8 px-4">
                <h1
                    class="text-2xl font-bold text-black tracking-tight uppercase"
                >
                    Sinkronisasi Capaian Pembelajaran
                </h1>
                <p class="text-lg font-bold text-gray-900 mt-2 leading-tight">
                    SINKRONISASI CAPAIAN PEMBELAJARAN (CP) DAN<br />
                    KETERLAKSANAAN KEGIATAN PKL DI DU/DI
                </p>
            </div>

            <div class="px-6 mb-8 overflow-x-auto">
                <table class="w-full border-collapse border border-gray-300">
                    <thead>
                        <tr class="bg-[#56C0EF] text-white">
                            <th
                                class="border border-gray-400 p-4 text-lg font-bold w-16 text-center uppercase"
                            >
                                No
                            </th>
                            <th
                                class="border border-gray-400 p-4 text-sm font-semibold text-center"
                            >
                                Capaian Pembelajaran (CP)
                            </th>
                            <th
                                class="border border-gray-400 p-4 text-sm font-semibold text-center w-[40%]"
                            >
                                Bentuk Pekerjaan yang<br />dilaksanakan di DU/DI
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="(text, i) in cp_descriptions"
                            :key="i"
                            class="bg-white"
                        >
                            <td
                                class="border border-gray-300 p-4 text-center align-top pt-8"
                            >
                                <span
                                    class="text-2xl font-medium text-gray-700"
                                    >{{ i + 1 }}</span
                                >
                                <div
                                    class="mt-1 text-4xl font-black text-gray-300 leading-none"
                                >
                                    .
                                </div>
                            </td>

                            <td class="border border-gray-300 p-6 align-top">
                                <p
                                    class="text-[13px] leading-relaxed text-gray-800 font-medium"
                                >
                                    {{ text }}
                                </p>
                            </td>

                            <td class="border border-gray-300 p-6 align-top">
                                <div
                                    class="bg-[#E9E9E9] rounded-[15px] p-4 min-h-[180px] border border-gray-200 shadow-inner"
                                >
                                    <textarea
                                        v-model="form.cp_inputs[i]"
                                        class="w-full h-32 bg-transparent border-none focus:ring-0 text-sm text-gray-700 placeholder-gray-400 resize-none leading-relaxed"
                                        placeholder="Tuliskan bentuk pekerjaan yang relevan di sini..."
                                    ></textarea>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end gap-4 px-6 mt-4">
                <button
                    class="flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-8 py-2.5 rounded-lg font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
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

                <button
                    @click="submit"
                    class="flex items-center gap-2 bg-[#039BE5] text-white px-8 py-2.5 rounded-lg font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all"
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
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Menghilangkan border focus default agar tampilan lebih clean */
textarea:focus {
    outline: none;
    box-shadow: none;
}

/* Memastikan tabel memiliki border yang jelas saat di print atau di layar */
table {
    border-spacing: 0;
}
</style>
