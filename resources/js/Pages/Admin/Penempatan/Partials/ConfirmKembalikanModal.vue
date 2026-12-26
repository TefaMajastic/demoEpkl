<script setup>
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "confirm"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Kembalikan ke pemilihan?"
        subtitle="Siswa akan dapat memilih perusahaan PKL kembali."
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="item" class="flex flex-col gap-4">
            <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5 text-[12px]">
                <p class="font-semibold text-[#263238]">{{ item.nama_siswa }} • NIS {{ item.nis }}</p>
                <p class="text-[11px] text-[#607D8B] mt-1">
                    Perusahaan sebelumnya: {{ item.perusahaan_sebelumnya }}
                </p>
                <p class="text-[11px] text-[#607D8B]">
                    Pembatalan: {{ item.tanggal_pembatalan_panjang }}
                </p>
            </div>

            <div>
                <p class="text-[11px] font-medium text-[#607D8B] mb-2">Perubahan status penempatan</p>
                <div class="flex flex-wrap items-center gap-2">
                    <GuruBadge status="Perlu Penempatan Ulang" />
                    <span class="text-[#607D8B] text-[12px]">→</span>
                    <GuruBadge status="Menunggu Pemilihan Perusahaan" />
                </div>
            </div>

            <div class="rounded-[10px] bg-[#E1F5FE] p-3.5 text-[#0277BD] text-[11px]">
                <p class="font-semibold">Penempatan sebelumnya tidak berlaku lagi.</p>
                <p class="mt-0.5">Riwayat pembatalan tetap tersimpan dalam sistem.</p>
            </div>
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
                {{ processing ? "Memproses..." : "Ya, Kembalikan Siswa" }}
            </button>
        </template>
    </GuruModal>
</template>
