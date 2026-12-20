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
    cpCatatan: {
        type: String,
        default: null,
    },
});

const kkm = computed(() => props.kkm ?? 75);
const printPage = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <Head title="Penilaian Keterampilan Baru" />

    <div class="min-h-screen bg-[#f4f7f9] sm:p-2 md:p-4 font-sans">
        <div class="max-w-7xl mx-auto">
            <!-- Header & Tombol Aksi -->
            <div
                class="flex flex-col md:flex-row justify-between items-start md:items-end mb-6 gap-4"
            >
                <div>
                    <h1
                        class="text-[32px] font-bold text-gray-900 tracking-tight"
                    >
                        Penilaian Keterampilan Baru/Belum Tuntas
                    </h1>
                    <p class="text-xl font-medium text-gray-400 mt-1">
                        Rekap evaluasi keterampilan tambahan atau kompetensi
                        baru PKL
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- DUDI/GURU ONLY: tombol Edit & Simpan Penilaian disembunyikan untuk Siswa (UC-NIL-03 bersifat Read-Only) -->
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

            <hr class="border-gray-300 mb-8" />

            <!-- Card Tabel Keterampilan -->
            <div
                class="bg-white rounded-xl shadow-sm border border-gray-300 overflow-hidden mb-8"
            >
                <div class="bg-[#f8fafc] px-8 py-6 border-b border-gray-300">
                    <h2 class="font-bold text-lg text-black">
                        Daftar Nilai Keterampilan Baru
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
                            :showAverage="true"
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
                            Belum ada indikator penilaian keterampilan baru yang
                            tersedia.
                        </div>
                    </div>

                    <div
                        v-if="cpCatatan"
                        class="mt-6 rounded-xl border border-blue-100 bg-blue-50/50 p-4"
                    >
                        <p
                            class="text-xs font-bold uppercase tracking-wider text-blue-800 mb-1"
                        >
                            Referensi Sinkronisasi CP (Kompetensi Teknis Baru):
                        </p>
                        <p class="text-sm text-gray-700 leading-relaxed">
                            {{ cpCatatan }}
                        </p>
                    </div>

                    <div
                        class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mt-8"
                    >
                        <div class="text-xs text-gray-500">
                            <p
                                class="font-bold mb-1 uppercase tracking-wider text-black"
                            >
                                Catatan :
                            </p>
                            <ul class="list-disc pl-4 space-y-1 font-medium">
                                <li>
                                    Nilai KKM (Kriteria Ketuntasan Minimal)
                                    adalah {{ kkm }}
                                </li>
                                <li>
                                    Halaman bersifat Read-Only dan nilai diinput
                                    oleh pembimbing terkait
                                </li>
                            </ul>
                        </div>

                        <p class="text-[11px] text-gray-400 font-medium">
                            Terakhir diupdate :
                            {{ props.lastUpdated || "Belum ada penilaian" }}
                        </p>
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
