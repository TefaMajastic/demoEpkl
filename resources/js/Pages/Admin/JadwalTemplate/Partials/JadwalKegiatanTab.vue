<script setup>
import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    kegiatan: { type: Object, required: true },
    activeTahunAjaran: { type: String, default: "2026/2027" },
});

const tahunAjaran = ref(props.kegiatan?.tahun_ajaran || props.activeTahunAjaran);
const items = ref(
    (props.kegiatan?.items || []).map((row, idx) => ({
        no: String(row.no || String(idx + 1).padStart(2, "0")),
        kegiatan: row.kegiatan || "",
        waktu: row.waktu || "",
        tempat: row.tempat || "",
    })),
);
const catatanText = ref((props.kegiatan?.catatan || []).join("\n"));
const saving = ref(false);
const errorMsg = ref("");

watch(
    () => props.kegiatan,
    (val) => {
        if (!val) return;
        tahunAjaran.value = val.tahun_ajaran || props.activeTahunAjaran;
        items.value = (val.items || []).map((row, idx) => ({
            no: String(row.no || String(idx + 1).padStart(2, "0")),
            kegiatan: row.kegiatan || "",
            waktu: row.waktu || "",
            tempat: row.tempat || "",
        }));
        catatanText.value = (val.catatan || []).join("\n");
    },
);

const addRow = () => {
    const nextNo = String(items.value.length + 1).padStart(2, "0");
    items.value.push({ no: nextNo, kegiatan: "", waktu: "", tempat: "Sekolah" });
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
    const catatanList = catatanText.value
        .split("\n")
        .map((line) => line.trim())
        .filter(Boolean);

    router.put(
        "/admin/jadwal-template/kegiatan",
        {
            tahun_ajaran: tahunAjaran.value.trim(),
            items: items.value,
            catatan: catatanList,
        },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan jadwal kegiatan.";
            },
        },
    );
};
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Jadwal Kegiatan PKL</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Ubah teks agenda langsung di tabel di bawah, lalu tekan tombol <strong>Simpan Jadwal Kegiatan</strong>.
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
                        <th class="px-3 py-3">Nama Kegiatan</th>
                        <th class="px-3 py-3 w-48">Waktu Pelaksanaan</th>
                        <th class="px-3 py-3 w-40">Tempat</th>
                        <th class="px-3 py-3 w-20 text-center">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-for="(row, idx) in items" :key="idx" class="hover:bg-[#FAFCFE]">
                        <td class="px-3 py-2.5 text-center">
                            <input
                                v-model="row.no"
                                type="text"
                                class="w-12 h-9 px-2 text-center rounded-[7px] border border-[#CFD8DC] text-[12px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.kegiatan"
                                type="text"
                                placeholder="Contoh: Sosialisasi PKL"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.waktu"
                                type="text"
                                placeholder="Contoh: Juli 2026"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.tempat"
                                type="text"
                                placeholder="Sekolah / DU/DI"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5 text-center">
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

        <div class="flex flex-col gap-1.5">
            <label class="text-[12px] font-semibold text-[#263238]">Catatan Tambahan (1 baris = 1 poin catatan)</label>
            <textarea
                v-model="catatanText"
                rows="3"
                placeholder="Contoh: Jadwal dapat berubah sewaktu-waktu sesuai kalender sekolah."
                class="w-full rounded-[8px] border border-[#CFD8DC] px-3.5 py-2.5 text-[13px] text-[#263238]"
            />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#EEF2F5]">
            <button
                type="button"
                @click="addRow"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] border border-[#0277BD] text-[#0277BD] bg-white hover:bg-[#E1F5FE] text-[13px] font-semibold transition"
            >
                <GuruIcon name="plus" :size="16" />
                <span>Tambah Baris Kegiatan</span>
            </button>

            <button
                type="button"
                :disabled="saving"
                @click="save"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[8px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[13px] font-semibold transition disabled:opacity-50"
            >
                <GuruIcon name="check-circle" :size="16" />
                <span>{{ saving ? "Menyimpan..." : "Simpan Jadwal Kegiatan" }}</span>
            </button>
        </div>
    </section>
</template>
