<script setup>
import { computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import PenilaianTable from "@/Components/PenilaianTable.vue";

defineOptions({ layout: AppLayout });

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
});

const kkm = computed(() => props.kkm ?? 75);

const catatanEvaluasi = computed(() =>
    props.indikatorItems.filter(
        (item) => item.catatan && String(item.catatan).trim() !== "",
    ),
);
const printPage = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <Head title="Penilaian Soft Skill" />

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
                        Penilaian Soft Skill PKL
                    </h1>
                    <p class="text-xl font-medium text-gray-400 mt-1">
                        Daftar Nilai Sikap/Soft Skill Peserta PKL
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- DUDI ONLY: tombol Edit & Simpan Data disembunyikan untuk Siswa (UC-NIL-02 bersifat Read-Only; penilaian diinput Pembimbing DUDI) -->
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

            <!-- Tabel Penilaian -->
            <div
                class="bg-white rounded-xl shadow-sm border border-gray-300 overflow-hidden"
            >
                <PenilaianTable
                    v-if="indikatorItems.length > 0"
                    :items="indikatorItems"
                    :kkm="kkm"
                    :showAverage="true"
                    :readonly="true"
                />
                <div
                    v-else
                    class="p-10 text-center text-gray-500 font-medium"
                >
                    Belum ada indikator penilaian Soft Skill yang tersedia.
                </div>

                <div
                    v-if="catatanEvaluasi.length > 0"
                    class="px-8 py-5 border-t border-gray-200 bg-[#f8fafc]"
                >
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Catatan Evaluasi Pembimbing DUDI
                    </p>
                    <ul class="space-y-1 text-sm text-gray-600 list-disc pl-5">
                        <li v-for="item in catatanEvaluasi" :key="item.id">
                            <span class="font-semibold text-gray-800">{{ item.teks }}:</span>
                            {{ item.catatan }}
                        </li>
                    </ul>
                </div>

                <div class="px-8 py-4 border-t border-gray-200 bg-white">
                    <p class="text-[11px] text-gray-400 font-medium">
                        Terakhir diupdate :
                        {{ props.lastUpdated || "Belum ada penilaian" }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Additional styles if needed */
</style>
