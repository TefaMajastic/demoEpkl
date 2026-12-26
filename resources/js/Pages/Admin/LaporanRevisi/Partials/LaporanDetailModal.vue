<script setup>
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
});

const emit = defineEmits(["close"]);
</script>

<template>
    <GuruModal
        :show="show"
        title="Detail Laporan PKL"
        :subtitle="item ? (item.file_name || 'Belum ada berkas PDF diunggah') : ''"
        max-width-class="max-w-lg"
        @close="emit('close')"
    >
        <div v-if="item" class="flex flex-col gap-4 text-[12px]">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-4">
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Siswa</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.nama_siswa }} ({{ item.nis }})</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Perusahaan</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.perusahaan }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Guru Pembimbing</dt>
                    <dd class="font-medium text-[#263238] mt-0.5">{{ item.guru_pembimbing }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-[#607D8B]">Status Kelulusan</dt>
                    <dd class="mt-1"><GuruBadge :status="item.status_kelulusan" /></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-[11px] text-[#607D8B]">Berkas PDF Aktif</dt>
                    <dd class="font-medium text-[#263238] mt-0.5 break-all">
                        {{ item.file_name || "Belum diunggah" }}
                    </dd>
                    <p v-if="item.uploaded_at" class="text-[10px] text-[#607D8B] mt-0.5">
                        Diunggah: {{ item.uploaded_at }}
                    </p>
                </div>
            </dl>

            <div v-if="item.has_pdf" class="flex flex-wrap gap-2">
                <a
                    :href="`/admin/catatan-revisi/${item.id_pkl}/preview`"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[7px] border border-[#E0E7ED] bg-white text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                >
                    <GuruIcon name="eye" :size="14" />
                    <span>Pratinjau PDF</span>
                </a>
                <a
                    :href="`/admin/catatan-revisi/${item.id_pkl}/download`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[7px] border border-[#E0E7ED] bg-white text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                >
                    <GuruIcon name="download" :size="14" />
                    <span>Unduh PDF</span>
                </a>
            </div>

            <p class="text-[11px] text-[#607D8B]">
                Arahan revisi laporan dilakukan langsung antara Guru Pembimbing dan Siswa melalui WhatsApp. Halaman ini bersifat baca-saja (read-only).
            </p>
        </div>

        <template #footer>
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
