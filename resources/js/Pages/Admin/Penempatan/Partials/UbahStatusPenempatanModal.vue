<script setup>
import { reactive, watch } from "vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

const props = defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
    companies: { type: Array, default: () => [] },
    activeGurus: { type: Array, default: () => [] },
    processing: { type: Boolean, default: false },
    errorMessage: { type: String, default: "" },
});

const emit = defineEmits(["close", "confirm"]);

const form = reactive({
    status: "menunggu_pemilihan",
    id_perusahaan_baru: "",
    id_guru_baru: "",
    catatan: "",
});

watch(
    () => props.item,
    (next) => {
        if (!next) return;
        form.status = next.status_code || "menunggu_pemilihan";
        form.id_perusahaan_baru = next.id_perusahaan_baru || "";
        form.id_guru_baru = "";
        form.catatan = "";
    },
    { immediate: true },
);

const statusOptions = [
    { value: "perlu_penempatan_ulang", label: "Perlu Penempatan Ulang" },
    { value: "menunggu_pemilihan", label: "Menunggu Pemilihan Perusahaan" },
    { value: "penempatan_diperbarui", label: "Penempatan Diperbarui" },
];

const submit = () => {
    emit("confirm", {
        status: form.status,
        id_perusahaan_baru: form.id_perusahaan_baru ? Number(form.id_perusahaan_baru) : null,
        id_guru_baru: form.id_guru_baru ? Number(form.id_guru_baru) : null,
        catatan: form.catatan.trim() || null,
    });
};
</script>

<template>
    <GuruModal
        :show="show"
        title="Ubah Status Penempatan"
        :subtitle="item ? `${item.nama_siswa} • NIS ${item.nis}` : ''"
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="item" class="flex flex-col gap-4">
            <div>
                <p class="text-[12px] font-medium text-[#263238] mb-2">
                    Status penempatan <span class="text-[#D32F2F]">*</span>
                </p>
                <div class="flex flex-col gap-1.5 rounded-[10px] border border-[#E0E7ED] p-2">
                    <button
                        v-for="opt in statusOptions"
                        :key="opt.value"
                        type="button"
                        @click="form.status = opt.value"
                        class="w-full text-left px-3 py-2 rounded-[7px] text-[12px] font-medium transition"
                        :class="
                            form.status === opt.value
                                ? 'bg-[#E1F5FE] text-[#0277BD]'
                                : 'text-[#263238] hover:bg-[#F5F8FA]'
                        "
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>

            <div v-if="form.status === 'penempatan_diperbarui'" class="flex flex-col gap-3 rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5">
                <div>
                    <label class="block text-[11px] font-medium text-[#263238] mb-1">
                        Perusahaan baru <span class="text-[#D32F2F]">*</span>
                    </label>
                    <select
                        v-model="form.id_perusahaan_baru"
                        class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                    >
                        <option value="">Pilih perusahaan tujuan</option>
                        <option v-for="c in companies" :key="c.id_perusahaan" :value="c.id_perusahaan">
                            {{ c.nama_perusahaan }}{{ c.kota ? ` — ${c.kota}` : "" }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-[#263238] mb-1">
                        Guru Pembimbing Sekolah <span class="text-[#D32F2F]">*</span>
                    </label>
                    <select
                        v-model="form.id_guru_baru"
                        class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                    >
                        <option value="">Pilih guru pembimbing aktif</option>
                        <option v-for="g in activeGurus" :key="g.id_guru" :value="g.id_guru">
                            {{ g.nama_guru }}
                        </option>
                    </select>
                </div>
            </div>

            <p v-if="errorMessage" class="text-[11px] text-[#D32F2F]">{{ errorMessage }}</p>

            <p class="text-[11px] text-[#607D8B]">
                Status "Diperbarui" memerlukan data perusahaan baru dan Guru Pembimbing Sekolah.
            </p>
        </div>

        <template #footer>
            <button
                type="button"
                @click="emit('close')"
                class="px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] hover:bg-[#F5F8FA] transition"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="processing"
                @click="submit"
                class="px-4 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-50 transition"
            >
                {{ processing ? "Memproses..." : "Simpan Perubahan" }}
            </button>
        </template>
    </GuruModal>
</template>
