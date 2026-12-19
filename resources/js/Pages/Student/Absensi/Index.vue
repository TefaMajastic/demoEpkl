<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import Icon from "@/Components/Icon.vue";
import { Head, Link } from "@inertiajs/vue3";

const props = defineProps({
    riwayatAbsensi: {
        type: Array,
        default: () => [],
    },
});

// Styling status badge sesuai aturan Obsidian (tanpa telat otomatis):
// Masuk -> Hijau
// Izin -> Oranye
// Sakit -> Merah
// Alpa -> Rose/Merah
const getStatusClass = (status) => {
    const s = String(status || "").toLowerCase().trim();
    switch (s) {
        case "masuk":
        case "hadir":
            return "bg-[#DCFCE7] text-[#15803D]";
        case "izin":
            return "bg-[#FFEDD5] text-[#C2410C]";
        case "sakit":
            return "bg-[#FFE4E6] text-[#BE123C]";
        case "alpa":
        case "alpha":
            return "bg-rose-200 text-rose-900";
        default:
            return "bg-gray-100 text-gray-600";
    }
};

const printRekap = () => {
    window.print();
};
</script>

<template>
    <Head title="Sistem Kehadiran" />

    <AuthenticatedLayout>
        <div
            class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden pb-10"
        >
            <!-- Judul Halaman Asli -->
            <div class="text-center py-10 border-b border-gray-100 mb-8">
                <h1 class="text-2xl font-bold text-black tracking-tight">
                    Sistem Kehadiran PKL
                </h1>
                <p class="text-lg font-semibold text-gray-800 mt-1">
                    Data Kehadiran Peserta PKL di Tempat PKL (DU/DI)
                </p>
            </div>

            <!-- Tabel Riwayat Kehadiran (Read-Only) -->
            <div class="px-6 mb-6 overflow-x-auto">
                <table
                    class="w-full border-collapse bg-white rounded-lg overflow-hidden shadow-sm"
                >
                    <thead>
                        <tr class="bg-[#005B7F] text-white text-center">
                            <th
                                rowspan="2"
                                class="border border-gray-300 p-3 text-sm font-bold w-12"
                            >
                                No
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-300 p-3 text-sm font-bold min-w-[170px]"
                            >
                                Hari / Tanggal
                            </th>
                            <th
                                colspan="2"
                                class="border border-gray-300 p-2 text-sm font-bold uppercase tracking-wider"
                            >
                                Datang
                            </th>
                            <th
                                colspan="2"
                                class="border border-gray-300 p-2 text-sm font-bold uppercase tracking-wider"
                            >
                                Pulang
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-300 p-3 text-sm font-bold w-24"
                            >
                                Bukti Foto
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-300 p-3 text-sm font-bold min-w-[130px]"
                            >
                                Paraf Pembimbing
                            </th>
                            <th
                                rowspan="2"
                                class="border border-gray-300 p-3 text-sm font-bold min-w-[120px]"
                            >
                                Status
                            </th>
                        </tr>
                        <tr class="bg-[#005B7F] text-white text-center">
                            <th
                                class="border border-gray-300 p-2 text-[10px] uppercase font-semibold w-20"
                            >
                                Jam
                            </th>
                            <th
                                class="border border-gray-300 p-2 text-[10px] uppercase font-semibold w-28"
                            >
                                Paraf Siswa
                            </th>
                            <th
                                class="border border-gray-300 p-2 text-[10px] uppercase font-semibold w-20"
                            >
                                Jam
                            </th>
                            <th
                                class="border border-gray-300 p-2 text-[10px] uppercase font-semibold w-28"
                            >
                                Paraf Siswa
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="riwayatAbsensi.length === 0">
                            <td
                                colspan="9"
                                class="border border-gray-300 py-10 text-center text-sm text-gray-400 italic"
                            >
                                Belum ada data kehadiran tercatat.
                            </td>
                        </tr>

                        <tr
                            v-else
                            v-for="(row, i) in riwayatAbsensi"
                            :key="row.id_absensi || i"
                            class="text-center group hover:bg-gray-50 transition-colors"
                        >
                            <td
                                class="border border-gray-300 p-2 text-sm text-gray-600 font-medium"
                            >
                                {{ i + 1 }}
                            </td>
                            <td class="border border-gray-300 p-2.5 text-xs text-gray-800 font-medium text-left">
                                {{ row.tanggal }}
                            </td>
                            <td class="border border-gray-300 p-2 text-xs text-gray-800 font-semibold font-mono w-20">
                                {{ row.jam_datang }}
                            </td>
                            <td
                                class="border border-gray-300 p-2 w-28 text-xs text-gray-400 italic"
                            >
                                {{ row.paraf_datang }}
                            </td>
                            <td class="border border-gray-300 p-2 text-xs text-gray-800 font-semibold font-mono w-20">
                                {{ row.jam_pulang }}
                            </td>
                            <td
                                class="border border-gray-300 p-2 w-28 text-xs text-gray-400 italic"
                            >
                                {{ row.paraf_pulang }}
                            </td>

                            <td class="border border-gray-300 p-2 w-24">
                                <div
                                    v-if="row.foto_datang && row.foto_pulang"
                                    class="flex items-center justify-center gap-1"
                                >
                                    <a
                                        :href="row.foto_datang"
                                        target="_blank"
                                        title="Foto Datang"
                                        class="h-9 w-9 rounded overflow-hidden border border-gray-200 shadow-xs block"
                                    >
                                        <img
                                            :src="row.foto_datang"
                                            alt="Foto Datang"
                                            class="h-full w-full object-cover"
                                        />
                                    </a>
                                    <a
                                        :href="row.foto_pulang"
                                        target="_blank"
                                        title="Foto Pulang"
                                        class="h-9 w-9 rounded overflow-hidden border border-sky-200 shadow-xs block"
                                    >
                                        <img
                                            :src="row.foto_pulang"
                                            alt="Foto Pulang"
                                            class="h-full w-full object-cover"
                                        />
                                    </a>
                                </div>
                                <a
                                    v-else-if="row.foto"
                                    :href="row.foto"
                                    target="_blank"
                                    class="h-10 w-10 mx-auto rounded overflow-hidden border border-gray-200 shadow-xs block"
                                >
                                    <img
                                        :src="row.foto"
                                        alt="Bukti Foto"
                                        class="h-full w-full object-cover"
                                    />
                                </a>
                                <span v-else class="text-[10px] text-gray-400 italic"
                                    >Tidak ada</span
                                >
                            </td>

                            <td class="border border-gray-300 p-2 w-32">
                                <img
                                    v-if="row.paraf_pembimbing"
                                    :src="row.paraf_pembimbing"
                                    alt="Paraf Pembimbing"
                                    class="h-8 mx-auto object-contain"
                                />
                                <span
                                    v-else
                                    class="text-[10px] font-medium text-gray-400 italic"
                                >
                                    Belum Paraf
                                </span>
                            </td>

                            <!-- Kolom Status (Badge Warna Sesuai Obsidian & Approval Khusus Izin/Sakit) -->
                            <td class="border border-gray-300 p-2.5">
                                <span
                                    :class="[
                                        'px-4 py-1.5 rounded-xl text-xs font-bold inline-block min-w-[95px] text-center shadow-2xs',
                                        getStatusClass(row.status),
                                    ]"
                                >
                                    {{ row.status }}
                                </span>
                                <!-- Status Approval hanya muncul jika ada pengajuan (khusus Izin/Sakit) -->
                                <div
                                    v-if="row.status_approval"
                                    class="text-[10px] text-gray-500 capitalize mt-1 font-medium tracking-tight"
                                >
                                    ({{ row.status_approval }})
                                </div>
                                <p
                                    v-if="row.keterangan"
                                    class="text-[10px] text-gray-500 mt-1 max-w-[180px] mx-auto leading-snug"
                                >
                                    {{ row.keterangan }}
                                </p>
                                <div
                                    v-if="row.status_approval === 'rejected'"
                                    class="mt-1 flex items-center justify-center gap-2 text-[10px] font-semibold"
                                >
                                    <Link
                                        :href="route('kehadiran.izin')"
                                        class="text-[#039BE5] hover:underline"
                                    >
                                        Ajukan Ulang Izin
                                    </Link>
                                    <span class="text-gray-300">|</span>
                                    <Link
                                        :href="route('kehadiran.sakit')"
                                        class="text-rose-600 hover:underline"
                                    >
                                        Sakit
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end gap-4 px-6 mb-12 mt-4">
                <button
                    type="button"
                    @click="printRekap"
                    class="flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-bold text-sm shadow-sm hover:bg-gray-50 transition-all cursor-pointer"
                >
                    <Icon name="action/cetak" class="h-5 w-5 text-gray-600" />
                    Cetak
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
