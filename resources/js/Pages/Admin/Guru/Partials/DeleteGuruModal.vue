<script setup>
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    guru: { type: Object, default: null },
    processing: { type: Boolean, default: false },
    errorMessage: { type: String, default: "" },
});

const emit = defineEmits(["close", "confirm"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Hapus data guru?"
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="guru" class="flex flex-col gap-4">
            <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5">
                <p class="text-[13px] font-semibold text-[#263238]">{{ guru.nama_guru }}</p>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    NIP {{ guru.nip }} • Tidak Aktif • {{ guru.siswa_count }} siswa bimbingan
                </p>
            </div>

            <div class="rounded-[10px] bg-[#FDEEEE] border border-[#F5C6C6] p-3.5 text-[#B71C1C]">
                <p class="text-[12px] font-semibold">Tindakan ini tidak dapat dibatalkan.</p>
                <p class="text-[11px] mt-1 leading-relaxed">
                    Penghapusan hanya dapat dilakukan jika tidak ada siswa aktif atau data terkait. Pemeriksaan akhir dilakukan sebelum data dihapus.
                </p>
            </div>

            <p v-if="errorMessage" class="text-[11px] text-[#D32F2F] font-medium">
                {{ errorMessage }}
            </p>

            <p class="text-[12px] text-[#263238]">
                Yakin ingin menghapus data guru ini secara permanen?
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
                @click="emit('confirm')"
                class="px-4 py-2 rounded-[8px] bg-[#C62828] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50 transition"
            >
                {{ processing ? "Memproses..." : "Ya, Hapus Data" }}
            </button>
        </template>
    </GuruModal>
</template>
