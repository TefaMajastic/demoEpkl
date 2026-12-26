<script setup>
import { ref, watch } from "vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

const props = defineProps({
    show: { type: Boolean, default: false },
    approvedPlacements: { type: Array, default: () => [] },
    processing: { type: Boolean, default: false },
    errorMessage: { type: String, default: "" },
});

const emit = defineEmits(["close", "confirm"]);
const selectedId = ref("");
const alasan = ref("");
const localError = ref("");

watch(
    () => props.show,
    (open) => {
        if (open) {
            selectedId.value = "";
            alasan.value = "";
            localError.value = "";
        }
    },
);

const submit = () => {
    if (!selectedId.value) {
        localError.value = "Pilih siswa yang penempatannya dibatalkan.";
        return;
    }
    if (alasan.value.trim().length < 3) {
        localError.value = "Alasan pembatalan wajib diisi (minimal 3 karakter).";
        return;
    }
    localError.value = "";
    emit("confirm", {
        id_pengajuan: Number(selectedId.value),
        alasan: alasan.value.trim(),
    });
};
</script>

<template>
    <GuruModal
        :show="show"
        title="Catat Pembatalan Perusahaan"
        subtitle="Gunakan jika mitra membatalkan penerimaan setelah pengajuan disetujui."
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div class="flex flex-col gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#263238] mb-1.5">
                    Siswa & Perusahaan <span class="text-[#D32F2F]">*</span>
                </label>
                <select
                    v-model="selectedId"
                    class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2.5 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="">Pilih penempatan aktif</option>
                    <option v-for="p in approvedPlacements" :key="p.id_pengajuan" :value="p.id_pengajuan">
                        {{ p.nama_siswa }} ({{ p.nis }}) — {{ p.perusahaan }}
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#263238] mb-1.5">
                    Alasan pembatalan <span class="text-[#D32F2F]">*</span>
                </label>
                <textarea
                    v-model="alasan"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: Penyesuaian kuota penerimaan PKL"
                    class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2.5 text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                />
            </div>

            <p v-if="localError || errorMessage" class="text-[11px] text-[#D32F2F]">
                {{ localError || errorMessage }}
            </p>

            <p class="text-[11px] text-[#607D8B]">
                Penempatan lama tetap tercatat sebagai riwayat pembatalan dan siswa masuk ke daftar tindak lanjut penempatan ulang.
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
                class="px-4 py-2 rounded-[8px] bg-[#C62828] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50 transition"
            >
                {{ processing ? "Memproses..." : "Catat Pembatalan" }}
            </button>
        </template>
    </GuruModal>
</template>
