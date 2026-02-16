<script setup>
import { reactive } from "vue";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

// Data Summary Cards
const summaryData = reactive([
    {
        title: "Total Kegiatan",
        value: "6 Kegiatan",
        icon: "info/jadwal",
        iconBg: "bg-blue-100",
        iconColor: "text-blue-500",
    },
    {
        title: "Total Pemateri",
        value: "4 Pemateri",
        icon: "info/grouporange",
        iconBg: "bg-orange-100",
        iconColor: "text-orange-500",
    },
]);

const jadwalPembekalan = reactive([
    {
        no: "01",
        kegiatan: "Pembukaan",
        pemateri: "Kepala Sekolah\nWakasek\nKomite",
        waktu: "07.15 - 08.00",
        tempat: "Aula",
    },
    {
        no: "02",
        kegiatan: "Etos Kerja di DU/DI",
        pemateri: "Jaja Sudrajat, S.Pd.\n(Ketua Pelaksana PKL)",
        waktu: "08.00 - 08.30",
        tempat: "Aula",
    },
    {
        no: "03",
        kegiatan: "Kebijakan Program PKL",
        pemateri: "Enceng Anas Kurniawan, S.Pd.\n(Sekretaris PKL)",
        waktu: "08.30 - 09.00",
        tempat: "Aula",
    },
    {
        no: "04",
        kegiatan: "Istirahat dan konsentrasi keahlian",
        pemateri: "-",
        waktu: "09.00 - 09.30",
        tempat: "(Istirahat)",
    },
    {
        no: "05",
        kegiatan: "Cara Pengisian Jurnal PKL",
        pemateri: "Kepala Konsentrasi Keahlian",
        waktu: "10.00 - 10.30",
        tempat: "Bengkel",
    },
    {
        no: "06",
        kegiatan: "Administraasi PKL",
        pemateri: "Kepala Bengkel",
        waktu: "10.30 - 11.00",
        tempat: "Bengkel",
    },
    { no: "07", kegiatan: "", pemateri: "", waktu: "", tempat: "" },
    { no: "08", kegiatan: "", pemateri: "", waktu: "", tempat: "" },
    { no: "09", kegiatan: "", pemateri: "", waktu: "", tempat: "" },
    { no: "10", kegiatan: "", pemateri: "", waktu: "", tempat: "" },
]);
</script>

<template>
    <Head title="Jadwal Pembekalan PKL" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8 font-sans">
        <div
            class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4"
        >
            <div>
                <h1
                    class="text-3xl font-bold text-black tracking-tight leading-tight"
                >
                    Jadwal Kegiatan Pembekalan (PKL)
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
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 mb-8 p-8 flex flex-col sm:flex-row justify-center items-center gap-8"
        >
            <div
                v-for="(item, index) in summaryData"
                :key="index"
                class="flex items-center gap-5 border border-gray-200 rounded-xl px-8 py-5 min-w-[280px] shadow-sm"
            >
                <div
                    :class="[
                        `w-12 h-12 rounded-lg flex items-center justify-center shrink-0`,
                        item.iconBg,
                        item.iconColor,
                    ]"
                >
                    <Icon :name="item.icon" class="w-6 h-6" />
                </div>
                <div>
                    <p
                        class="text-[#039BE5] text-xs font-bold mb-1"
                        :class="index === 1 ? 'text-orange-400' : ''"
                    >
                        {{ item.title }}
                    </p>
                    <p class="text-black font-extrabold text-sm">
                        {{ item.value }}
                    </p>
                </div>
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
                                class="border-b border-r border-gray-200 p-5 text-center"
                            >
                                Pemateri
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
                            v-for="item in jadwalPembekalan"
                            :key="item.no"
                            class="hover:bg-gray-50/50 transition-colors"
                        >
                            <td
                                class="border-b border-r border-gray-200 p-5 text-center font-bold text-gray-900"
                            >
                                {{ item.no }}
                            </td>
                            <td
                                class="border-b border-r border-gray-200 p-5 font-bold text-gray-800"
                            >
                                {{ item.kegiatan }}
                            </td>
                            <td
                                class="border-b border-r border-gray-200 p-5 font-bold text-gray-800 whitespace-pre-line"
                            >
                                {{ item.pemateri }}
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
    </div>
</template>

<style scoped>
table {
    border-spacing: 0;
}
</style>
