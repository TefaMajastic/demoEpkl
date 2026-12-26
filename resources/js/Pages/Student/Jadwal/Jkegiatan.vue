<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    tahunAjaran: {
        type: String,
        default: "",
    },
    jadwalItems: {
        type: Array,
        default: () => [],
    },
    catatanItems: {
        type: Array,
        default: () => [],
    },
});

const printPage = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <Head title="Jadwal Kegiatan PKL" />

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
                SMK NEGERI 1 MAJALENGKA TAHUN AJARAN {{ props.tahunAjaran }}
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            <!-- ADMIN ONLY: tombol Edit & Simpan Data disembunyikan di halaman Siswa (Siswa hanya Read-Only + Cetak; form edit khusus Portal Admin menyimpan JSON via JadwalStorageService) -->
            <button
                type="button"
                @click="printPage"
                class="flex items-center gap-2 bg-white border border-gray-200 text-gray-800 px-5 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
            >
                <Icon name="action/cetak" class="h-6 w-6" />
                Cetak
            </button>
        </div>
    </div>

    <div
        class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 overflow-hidden mb-8 p-4 sm:p-6 md:p-10"
    >
        <div
            class="overflow-x-auto border border-gray-200 rounded-xl shadow-sm"
        >
            <table class="w-full min-w-[560px] border-collapse">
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
                        v-for="item in props.jadwalItems"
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
                v-for="(catatan, index) in props.catatanItems"
                :key="index"
                class="text-black font-bold text-sm"
            >
                {{ catatan }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
table {
    border-spacing: 0;
}
</style>
