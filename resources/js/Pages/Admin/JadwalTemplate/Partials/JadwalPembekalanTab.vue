<script setup>
import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    pembekalan: { type: Object, required: true },
    activeTahunAjaran: { type: String, default: "2026/2027" },
});

const mapRow = (row, idx) => ({
    no: String(row.no || String(idx + 1).padStart(2, "0")),
    kegiatan: row.kegiatan || row.materi || "",
    pemateri: row.pemateri || "",
    waktu: row.waktu || row.hari_tanggal || "",
    tempat: row.tempat || row.keterangan || "",
});

const tahunAjaran = ref(props.pembekalan?.tahun_ajaran || props.activeTahunAjaran);
const items = ref((props.pembekalan?.items || []).map(mapRow));
const saving = ref(false);
const errorMsg = ref("");

watch(
    () => props.pembekalan,
    (val) => {
        if (!val) return;
        tahunAjaran.value = val.tahun_ajaran || props.activeTahunAjaran;
        items.value = (val.items || []).map(mapRow);
    },
);

const addRow = () => {
    const nextNo = String(items.value.length + 1).padStart(2, "0");
    items.value.push({ no: nextNo, kegiatan: "", pemateri: "", waktu: "", tempat: "Aula" });
};

const removeRow = (idx) => {
    if (items.value.length <= 1) return;
    items.value.splice(idx, 1);
    items.value.forEach((row, i) => {
        row.no = String(i + 1).padStart(2, "0");
    });
};

const save = () => {
    errorMsg.value = "";
    router.put(
        "/admin/jadwal-template/pembekalan",
        {
            tahun_ajaran: tahunAjaran.value.trim(),
            items: items.value,
        },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan jadwal pembekalan.";
            },
        },
    );
};
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Jadwal Pembekalan PKL</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Format 5 kolom baku (No, Kegiatan, Pemateri, Waktu, Tempat) yang langsung sinkron ke halaman cetak Portal Siswa.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-[12px] font-medium text-[#455A64]">Tahun Ajaran:</label>
                <input
                    v-model="tahunAjaran"
                    type="text"
                    placeholder="2026/2027"
                    class="w-32 h-9 px-3 rounded-[8px] border border-[#CFD8DC] text-[13px] font-semibold text-[#263238]"
                />
            </div>
        </div>

        <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-2.5 text-[12px] text-[#B91C1C]">
            {{ errorMsg }}
        </div>

        <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
            <table class="min-w-full text-left border-collapse">
                <thead class="bg-[#005272] text-white text-[12px] font-medium">
                    <tr>
                        <th class="px-3 py-3 w-16 text-center">No</th>
                        <th class="px-3 py-3">Kegiatan</th>
                        <th class="px-3 py-3 w-56">Pemateri</th>
                        <th class="px-3 py-3 w-44">Waktu Pelaksanaan</th>
                        <th class="px-3 py-3 w-40">Tempat</th>
                        <th class="px-3 py-3 w-20 text-center">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-for="(row, idx) in items" :key="idx" class="hover:bg-[#FAFCFE]">
                        <td class="px-3 py-2.5 text-center align-top">
                            <input
                                v-model="row.no"
                                type="text"
                                class="w-12 h-9 px-2 text-center rounded-[7px] border border-[#CFD8DC] text-[12px]"
                            />
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <input
                                v-model="row.kegiatan"
                                type="text"
                                placeholder="Etos Kerja di DU/DI"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <textarea
                                v-model="row.pemateri"
                                rows="2"
                                placeholder="Nama pemateri (bisa multi-baris)"
                                class="w-full px-3 py-1.5 rounded-[7px] border border-[#CFD8DC] text-[13px] resize-y"
                            ></textarea>
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <input
                                v-model="row.waktu"
                                type="text"
                                placeholder="08.00 - 08.30"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <input
                                v-model="row.tempat"
                                type="text"
                                placeholder="Aula / Bengkel"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5 text-center align-top">
                            <button
                                type="button"
                                :disabled="items.length <= 1"
                                @click="removeRow(idx)"
                                class="p-2 rounded-[7px] text-[#C62828] hover:bg-[#FEF2F2] disabled:opacity-30"
                                title="Hapus baris"
                            >
                                <GuruIcon name="x" :size="16" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#EEF2F5]">
            <button
                type="button"
                @click="addRow"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] border border-[#0277BD] text-[#0277BD] bg-white hover:bg-[#E1F5FE] text-[13px] font-semibold transition"
            >
                <GuruIcon name="plus" :size="16" />
                <span>Tambah Sesi Pembekalan</span>
            </button>

            <button
                type="button"
                :disabled="saving"
                @click="save"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[8px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[13px] font-semibold transition disabled:opacity-50"
            >
                <GuruIcon name="check-circle" :size="16" />
                <span>{{ saving ? "Menyimpan..." : "Simpan Jadwal Pembekalan" }}</span>
            </button>
        </div>
    </section>
</template>
