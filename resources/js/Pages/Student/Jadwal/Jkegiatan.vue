<script setup>
import { reactive } from "vue";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const jadwalItems = reactive([
    {
        no: "01",
        kegiatan: "Sosialisasi PKL",
        waktu: "Maret 2025",
        tempat: "Sekolah",
    },
    {
        no: "02",
        kegiatan: "Pendataan dan Pengiriman surat lamaran PKL",
        waktu: "Maret 2025",
        tempat: "Sekolah",
    },
    {
        no: "03",
        kegiatan: "Pelepasan dan Pembekalan PKL",
        waktu: "Maret 2025",
        tempat: "Aula",
    },
    {
        no: "04",
        kegiatan: "Waktu Pelaksanaan PKL di DU/DI",
        waktu: "Maret 2025",
        tempat: "DU/DI",
    },
    {
        no: "05",
        kegiatan: "Monitoring ke 1 (Pengantaran Peserta PKL)",
        waktu: "Maret 2025",
        tempat: "DU/DI",
    },
    {
        no: "06",
        kegiatan: "Monitoring ke 2",
        waktu: "Maret 2025",
        tempat: "DU/DI",
    },
    {
        no: "07",
        kegiatan: "Monitoring ke 3 (Penjemputan Pserta PKL)",
        waktu: "Maret 2025",
        tempat: "DU/DI",
    },
    {
        no: "08",
        kegiatan: "Penyerahan Cindera Mata ke DU/DI",
        waktu: "Maret 2025",
        tempat: "DU/DI",
    },
    {
        no: "09",
        kegiatan: "Bimbingan Laporan dan Presentasi PKL",
        waktu: "Maret 2025",
        tempat: "Sekolah",
    },
    {
        no: "10",
        kegiatan: "Pengumpulan Sertifikat di Jurusan",
        waktu: "Maret 2025",
        tempat: "Sekolah",
    },
]);

const catatanItems = reactive([
    "Pada tanggal 30 Juni 2025 Pukul 08.00 di Aula, Seluruh siswa wajib hadir untuk mendapatkan pembekalan sebelum pemberangkatan PKL",
    "Pada tanggal 30 Juni 2025 Pukul 10.00 di Bengkel Kompetensi Keahlian, wajib hadir untuk mendapatkan pembekalan pada masing-masing Kompetensi Keahlian",
    "Pembekalan oleh Pembimbing PKL disesuaikan dengan kondisi yang ada.",
]);
</script>

<template>
    <Head title="Jadwal Kegiatan PKL" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8 font-sans">
        <div
            class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4"
        >
            <div>
                <h1
                    class="text-3xl font-bold text-black tracking-tight leading-tight"
                >
                    Jadwal Kegiatan Praktik Kerja<br />Lapangan (PKL)
                </h1>
                <p
                    class="text-gray-400 font-semibold mt-2 uppercase tracking-wide text-sm"
                >
                    SMK NEGERI MAJALENGKA TAHUN AJARAN 2025/2026
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button
                    class="flex items-center gap-2 bg-white border border-gray-200 text-gray-800 px-5 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
                >
                    <Icon name="action/edithitam" class="h-4 w-4" />
                    Edit
                </button>
                <button
                    class="flex items-center gap-2 bg-white border border-gray-200 text-gray-800 px-5 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
                >
                    <Icon name="action/cetak" class="h-6 w-6" />
                    Cetak
                </button>
                <button
                    class="flex items-center gap-2 bg-[#039BE5] text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all"
                >
                    <Icon name="action/simpan" class="h-6 w-6" />
                    Simpan Data
                </button>
            </div>
        </div>

        <div
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 overflow-hidden mb-8 p-6 md:p-10"
        >
            <div
                class="overflow-hidden border border-gray-200 rounded-xl shadow-sm"
            >
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 text-black text-sm font-bold">
                            <th
                                class="border-b border-r border-gray-200 p-5 text-center w-20"
                            >
                                No
                            </th>
                            <th
                                class="border-b border-r border-gray-200 p-5 text-center"
                            >
                                Kegiatan
                            </th>
                            <th
                                class="border-b border-r border-gray-200 p-5 text-center w-56"
                            >
                                Waktu Pelaksanaan
                            </th>
                            <th
                                class="border-b border-gray-200 p-5 text-center w-48"
                            >
                                Tempat
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in jadwalItems"
                            :key="item.no"
                            class="hover:bg-gray-50/50 transition-colors"
                        >
                            <td
                                class="border-b border-r border-gray-200 p-5 text-center font-bold text-gray-900"
                            >
                                {{ item.no }}
                            </td>
                            <td
                                class="border-b border-r border-gray-200 p-5 font-bold text-gray-800 pl-6"
                            >
                                {{ item.kegiatan }}
                            </td>
                            <td
                                class="border-b border-r border-gray-200 p-5 text-center font-bold text-gray-800"
                            >
                                {{ item.waktu }}
                            </td>
                            <td
                                class="border-b border-gray-200 p-5 text-center font-bold text-gray-800"
                            >
                                {{ item.tempat }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-2">
            <h3 class="font-bold text-black text-base mb-3">Catatan :</h3>
            <ul class="list-disc pl-6 space-y-1">
                <li
                    v-for="(catatan, index) in catatanItems"
                    :key="index"
                    class="text-black font-bold text-sm"
                >
                    {{ catatan }}
                </li>
            </ul>
        </div>
    </div>
</template>

<style scoped>
table {
    border-spacing: 0;
}
</style>
