<script setup>
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    student: { type: Object, default: null },
    newGuru: { type: Object, default: null },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "confirm"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Konfirmasi pengalihan?"
        subtitle="Pastikan guru pengganti sudah sesuai sebelum melanjutkan."
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="student && newGuru" class="flex flex-col gap-4">
            <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5">
                <p class="text-[10px] text-[#607D8B] uppercase tracking-wider">Siswa</p>
                <p class="text-[13px] font-semibold text-[#263238] mt-0.5">
                    {{ student.nama_siswa }} • NIS {{ student.nis }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[12px]">
                <div class="rounded-[10px] border border-[#E0E7ED] p-3">
                    <p class="text-[10px] text-[#607D8B]">Dari pembimbing lama</p>
                    <p class="font-semibold text-[#263238] mt-1">{{ student.pembimbing_lama }}</p>
                    <p class="text-[11px] mt-0.5" :class="student.pembimbing_lama_status === 'Aktif' ? 'text-[#2E7D32]' : 'text-[#C62828]'">
                        {{ student.pembimbing_lama_status }}{{ student.alasan_nonaktif ? ` • ${student.alasan_nonaktif}` : "" }}
                    </p>
                </div>
                <div class="rounded-[10px] border border-[#E0E7ED] p-3">
                    <p class="text-[10px] text-[#607D8B]">Ke pembimbing baru</p>
                    <p class="font-semibold text-[#263238] mt-1">{{ newGuru.nama_guru }}</p>
                    <p class="text-[11px] text-[#0277BD] mt-0.5">
                        {{ newGuru.siswa_count }} siswa › {{ newGuru.siswa_count + 1 }} siswa bimbingan
                    </p>
                </div>
            </div>

            <div class="rounded-[10px] bg-[#E1F5FE] p-3.5 text-[#0277BD] text-[11px]">
                <p class="font-semibold">Penugasan siswa akan diperbarui.</p>
                <p class="mt-0.5">Guru lama tidak lagi menjadi pembimbing siswa ini.</p>
            </div>

            <p class="text-[11px] text-[#607D8B]">
                Riwayat pengalihan akan tercatat otomatis atas nama Administrator.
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
                class="px-4 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-50 transition"
            >
                {{ processing ? "Memproses..." : "Ya, Simpan Pengalihan" }}
            </button>
        </template>
    </GuruModal>
</template>
