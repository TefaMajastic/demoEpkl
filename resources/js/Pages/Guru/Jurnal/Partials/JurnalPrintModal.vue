<script setup>
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: Boolean,
    printSubtitle: {
        type: String,
        default: "",
    },
    studentSchedules: {
        type: Array,
        default: () => [],
    },
    selectedPrintStudent: {
        type: Object,
        default: null,
    },
    printStudentId: {
        type: [Number, String],
        default: null,
    },
    printWeekKey: {
        type: String,
        default: "",
    },
    printWeekChoices: {
        type: Array,
        default: () => [],
    },
    printRowsWithEmptyDates: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits([
    "update:show",
    "update:printStudentId",
    "update:printWeekKey",
]);

const triggerBrowserPrint = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <GuruModal
        :show="show"
        title="Pratinjau Cetak Rekap Jurnal"
        :subtitle="printSubtitle"
        max-width-class="max-w-3xl"
        hide-on-print
        @close="emit('update:show', false)"
    >
        <div class="space-y-4 text-[12px] text-[#263238]">
            <div v-if="studentSchedules?.length" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-[11px] font-medium text-[#607D8B]">Pilih Siswa Bimbingan</label>
                    <select
                        :value="printStudentId"
                        @change="emit('update:printStudentId', Number($event.target.value))"
                        class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] px-3 py-2"
                    >
                        <option v-for="st in studentSchedules" :key="st.id_pkl" :value="st.id_pkl">
                            {{ st.nama }} — {{ st.perusahaan }}
                        </option>
                    </select>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-[11px] font-medium text-[#607D8B]">Pilih Minggu Kegiatan</label>
                    <select
                        :value="printWeekKey"
                        @change="emit('update:printWeekKey', $event.target.value)"
                        class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] px-3 py-2"
                    >
                        <option v-for="wk in printWeekChoices" :key="wk.key" :value="wk.key">
                            {{ wk.label }}
                        </option>
                    </select>
                </div>
            </div>

            <p class="text-[11px] text-[#607D8B] leading-relaxed">
                Sesuai aturan disiplin logbook, hari kerja siswa
                <strong>{{ selectedPrintStudent?.workDaysLabel || "Senin–Jumat" }}</strong>
                yang tidak diisi tampil sebagai
                <strong>baris kosong</strong> pada dokumen cetak resmi.
            </p>

            <div class="overflow-x-auto rounded-[8px] border border-[#E0E7ED]">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2 px-3 w-[135px]">Tanggal</th>
                            <th class="py-2 px-3">Uraian Kegiatan</th>
                            <th class="py-2 px-3 w-[125px]">Paraf DUDI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[11px]">
                        <tr
                            v-for="row in printRowsWithEmptyDates"
                            :key="row.id"
                            :class="row.isEmptySlot ? 'bg-[#FFFDF5]' : 'bg-white'"
                        >
                            <td class="py-2.5 px-3 font-medium whitespace-nowrap">{{ row.tanggal }}</td>
                            <td class="py-2.5 px-3">
                                <span v-if="row.isEmptySlot" class="italic text-[#607D8B]">
                                    (Tidak ada catatan — baris kosong)
                                </span>
                                <span v-else>{{ row.uraian }}</span>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                {{ row.isEmptySlot ? "—" : row.parafDudi }}
                            </td>
                        </tr>
                        <tr v-if="printRowsWithEmptyDates.length === 0">
                            <td colspan="3" class="py-6 text-center text-[#607D8B]">
                                Belum ada hari kerja berjalan pada minggu yang dipilih.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <template #footer>
            <button
                type="button"
                @click="emit('update:show', false)"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
            >
                Tutup
            </button>
            <button
                type="button"
                @click="triggerBrowserPrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
            >
                <GuruIcon name="printer" :size="14" />
                <span>Cetak / Print</span>
            </button>
        </template>
    </GuruModal>

    <Teleport to="body">
        <section v-if="show" class="hidden print:block p-8 bg-white text-black text-[12px]">
            <div class="border-b-2 border-black pb-3 mb-4">
                <h1 class="text-[16px] font-bold uppercase tracking-wide">
                    Rekapitulasi Jurnal Kegiatan Harian PKL — SMKN 1 Majalengka
                </h1>
                <p class="text-[11px] text-gray-700 mt-1">{{ printSubtitle }}</p>
            </div>

            <div v-if="selectedPrintStudent" class="grid grid-cols-2 gap-2 text-[11px] mb-4">
                <div>
                    <p><strong>Siswa:</strong> {{ selectedPrintStudent.nama }} (NIS {{ selectedPrintStudent.nis }})</p>
                    <p><strong>Kelas:</strong> {{ selectedPrintStudent.kelas }}</p>
                </div>
                <div>
                    <p><strong>Perusahaan:</strong> {{ selectedPrintStudent.perusahaan }}</p>
                    <p><strong>Pembimbing DUDI:</strong> {{ selectedPrintStudent.pembimbingDudi }}</p>
                </div>
            </div>

            <table class="w-full border-collapse border border-black text-[11px]">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-black py-2 px-2.5 w-[130px] text-left">Hari / Tanggal</th>
                        <th class="border border-black py-2 px-2.5 text-left">Uraian Pekerjaan &amp; Keterangan</th>
                        <th class="border border-black py-2 px-2.5 w-[120px] text-left">Status / Paraf DUDI</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in printRowsWithEmptyDates" :key="`p-${row.id}`">
                        <td class="border border-black py-2 px-2.5 align-top whitespace-nowrap">{{ row.tanggal }}</td>
                        <td class="border border-black py-2 px-2.5 align-top">
                            <span v-if="row.isEmptySlot" class="text-gray-400">&nbsp;</span>
                            <template v-else>
                                <p>{{ row.uraian }}</p>
                                <p v-if="row.keterangan && row.keterangan !== '-'" class="text-[10px] text-gray-600 mt-0.5">
                                    Ket: {{ row.keterangan }}
                                </p>
                            </template>
                        </td>
                        <td class="border border-black py-2 px-2.5 align-top whitespace-nowrap">
                            {{ row.isEmptySlot ? "" : row.parafDudi }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </Teleport>
</template>
