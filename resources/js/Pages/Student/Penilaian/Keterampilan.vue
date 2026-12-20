<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import PenilaianTable from "@/Components/PenilaianTable.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    indikatorItems: {
        type: Array,
        default: () => [],
    },
    kkm: {
        type: Number,
        default: 75,
    },
    lastUpdated: {
        type: String,
        default: null,
    },
    pembimbing: {
        type: Object,
        default: null,
    },
    namaSiswa: {
        type: String,
        default: "Siswa",
    },
});

const kkm = computed(() => props.kkm ?? 75);

const pembimbingNama = computed(
    () => props.pembimbing?.nama || "Belum ditentukan",
);
const pembimbingJabatan = computed(
    () => props.pembimbing?.jabatan || "Pembimbing PKL",
);
const printPage = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
const pembimbingInisial = computed(() => {
    const nama = (props.pembimbing?.nama || "").trim();
    return nama ? nama.charAt(0).toUpperCase() : "-";
});
</script>

<template>
    <Head title="Daftar Nilai Keterampilan" />

    <div class="min-h-screen bg-[#f4f7f9] p-4 sm:p-8 font-sans">
        <div class="max-w-7xl mx-auto">
            <!-- Header & Tombol Aksi -->
            <div
                class="flex flex-col md:flex-row justify-between items-start md:items-end mb-6 gap-4"
            >
                <div>
                    <h1
                        class="text-[32px] font-bold text-gray-900 tracking-tight"
                    >
                        Daftar Nilai Keterampilan
                    </h1>
                    <p class="text-xl font-medium text-gray-400 mt-1">
                        Rekap nilai keterampilan PKL untuk siswa:
                        <span class="text-gray-600 font-bold">{{
                            namaSiswa
                        }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- DUDI/GURU ONLY: tombol Edit & Simpan Data disembunyikan untuk Siswa (UC-NIL-03 bersifat Read-Only) -->
                    <button
                        type="button"
                        @click="printPage"
                        class="flex items-center gap-2 px-6 sm:px-8 py-3 bg-white border border-gray-200 rounded-lg text-gray-800 font-bold hover:bg-gray-50 transition shadow-sm"
                    >
                        <Icon name="action/cetak" class="w-5 h-5" />
                        Cetak
                    </button>
                </div>
            </div>

            <!-- Card Tabel Keterampilan -->
            <div
                class="bg-white rounded-xl shadow-sm border border-gray-300 overflow-hidden mb-8"
            >
                <div class="bg-[#f8fafc] px-8 py-6 border-b border-gray-300">
                    <h2 class="font-bold text-lg text-black">
                        Daftar Nilai Keterampilan
                    </h2>
                </div>

                <div class="p-8">
                    <div
                        class="rounded-xl overflow-hidden border border-gray-300"
                    >
                        <PenilaianTable
                            v-if="indikatorItems.length > 0"
                            :items="indikatorItems"
                            :kkm="kkm"
                            :showAverage="false"
                            :readonly="true"
                            :statusLabels="{
                                competent: 'Kompeten',
                                notCompetent: 'Belum Kompeten',
                            }"
                        />
                        <div
                            v-else
                            class="p-10 text-center text-gray-500 font-medium"
                        >
                            Belum ada indikator penilaian keterampilan yang
                            tersedia.
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-400 font-medium mt-6">
                        Terakhir diupdate :
                        {{ props.lastUpdated || "Belum ada penilaian" }}
                    </p>
                </div>
            </div>

            <!-- Bagian Bawah (Panduan & Pembimbing) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-10">
                <!-- Card Panduan Penilaian -->
                <div
                    class="bg-white rounded-[16px] shadow-sm border border-gray-300 p-8"
                >
                    <!-- Judul & Ikon Sejajar -->
                    <div class="flex items-center gap-4 mb-6">
                        <svg
                            class="w-8 h-8 text-[#f59e0b]"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        <h3 class="font-bold text-black text-lg">
                            Panduan Penilaian
                        </h3>
                    </div>

                    <!-- Konten List di bawahnya -->
                    <ul
                        class="text-[14px] text-gray-500 space-y-2 list-disc pl-5 font-medium leading-relaxed"
                    >
                        <li>
                            Status
                            <span class="text-red-500 font-bold"
                                >Belum Kompeten</span
                            >
                            jika nilai kurang dari {{ kkm }}
                        </li>
                        <li>
                            Status
                            <span class="text-green-500 font-bold"
                                >Kompeten</span
                            >
                            jika nilai siswa antara {{ kkm }} hingga 100
                        </li>
                        <li>
                            Nilai diinput oleh Pembimbing DUDI / Guru Pembimbing
                            dan ditampilkan secara Read-Only untuk siswa
                        </li>
                    </ul>
                </div>

                <!-- Card Nama Pembimbing -->
                <div
                    class="bg-white rounded-[16px] shadow-sm border border-gray-300 p-8"
                >
                    <!-- Judul & Ikon Sejajar -->
                    <div class="flex items-center gap-4 mb-6">
                        <svg
                            class="w-8 h-8 text-[#3b82f6]"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                            />
                        </svg>
                        <h3 class="font-bold text-black text-lg">
                            Nama Pembimbing
                        </h3>
                    </div>

                    <!-- Konten Profil di bawahnya -->
                    <div class="flex items-center gap-5 mt-2">
                        <div
                            class="w-16 h-16 rounded-full bg-[#ffb3c1] flex items-center justify-center text-white font-bold text-3xl shadow-sm"
                        >
                            {{ pembimbingInisial }}
                        </div>
                        <div class="flex flex-col">
                            <p class="font-bold text-[16px] text-black">
                                {{ pembimbingNama }}
                            </p>
                            <p
                                class="text-[14px] text-gray-400 font-medium mt-1"
                            >
                                {{ pembimbingJabatan }}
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

/* Custom Scrollbar Majastic */
.custom-scrollbar::-webkit-scrollbar {
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
</style>
