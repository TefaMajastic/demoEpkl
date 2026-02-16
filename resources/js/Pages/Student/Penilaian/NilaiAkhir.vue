<script setup>
import { reactive } from "vue";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

// Data dummy sesuai dengan yang ada di gambar
const studentInfo = reactive({
    nama: "Lebron james",
    id: "13762841",
    jurusan: "RPL",
});

const gradeItems = [
    {
        no: "01",
        kompetensi: "Nilai Soft Skill/Sikap (halaman 37)",
        bobot: "50%",
    },
    {
        no: "02",
        kompetensi: "Nilai Soft Skill/Sikap (halaman 37)",
        bobot: "20%",
    },
    {
        no: "03",
        kompetensi: "Nilai Soft Skill/Sikap (halaman 37)",
        bobot: "10%",
    },
    {
        no: "04",
        kompetensi: "Nilai Soft Skill/Sikap (halaman 37)",
        bobot: "20%",
    },
];
</script>

<template>
    <Head title="Nilai Akhir" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8 font-sans">
        <div
            class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4"
        >
            <div>
                <h1 class="text-3xl font-black text-black tracking-tight">
                    Nilai Akhir Siswa
                </h1>
                <p class="text-gray-400 font-medium">
                    Penilaian Akhir keterampilan siswa
                </p>
            </div>
            <div class="flex gap-4">
                <button
                    class="flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-6 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
                >
                    <Icon name="action/cetak" class="h-6 w-6" />
                    Cetak
                </button>
                <button
                    class="flex items-center gap-2 bg-[#039BE5] text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all"
                >
                    <Icon name="action/simpan" class="h-6 w-6" />
                    Simpan
                </button>
            </div>
        </div>

        <div
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden mb-10"
        >
            <div class="p-8 border-b border-gray-100 bg-white">
                <div class="flex flex-col gap-1">
                    <div class="flex items-start gap-4">
                        <Icon
                            name="info/laporanakhirbiru"
                            class="h-8 w-8 shrink-0"
                        />
                        <h2
                            class="text-3xl font-extrabold text-black tracking-tight leading-none"
                        >
                            Laporan penilaian akhir
                        </h2>
                    </div>

                    <p class="text-gray-400 font-bold text-sm">
                        Akademik Tahun 2024/2025
                    </p>
                </div>
            </div>

            <div class="p-10 border-b border-gray-100">
                <div
                    class="flex flex-wrap justify-center items-center gap-64 text-center"
                >
                    <!-- Nama -->
                    <div>
                        <p
                            class="text-gray-500 font-bold text-base uppercase tracking-widest mb-2"
                        >
                            Nama Siswa
                        </p>
                        <p
                            class="text-black font-black text-xl tracking-tight uppercase"
                        >
                            {{ studentInfo.nama }}
                        </p>
                    </div>

                    <!-- ID -->
                    <div>
                        <p
                            class="text-gray-500 font-bold text-base uppercase tracking-widest mb-2"
                        >
                            ID Siswa
                        </p>
                        <p class="text-black font-black text-xl tracking-tight">
                            {{ studentInfo.id }}
                        </p>
                    </div>

                    <!-- Jurusan -->
                    <div>
                        <p
                            class="text-gray-500 font-bold text-base uppercase tracking-widest mb-2"
                        >
                            Nama Jurusan
                        </p>
                        <p
                            class="text-black font-black text-xl tracking-tight uppercase"
                        >
                            {{ studentInfo.jurusan }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-8 md:p-12">
                <h3 class="font-bold text-black mb-8 text-xl tracking-tight">
                    Daftar Nilai Akhir PKL
                </h3>

                <div
                    class="overflow-hidden border border-gray-200 rounded-[20px] shadow-sm"
                >
                    <table class="w-full border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50 text-black text-[11px] font-black uppercase tracking-[0.1em]"
                            >
                                <th
                                    class="border-b border-r border-gray-200 p-5 text-center w-20"
                                >
                                    No
                                </th>
                                <th
                                    class="border-b border-r border-gray-200 p-5 text-center"
                                >
                                    CAPAIAN KOMPETENSI
                                </th>
                                <th
                                    class="border-b border-r border-gray-200 p-5 text-center w-48"
                                >
                                    Nilai Bobot
                                </th>
                                <th
                                    class="border-b border-gray-200 p-5 text-center w-48"
                                >
                                    Nilai
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in gradeItems"
                                :key="item.no"
                                class="hover:bg-gray-50/50 transition-colors"
                            >
                                <td
                                    class="border-b border-r border-gray-200 p-6 text-center font-bold text-gray-900"
                                >
                                    {{ item.no }}
                                </td>
                                <td
                                    class="border-b border-r border-gray-200 p-6 font-bold text-gray-700"
                                >
                                    {{ item.kompetensi }}
                                </td>
                                <td
                                    class="border-b border-r border-gray-200 p-6 text-center font-bold text-gray-900"
                                >
                                    {{ item.bobot }}
                                </td>
                                <td class="border-b border-gray-200 p-6"></td>
                            </tr>
                            <tr class="bg-gray-50/30">
                                <td
                                    colspan="2"
                                    class="border-r border-gray-200 p-6 text-center text-sm font-black uppercase tracking-[0.2em]"
                                >
                                    Nilai Akhir
                                </td>
                                <td
                                    class="border-r border-gray-200 p-6 text-center text-sm text-[#039BE5] font-black"
                                >
                                    100%
                                </td>
                                <td class="p-6"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div
            class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-8 mb-12"
        >
            <div
                v-for="i in 2"
                :key="i"
                class="bg-white border border-gray-100 rounded-[25px] p-12 flex flex-col items-center justify-between min-h-[300px] shadow-sm"
            >
                <p
                    class="text-gray-200 font-bold italic tracking-[0.3em] text-lg uppercase"
                >
                    Paraf Digital
                </p>
                <div
                    class="w-full border-t border-gray-100 pt-8 text-center max-w-[350px]"
                >
                    <p class="text-black font-black text-xl tracking-tight">
                        Nama Pembimbing
                    </p>
                    <p
                        class="text-gray-400 text-sm font-bold mt-1 uppercase tracking-widest"
                    >
                        Title
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
table {
    border-spacing: 0;
}
</style>
