<script setup>
import { ref, watch } from "vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

const props = defineProps({
    show: { type: Boolean, default: false },
    guru: { type: Object, default: null },
    processing: { type: Boolean, default: false },
    errorMessage: { type: String, default: "" },
});

const emit = defineEmits(["close", "confirm"]);
const alasan = ref("Resign");

watch(
    () => props.show,
    (open) => {
        if (open) alasan.value = "Resign";
    },
);
</script>

<template>
    <GuruModal
        :show="show"
        title="Nonaktifkan guru?"
        subtitle="Perubahan ini memengaruhi penugasan siswa bimbingan."
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="guru" class="flex flex-col gap-4">
            <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5">
                <p class="text-[13px] font-semibold text-[#263238]">{{ guru.nama_guru }}</p>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    NIP {{ guru.nip }} • {{ guru.siswa_count }} siswa bimbingan
                </p>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#263238] mb-1.5">
                    Alasan penonaktifan <span class="text-[#D32F2F]">*</span>
                </label>
                <input
                    v-model="alasan"
                    type="text"
                    maxlength="255"
                    placeholder="Contoh: Resign, Pindah tugas, Cuti panjang"
                    class="w-full rounded-[8px] border bg-white text-[12px] px-3 py-2.5 text-[#263238] focus:ring-0"
                    :class="errorMessage ? 'border-[#D32F2F]' : 'border-[#E0E7ED] focus:border-[#039BE5]'"
                />
                <p v-if="errorMessage" class="text-[11px] text-[#D32F2F] mt-1">
                    {{ errorMessage }}
                </p>
            </div>

            <div
                v-if="guru.siswa_count > 0"
                class="rounded-[10px] bg-[#FFF7E1] border border-[#F2DF9F] p-3.5 text-[#5D4600]"
            >
                <p class="text-[12px] font-semibold">{{ guru.siswa_count }} siswa bimbingan perlu dialihkan</p>
                <p class="text-[11px] mt-1 leading-relaxed">
                    Setelah guru dinonaktifkan, alihkan siswa kepada Guru Pembimbing baru agar pendampingan PKL tetap berjalan.
                </p>
            </div>

            <p class="text-[11px] text-[#607D8B]">
                Data guru dan riwayat bimbingan tetap tersimpan.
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
                @click="emit('confirm', alasan)"
                class="px-4 py-2 rounded-[8px] bg-[#C62828] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50 transition"
            >
                {{ processing ? "Memproses..." : "Ya, Nonaktifkan Guru" }}
            </button>
        </template>
    </GuruModal>
</template>
