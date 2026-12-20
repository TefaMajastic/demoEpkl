<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    studentInfo: {
        type: Object,
        required: true,
    },
    gradeItems: {
        type: Array,
        default: () => [],
    },
    totalNilai: {
        type: Number,
        default: null,
    },
    kelulusan: {
        type: String,
        default: "Belum lengkap",
    },
    statusPengesahan: {
        type: String,
        default: "",
    },
    catatan: {
        type: String,
        default: "",
    },
    signatures: {
        type: Object,
        default: () => ({
            dudi: { nama: "Pembimbing Industri", jabatan: "Pembimbing DUDI" },
            sekolah: {
                nama: "Kepala Program Studi",
                jabatan: "Kepala Program Studi",
                isApproved: false,
            },
        }),
    },
});

const statusBadgeClass = computed(() => {
    const k = String(props.kelulusan || "").toLowerCase();
    if (k === "lulus") return "bg-emerald-100 text-emerald-700";
    if (k === "remedial") return "bg-amber-100 text-amber-800";
    if (k === "tidak lulus") return "bg-red-100 text-red-700";
    if (k.includes("menunggu")) return "bg-sky-100 text-sky-700";
    return "bg-gray-100 text-gray-600";
});

const triggerPrint = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <Head title="Nilai Akhir" />

    <div class="min-h-screen bg-[#f4f7f9] sm:p-2 md:p-4 font-sans">
        <div class="max-w-7xl mx-auto">
            <!-- Header Atas & Tombol Aksi Sesuai Figma -->
            <div
                class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4 print:hidden"
            >
                <div>
                    <h1
                        class="text-[32px] font-bold text-gray-900 tracking-tight"
                    >
                        Nilai Akhir Siswa
                    </h1>
                    <p class="text-xl font-medium text-gray-400 mt-1">
                        Rekapitulasi nilai akhir dan status kelulusan PKL
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="triggerPrint"
                        class="flex items-center gap-2 px-8 py-3 bg-white border border-gray-200 rounded-lg text-gray-800 font-bold hover:bg-gray-50 transition shadow-sm"
                    >
                        <Icon
                            name="action/cetak"
                            class="h-5 w-5 text-gray-800"
                        />
                        Cetak
                    </button>
                </div>
            </div>

            <!-- Wadah Utama Laporan Penilaian Akhir -->
            <div
                class="bg-white rounded-2xl shadow-sm border border-gray-300 overflow-hidden mb-8"
            >
                <div
                    class="px-8 py-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                    <div>
                        <div class="flex items-center gap-3">
                            <Icon
                                name="info/laporanakhirbiru"
                                class="h-8 w-8 shrink-0"
                            />
                            <h2 class="text-2xl font-bold text-black">
                                Laporan penilaian akhir
                            </h2>
                        </div>
                        <p class="text-gray-400 font-medium text-sm mt-1 ml-11">
                            Tahun Ajaran {{ studentInfo.tahunAjaran }} •
                            {{ studentInfo.perusahaan }}
                        </p>
                    </div>

                    <span
                        class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold self-start sm:self-auto"
                        :class="statusBadgeClass"
                    >
                        {{ kelulusan }}
                    </span>
                </div>

                <!-- Detail Data Diri Siswa -->
                <div class="px-8 py-6 border-b border-gray-200 bg-white">
                    <div
                        class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-4xl mx-auto text-center"
                    >
                        <div>
                            <p class="text-gray-400 font-medium text-sm mb-1.5">
                                Nama Siswa
                            </p>
                            <p class="text-black font-bold text-base">
                                {{ studentInfo.nama }}
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-400 font-medium text-sm mb-1.5">
                                NIS / Kelas
                            </p>
                            <p class="text-black font-bold text-base">
                                {{ studentInfo.nis }} • {{ studentInfo.kelas }}
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-400 font-medium text-sm mb-1.5">
                                Program Keahlian
                            </p>
                            <p class="text-black font-bold text-base">
                                {{ studentInfo.jurusan }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Area Tabel Nilai -->
                <div class="p-4 sm:p-8">
                    <h3 class="font-bold text-black mb-6 text-base">
                        Daftar Nilai Akhir PKL
                    </h3>

                    <div class="overflow-x-auto custom-scrollbar">
                        <div
                            class="rounded-xl overflow-hidden border border-gray-300"
                        >
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr class="bg-[#025E88] text-white">
                                        <th
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold w-16 text-center align-middle"
                                        >
                                            No
                                        </th>
                                        <th
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold text-center align-middle"
                                        >
                                            CAPAIAN KOMPETENSI
                                        </th>
                                        <th
                                            class="border-r border-[#044a6b] p-4 text-xs font-bold w-44 text-center align-middle"
                                        >
                                            Bobot Nilai
                                        </th>
                                        <th
                                            class="p-4 text-xs font-bold w-44 text-center align-middle"
                                        >
                                            Nilai
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="item in gradeItems"
                                        :key="item.no"
                                        class="border-b border-gray-300 hover:bg-gray-50/40 transition-colors"
                                    >
                                        <td
                                            class="border-r border-gray-300 p-4 text-center font-bold text-gray-800"
                                        >
                                            {{ item.no }}
                                        </td>
                                        <td
                                            class="border-r border-gray-300 p-4 text-sm font-bold text-gray-700"
                                        >
                                            {{ item.kompetensi }}
                                        </td>
                                        <td
                                            class="border-r border-gray-300 p-4 text-center font-bold text-gray-800"
                                        >
                                            {{ item.bobot }}
                                        </td>
                                        <td
                                            class="p-4 text-center font-bold text-gray-800"
                                        >
                                            {{
                                                item.nilai !== null &&
                                                item.nilai !== undefined
                                                    ? item.nilai
                                                    : "—"
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-[#f8fafc]/50">
                                    <tr class="font-bold">
                                        <td
                                            colspan="2"
                                            class="border-r border-gray-300 p-4 text-center text-sm font-bold text-gray-900"
                                        >
                                            Nilai Akhir
                                        </td>
                                        <td
                                            class="border-r border-gray-300 p-4 text-center text-sm text-[#6366f1] font-bold"
                                        >
                                            100%
                                        </td>
                                        <td
                                            class="p-4 text-center font-bold text-gray-900 text-lg"
                                        >
                                            {{
                                                totalNilai !== null &&
                                                totalNilai !== undefined
                                                    ? totalNilai
                                                    : "—"
                                            }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div
                        v-if="statusPengesahan || catatan"
                        class="mt-6 rounded-xl border border-gray-200 bg-[#f8fafc] p-4 text-xs text-gray-700 space-y-1"
                    >
                        <p>
                            <strong>Status Evaluasi:</strong>
                            {{ statusPengesahan }}
                        </p>
                        <p v-if="catatan">
                            <strong>Catatan Rapat:</strong> {{ catatan }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Area Tanda Tangan / Pengesahan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12 pb-10">
                <div
                    class="bg-white border border-gray-300 rounded-[25px] p-12 flex flex-col items-center justify-between min-h-[260px] shadow-sm"
                >
                    <p
                        class="text-gray-300 font-bold italic tracking-[0.2em] text-sm uppercase"
                    >
                        Pembimbing Industri (DUDI)
                    </p>
                    <div
                        class="w-full border-t border-gray-100 pt-8 text-center max-w-[350px]"
                    >
                        <p class="text-black font-black text-xl tracking-tight">
                            {{ signatures.dudi?.nama || "Pembimbing Industri" }}
                        </p>
                        <p
                            class="text-gray-400 text-sm font-bold mt-1 uppercase tracking-widest"
                        >
                            {{
                                signatures.dudi?.jabatan ||
                                "Pembimbing Perusahaan"
                            }}
                        </p>
                    </div>
                </div>

                <div
                    class="bg-white border border-gray-300 rounded-[25px] p-12 flex flex-col items-center justify-between min-h-[260px] shadow-sm"
                >
                    <p
                        class="font-bold italic tracking-[0.2em] text-sm uppercase"
                        :class="
                            signatures.sekolah?.isApproved
                                ? 'text-emerald-600'
                                : 'text-gray-300'
                        "
                    >
                        {{
                            signatures.sekolah?.isApproved
                                ? "Disahkan Secara Sistem"
                                : "Menunggu Pengesahan"
                        }}
                    </p>
                    <div
                        class="w-full border-t border-gray-100 pt-8 text-center max-w-[350px]"
                    >
                        <p class="text-black font-black text-xl tracking-tight">
                            {{
                                signatures.sekolah?.nama ||
                                "Kepala Program Studi"
                            }}
                        </p>
                        <p
                            class="text-gray-400 text-sm font-bold mt-1 uppercase tracking-widest"
                        >
                            {{
                                signatures.sekolah?.jabatan ||
                                "Kepala Program Studi"
                            }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
</style>
