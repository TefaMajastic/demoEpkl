<script setup>
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
});

const emit = defineEmits(["close", "openStatus"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Detail Siswa & Perusahaan Sebelumnya"
        :subtitle="item ? `${item.nama_siswa} • NIS ${item.nis}` : ''"
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="item" class="flex flex-col gap-4 text-[12px]">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-4">
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Kelas</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.kelas }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Perusahaan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.perusahaan_sebelumnya }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Kontak perusahaan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.kontak_perusahaan }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Tanggal pembatalan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.tanggal_pembatalan_panjang }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-[11px] text-[#607D8B]">Alasan pembatalan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.alasan_pembatalan }}</dd>
                </div>
            </dl>

            <p class="text-[12px] font-semibold" :class="item.status_code === 'penempatan_diperbarui' ? 'text-[#2E7D32]' : item.status_code === 'menunggu_pemilihan' ? 'text-[#0277BD]' : 'text-[#886400]'">
                Status: {{ item.status_label }}
            </p>
        </div>

        <template #footer>
            <button
                type="button"
                @click="emit('close')"
                class="px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] hover:bg-[#F5F8FA] transition"
            >
                Tutup
            </button>
            <button
                type="button"
                @click="emit('openStatus', item)"
                class="px-4 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
            >
                Ubah Status
            </button>
        </template>
    </GuruModal>
</template>
