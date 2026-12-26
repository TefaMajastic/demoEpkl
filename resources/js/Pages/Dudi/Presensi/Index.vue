<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

const props = defineProps({
    rows: { type: Array, default: () => [] },
    studentOptions: { type: Array, default: () => [] },
});

const studentFilter = ref("");
const anomalyTarget = ref(null);
const anomalyNote = ref("");
const markAsAlpa = ref(false);
const saving = ref(false);

const filteredRows = computed(() =>
    props.rows.filter((r) => !studentFilter.value || r.nama_siswa === studentFilter.value),
);

const openAnomaly = (row) => {
    anomalyTarget.value = row;
    anomalyNote.value = "";
    markAsAlpa.value = false;
};

const submitAnomaly = () => {
    if (!anomalyTarget.value || !anomalyNote.value.trim()) return;
    router.post(
        `/dudi/presensi/${anomalyTarget.value.id_absensi}/anomali`,
        { catatan: anomalyNote.value.trim(), mark_as_alpa: markAsAlpa.value },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onSuccess: () => { anomalyTarget.value = null; },
        },
    );
};
</script>

<template>
    <DudiLayout
        title="Pantau Presensi Siswa"
        description="Presensi GPS + foto diterima otomatis oleh sistem. Laporkan atau koreksi bila ditemukan kejanggalan."
        breadcrumb="Presensi"
        active-nav="presensi"
    >
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <select v-model="studentFilter" class="h-10 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px] font-medium text-[#0277BD] pl-3 pr-8">
                    <option value="">Semua Siswa</option>
                    <option v-for="s in studentOptions" :key="s" :value="s">{{ s }}</option>
                </select>
                <span class="text-[12px] text-[#607D8B]">{{ filteredRows.length }} catatan kehadiran</span>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse text-[13px]">
                    <thead class="bg-[#005272] text-white text-[12px]">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-3 whitespace-nowrap">Datang / Pulang</th>
                            <th class="px-4 py-3">Status &amp; Keterangan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5]">
                        <tr v-if="filteredRows.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-[#607D8B]">Belum ada data presensi siswa.</td>
                        </tr>
                        <tr v-for="r in filteredRows" :key="r.id_absensi" class="hover:bg-[#F8FAFC] align-top">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-[#263238]">{{ r.nama_siswa }}</p>
                                <p class="text-[11px] text-[#607D8B]">{{ r.kelas }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ r.tanggal_label }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[12px]">
                                {{ r.jam_datang }} – {{ r.jam_pulang }}
                            </td>
                            <td class="px-4 py-3">
                                <GuruBadge :status="r.status" />
                                <p v-if="r.keterangan" class="text-[11px] text-[#607D8B] mt-1 max-w-xs">{{ r.keterangan }}</p>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a v-if="r.foto_url" :href="r.foto_url" target="_blank" rel="noopener noreferrer" class="text-[12px] font-semibold text-[#0277BD] hover:underline">
                                        Foto
                                    </a>
                                    <button type="button" @click="openAnomaly(r)" class="px-2.5 py-1 rounded-[6px] border border-[#FECACA] text-[#C62828] hover:bg-[#FEF2F2] text-[11px] font-semibold">
                                        Anomali
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <GuruModal
            :show="Boolean(anomalyTarget)"
            title="Catat Anomali Kehadiran"
            :subtitle="anomalyTarget ? `${anomalyTarget.nama_siswa} • ${anomalyTarget.tanggal_label}` : ''"
            max-width-class="max-w-md"
            @close="anomalyTarget = null"
        >
            <div class="flex flex-col gap-3 text-[13px]">
                <div>
                    <label class="block font-semibold text-[#263238] mb-1">Keterangan Anomali *</label>
                    <textarea
                        v-model="anomalyNote"
                        rows="3"
                        placeholder="Contoh: Siswa tidak terlihat hadir di ruangan meski sudah check-in."
                        class="w-full rounded-[8px] border border-[#CFD8DC] px-3 py-2"
                    />
                </div>
                <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#C62828]">
                    <input v-model="markAsAlpa" type="checkbox" class="rounded border-[#CFD8DC] text-[#C62828]" />
                    <span>Sekaligus ubah status kehadiran hari ini menjadi <strong>Alpa</strong></span>
                </label>
            </div>
            <template #footer>
                <button type="button" @click="anomalyTarget = null" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold">Batal</button>
                <button type="button" :disabled="saving || !anomalyNote.trim()" @click="submitAnomaly" class="px-4 py-2 rounded-[8px] bg-[#C62828] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Menyimpan..." : "Simpan Catatan Anomali" }}
                </button>
            </template>
        </GuruModal>
    </DudiLayout>
</template>
