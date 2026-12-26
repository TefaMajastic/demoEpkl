<script setup>
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    previewLetterModal: Boolean,
    activeLetter: {
        type: Object,
        default: null,
    },
    confirmDecisionModal: Boolean,
    pendingDecision: {
        type: Object,
        required: true,
    },
    rejectReason: {
        type: String,
        default: "",
    },
    processingDecision: Boolean,
    decisionError: {
        type: String,
        default: "",
    },
    manualAlpaModal: Boolean,
    manualAlpaForm: {
        type: Object,
        required: true,
    },
    manualAlpaError: {
        type: String,
        default: "",
    },
    processingAlpa: Boolean,
    studentAssignments: {
        type: Array,
        default: () => [],
    },
    todayIso: {
        type: String,
        required: true,
    },
    cancelAlpaModal: Boolean,
    targetCancelAlpa: {
        type: Object,
        default: null,
    },
    processingCancelAlpa: Boolean,
});

const emit = defineEmits([
    "update:previewLetterModal",
    "update:confirmDecisionModal",
    "update:rejectReason",
    "update:manualAlpaModal",
    "update:cancelAlpaModal",
    "executeDecision",
    "submitManualAlpa",
    "executeCancelAlpa",
]);
</script>

<template>
    <!-- Modal Pratinjau Surat -->
    <GuruModal
        :show="previewLetterModal"
        :title="activeLetter?.suratLabel || 'Pratinjau Surat'"
        :subtitle="activeLetter ? `${activeLetter.nama} • ${activeLetter.jenis} (${activeLetter.rentang})` : ''"
        max-width-class="max-w-2xl"
        @close="emit('update:previewLetterModal', false)"
    >
        <div v-if="activeLetter" class="space-y-4">
            <template v-if="activeLetter.attachments?.length">
                <div
                    v-for="att in activeLetter.attachments"
                    :key="att.id_file"
                    class="rounded-[10px] bg-[#F5F8FA] p-4 border border-[#E0E7ED] space-y-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[12px] font-semibold text-[#263238] truncate">{{ att.ori_name }}</p>
                        <a
                            v-if="att.url"
                            :href="att.url"
                            target="_blank"
                            class="text-[11px] font-medium text-[#0277BD] underline shrink-0"
                        >
                            Buka di tab baru
                        </a>
                    </div>
                    <iframe
                        v-if="att.is_pdf && att.url"
                        :src="att.url"
                        class="w-full h-[380px] rounded-[6px] border border-[#E0E7ED] bg-white"
                    />
                    <img
                        v-else-if="att.url"
                        :src="att.url"
                        :alt="att.ori_name"
                        class="max-h-[420px] mx-auto rounded-[6px] border border-[#E0E7ED] bg-white object-contain"
                    />
                </div>
            </template>
            <div v-else-if="activeLetter.suratIsi" class="rounded-[10px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]">
                <div class="rounded-[8px] bg-white border border-[#E0E7ED] p-5 space-y-3">
                    <p class="text-[11px] font-semibold text-[#0277BD] uppercase tracking-wider">
                        {{ activeLetter.suratInstansi }}
                    </p>
                    <h4 class="text-[14px] font-semibold text-[#263238]">{{ activeLetter.suratJudul }}</h4>
                    <p class="text-[11px] text-[#607D8B]">{{ activeLetter.suratNomor }}</p>
                    <hr class="border-[#E0E7ED]" />
                    <p class="text-[12px] text-[#263238] leading-relaxed">{{ activeLetter.suratIsi }}</p>
                </div>
            </div>
            <p v-else class="text-[12px] text-[#607D8B]">
                Tidak ada file lampiran yang tercatat pada pengajuan ini.
            </p>
        </div>
        <template #footer>
            <button
                type="button"
                @click="emit('update:previewLetterModal', false)"
                class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
            >
                Tutup
            </button>
        </template>
    </GuruModal>

    <!-- Modal Konfirmasi Approve / Reject Izin -->
    <GuruModal
        :show="confirmDecisionModal"
        :title="pendingDecision.action === 'approve' ? 'Setujui Pengajuan Izin/Sakit?' : 'Tolak Pengajuan Izin/Sakit?'"
        :subtitle="pendingDecision.item?.nama"
        max-width-class="max-w-md"
        @close="emit('update:confirmDecisionModal', false)"
    >
        <div class="space-y-3 text-[12px] text-[#263238]">
            <div v-if="decisionError" class="rounded-[7px] bg-[#FDEEEE] text-[#D32F2F] px-3 py-2 text-[11px] font-medium">
                {{ decisionError }}
            </div>
            <p v-if="pendingDecision.action === 'approve'">
                Pengajuan <strong>{{ pendingDecision.item?.jenis }}</strong> ({{ pendingDecision.item?.rentang }}) akan
                disetujui dan dicatat resmi pada rekap presensi.
            </p>
            <template v-else>
                <p>
                    Jika pengajuan ditolak, status kehadiran siswa pada rentang tanggal tersebut tercatat sebagai
                    <strong class="text-[#D32F2F]">Alpa</strong> (siswa dapat mengajukan ulang dengan bukti baru).
                </p>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#607D8B]">
                        Catatan penolakan (opsional — ditambahkan ke keterangan absensi)
                    </label>
                    <textarea
                        :value="rejectReason"
                        @input="emit('update:rejectReason', $event.target.value)"
                        rows="3"
                        placeholder="Misal: lampiran surat belum jelas..."
                        class="w-full rounded-[7px] border border-[#E0E7ED] text-[12px] p-2.5 focus:ring-[#039BE5] focus:border-[#039BE5]"
                    />
                </div>
            </template>
        </div>
        <template #footer>
            <button
                type="button"
                @click="emit('update:confirmDecisionModal', false)"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="processingDecision"
                @click="emit('executeDecision')"
                class="px-4 py-2 rounded-[7px] text-white text-[12px] font-medium transition disabled:opacity-50"
                :class="pendingDecision.action === 'approve' ? 'bg-[#039BE5] hover:bg-[#0277BD]' : 'bg-[#D32F2F] hover:bg-[#B71C1C]'"
            >
                {{ processingDecision ? "Memproses..." : pendingDecision.action === "approve" ? "Ya, Approve" : "Ya, Reject" }}
            </button>
        </template>
    </GuruModal>

    <!-- Modal Tandai Alpa Manual -->
    <GuruModal
        :show="manualAlpaModal"
        title="Tandai Siswa Tidak Hadir (Alpa)"
        subtitle="Hanya dapat mencatat tanggal hari ini atau sebelumnya tanpa menimpa presensi aktif."
        max-width-class="max-w-md"
        @close="emit('update:manualAlpaModal', false)"
    >
        <div class="space-y-3.5 text-[12px] text-[#263238]">
            <div v-if="manualAlpaError" class="rounded-[7px] bg-[#FDEEEE] text-[#D32F2F] px-3 py-2 text-[11px] font-medium">
                {{ manualAlpaError }}
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#607D8B]">Siswa bimbingan</label>
                <select v-model="manualAlpaForm.id_pkl" class="w-full rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] px-3 py-2.5">
                    <option v-for="st in studentAssignments" :key="st.id_pkl" :value="st.id_pkl">
                        {{ st.nama }} ({{ st.nis }}) — {{ st.perusahaan }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#607D8B]">Tanggal</label>
                <input
                    v-model="manualAlpaForm.tanggal"
                    type="date"
                    :max="todayIso"
                    class="w-full rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] px-3 py-2.5"
                />
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#607D8B]">Keterangan (opsional)</label>
                <textarea
                    v-model="manualAlpaForm.catatan"
                    rows="2"
                    placeholder="Contoh: tidak hadir tanpa kabar saat pengecekan DUDI"
                    class="w-full rounded-[7px] border border-[#E0E7ED] text-[12px] p-2.5"
                />
            </div>
        </div>
        <template #footer>
            <button
                type="button"
                @click="emit('update:manualAlpaModal', false)"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="processingAlpa"
                @click="emit('submitManualAlpa')"
                class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50"
            >
                {{ processingAlpa ? "Menyimpan..." : "Simpan Status Alpa" }}
            </button>
        </template>
    </GuruModal>

    <!-- Modal Batalkan Alpa Manual -->
    <GuruModal
        :show="cancelAlpaModal"
        title="Batalkan Penandaan Alpa?"
        :subtitle="targetCancelAlpa ? `${targetCancelAlpa.nama} • ${targetCancelAlpa.tanggal}` : ''"
        max-width-class="max-w-md"
        @close="emit('update:cancelAlpaModal', false)"
    >
        <p class="text-[12px] text-[#263238] leading-relaxed">
            Catatan <strong>Alpa</strong> manual pada tanggal <strong>{{ targetCancelAlpa?.tanggal }}</strong> akan dihapus
            apabila sebelumnya terjadi kesalahan input. Lanjutkan?
        </p>
        <template #footer>
            <button
                type="button"
                @click="emit('update:cancelAlpaModal', false)"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="processingCancelAlpa"
                @click="emit('executeCancelAlpa')"
                class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50"
            >
                {{ processingCancelAlpa ? "Menghapus..." : "Ya, Batalkan Alpa" }}
            </button>
        </template>
    </GuruModal>
</template>
