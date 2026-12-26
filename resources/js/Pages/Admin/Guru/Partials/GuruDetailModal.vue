<script setup>
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    guru: { type: Object, default: null },
    activating: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "activate"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Detail Guru Pembimbing"
        :subtitle="guru ? guru.nama_guru : ''"
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="guru" class="flex flex-col gap-4 text-[12px]">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-4">
                <div>
                    <dt class="text-[11px] text-[#607D8B]">NIP</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ guru.nip }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Username Akun</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ guru.username }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Status</dt>
                    <dd class="mt-1"><GuruBadge :status="guru.status_label" /></dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Siswa Bimbingan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ guru.siswa_count }} siswa aktif</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Bidang Keahlian / Jurusan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ guru.jurusan }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Nomor Telepon</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ guru.nomor_telepon }}</dd>
                </div>
                <div v-if="guru.alasan_nonaktif" class="sm:col-span-2">
                    <dt class="text-[11px] text-[#607D8B]">Alasan Penonaktifan</dt>
                    <dd class="font-medium text-[#D32F2F] mt-0.5">{{ guru.alasan_nonaktif }}</dd>
                </div>
            </dl>

            <p class="text-[11px] text-[#607D8B]">
                Data guru dan penugasan bimbingan ditampilkan sebagai informasi administrasi.
            </p>
        </div>

        <template #footer>
            <button
                v-if="guru && !guru.is_active"
                type="button"
                :disabled="activating"
                @click="emit('activate', guru)"
                class="px-4 py-2 rounded-[8px] border border-[#2E7D32]/30 bg-[#EDF7EE] text-[12px] font-medium text-[#2E7D32] hover:bg-[#DCF0DD] disabled:opacity-50 transition"
            >
                {{ activating ? "Memproses..." : "Aktifkan Kembali" }}
            </button>
            <button
                type="button"
                @click="emit('close')"
                class="px-4 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
            >
                Tutup
            </button>
        </template>
    </GuruModal>
</template>
