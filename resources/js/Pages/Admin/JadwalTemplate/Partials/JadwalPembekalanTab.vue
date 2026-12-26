<script setup>
import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    pembekalan: { type: Object, required: true },
    activeTahunAjaran: { type: String, default: "2026/2027" },
});

const tahunAjaran = ref(props.pembekalan?.tahun_ajaran || props.activeTahunAjaran);
const items = ref(
    (props.pembekalan?.items || []).map((row) => ({
        hari_tanggal: row.hari_tanggal || "",
        materi: row.materi || "",
        pemateri: row.pemateri || "",
        keterangan: row.keterangan || "",
    })),
);
const saving = ref(false);
const errorMsg = ref("");

watch(
    () => props.pembekalan,
    (val) => {
        if (!val) return;
        tahunAjaran.value = val.tahun_ajaran || props.activeTahunAjaran;
        items.value = (val.items || []).map((row) => ({
            hari_tanggal: row.hari_tanggal || "",
            materi: row.materi || "",
            pemateri: row.pemateri || "",
            keterangan: row.keterangan || "",
        }));
    },
);

const addRow = () => {
    items.value.push({ hari_tanggal: "", materi: "", pemateri: "", keterangan: "-" });
};

const removeRow = (idx) => {
    if (items.value.length <= 1) return;
    items.value.splice(idx, 1);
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
                    Isi tanggal, materi, dan pemateri pembekalan sebelum siswa berangkat ke perusahaan.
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
                        <th class="px-3 py-3 w-48">Hari / Tanggal</th>
                        <th class="px-3 py-3">Materi Pembekalan</th>
                        <th class="px-3 py-3 w-48">Pemateri</th>
                        <th class="px-3 py-3 w-44">Keterangan</th>
                        <th class="px-3 py-3 w-20 text-center">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-for="(row, idx) in items" :key="idx" class="hover:bg-[#FAFCFE]">
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.hari_tanggal"
                                type="text"
                                placeholder="Senin, 1 Jul 2026"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.materi"
                                type="text"
                                placeholder="Etika Kerja & K3"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.pemateri"
                                type="text"
                                placeholder="Wakasek Humas"
                                class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] text-[13px]"
                            />
                        </td>
                        <td class="px-3 py-2.5">
                            <input
                                v-model="row.keterangan"
                                type="text"
                                placeholder="Wajib hadir"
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
