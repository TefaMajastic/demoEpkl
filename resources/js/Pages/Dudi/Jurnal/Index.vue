<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import SignaturePad from "@/Components/Dudi/SignaturePad.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

const props = defineProps({
    items: { type: Array, default: () => [] },
    studentOptions: { type: Array, default: () => [] },
    savedSignatureUrl: { type: String, default: null },
});

const studentFilter = ref("");
const statusFilter = ref("pending");
const selectedIds = ref([]);
const processing = ref(false);

const signModalOpen = ref(false);
const signTargetIds = ref([]);
const drawnSignature = ref("");
const saveAsDefault = ref(true);
const signError = ref("");

const revisiTarget = ref(null);
const revisiNote = ref("");

const filteredItems = computed(() =>
    props.items.filter((item) => {
        const matchStudent = !studentFilter.value || item.nama_siswa === studentFilter.value;
        const matchStatus =
            !statusFilter.value ||
            (statusFilter.value === "pending" && !item.is_verified && !item.is_rejected) ||
            (statusFilter.value === "verified" && item.is_verified) ||
            (statusFilter.value === "rejected" && item.is_rejected);
        return matchStudent && matchStatus;
    }),
);

const pendingFilteredIds = computed(() =>
    filteredItems.value
        .filter((i) => !i.is_verified)
        .map((i) => i.id_jurnal),
);

const allPendingSelected = computed(
    () =>
        pendingFilteredIds.value.length > 0 &&
        pendingFilteredIds.value.every((id) => selectedIds.value.includes(id)),
);

const toggleSelect = (id) => {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
};

const toggleSelectAllPending = () => {
    if (allPendingSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = [...pendingFilteredIds.value];
    }
};

const triggerParaf = (ids) => {
    if (!ids.length) return;
    signError.value = "";

    // Jika sudah punya tanda tangan tersimpan -> langsung 1-klik sahkan tanpa buka kanvas!
    if (props.savedSignatureUrl) {
        submitParafRequest(ids, null, false);
        return;
    }

    signTargetIds.value = ids;
    drawnSignature.value = "";
    saveAsDefault.value = true;
    signModalOpen.value = true;
};

const openNewSignatureModal = (ids) => {
    signError.value = "";
    signTargetIds.value = ids;
    drawnSignature.value = "";
    saveAsDefault.value = true;
    signModalOpen.value = true;
};

const submitParafRequest = (ids, signatureDataUrl, saveDefault) => {
    const isSingle = ids.length === 1;
    const url = isSingle ? `/dudi/jurnal/${ids[0]}/paraf` : "/dudi/jurnal/paraf-massal";
    const payload = isSingle
        ? { signature: signatureDataUrl, save_as_default: saveDefault }
        : { jurnal_ids: ids, signature: signatureDataUrl, save_as_default: saveDefault };

    router.post(url, payload, {
        preserveScroll: true,
        onStart: () => { processing.value = true; },
        onFinish: () => { processing.value = false; },
        onSuccess: () => {
            signModalOpen.value = false;
            selectedIds.value = [];
        },
        onError: (errors) => {
            signError.value = Object.values(errors)[0] || "Gagal menyimpan paraf jurnal.";
        },
    });
};

const confirmCanvasParaf = () => {
    if (!drawnSignature.value) {
        signError.value = "Silakan goreskan tanda tangan di kanvas terlebih dahulu.";
        return;
    }
    submitParafRequest(signTargetIds.value, drawnSignature.value, saveAsDefault.value);
};

const openRevisi = (item) => {
    revisiTarget.value = item;
    revisiNote.value = "";
};

const submitRevisi = () => {
    if (!revisiTarget.value || !revisiNote.value.trim()) return;
    router.post(
        `/dudi/jurnal/${revisiTarget.value.id_jurnal}/revisi`,
        { catatan: revisiNote.value.trim() },
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
            onSuccess: () => { revisiTarget.value = null; },
        },
    );
};
</script>

<template>
    <DudiLayout
        title="Paraf Jurnal Harian"
        description="Periksa catatan kegiatan siswa lalu sahkan 1-klik atau paraf massal sekaligus."
        breadcrumb="Paraf Jurnal"
        active-nav="jurnal"
    >
        <!-- Bar Status Tanda Tangan & Filter -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-4 sm:p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <select v-model="studentFilter" class="h-10 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px] font-medium text-[#0277BD] pl-3 pr-8">
                        <option value="">Semua Siswa</option>
                        <option v-for="s in studentOptions" :key="s" :value="s">{{ s }}</option>
                    </select>
                    <select v-model="statusFilter" class="h-10 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px] font-medium text-[#0277BD] pl-3 pr-8">
                        <option value="pending">Menunggu Paraf</option>
                        <option value="">Semua Status</option>
                        <option value="verified">Sudah Diparaf</option>
                        <option value="rejected">Perlu Revisi</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="pendingFilteredIds.length > 0"
                        type="button"
                        @click="toggleSelectAllPending"
                        class="px-3.5 py-2 rounded-[8px] border border-[#CFD8DC] bg-white hover:bg-[#F5F8FA] text-[12px] font-semibold text-[#263238]"
                    >
                        {{ allPendingSelected ? "Batalkan Pilih Semua" : `Pilih Semua (${pendingFilteredIds.length})` }}
                    </button>

                    <button
                        v-if="selectedIds.length > 0"
                        type="button"
                        :disabled="processing"
                        @click="triggerParaf(selectedIds)"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[12px] font-bold transition disabled:opacity-50"
                    >
                        <GuruIcon name="check-circle" :size="15" />
                        <span>Paraf Massal ({{ selectedIds.length }})</span>
                    </button>
                </div>
            </div>

            <div class="rounded-[9px] bg-[#F8FAFC] border border-[#E0E7ED] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-[12px]">
                <div class="flex items-center gap-3">
                    <img
                        v-if="savedSignatureUrl"
                        :src="savedSignatureUrl"
                        alt="Paraf tersimpan"
                        class="h-9 bg-white border border-[#CFD8DC] rounded px-2 py-0.5 object-contain"
                    />
                    <p class="text-[#455A64]">
                        <template v-if="savedSignatureUrl">
                            <strong>Paraf 1-Klik Aktif:</strong> klik <em>Paraf</em> pada baris jurnal untuk langsung mengesahkan dengan tanda tangan tersimpan.
                        </template>
                        <template v-else>
                            <strong>Belum ada paraf tersimpan:</strong> tanda tangan 1× saat klik <em>Paraf</em> pertama kali agar selanjutnya cukup 1-klik.
                        </template>
                    </p>
                </div>
                <button
                    v-if="savedSignatureUrl && pendingFilteredIds.length > 0"
                    type="button"
                    @click="openNewSignatureModal(selectedIds.length ? selectedIds : [pendingFilteredIds[0]])"
                    class="text-[11px] font-semibold text-[#0277BD] hover:underline shrink-0"
                >
                    Gambar TTD baru
                </button>
            </div>
        </section>

        <!-- Daftar Jurnal (Card responsif HP + Desktop) -->
        <section class="flex flex-col gap-3">
            <div v-if="filteredItems.length === 0" class="rounded-[12px] bg-white border border-[#E0E7ED] p-10 text-center text-[13px] text-[#607D8B]">
                Tidak ada entri jurnal pada filter yang dipilih.
            </div>

            <div
                v-for="item in filteredItems"
                :key="item.id_jurnal"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-4 sm:p-5 flex flex-col gap-3"
                :class="selectedIds.includes(item.id_jurnal) ? 'ring-2 ring-[#16A34A]/40 border-[#16A34A]' : ''"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <input
                            v-if="!item.is_verified"
                            type="checkbox"
                            :checked="selectedIds.includes(item.id_jurnal)"
                            @change="toggleSelect(item.id_jurnal)"
                            class="mt-1 w-4 h-4 rounded border-[#CFD8DC] text-[#16A34A]"
                        />
                        <div>
                            <p class="text-[14px] font-bold text-[#263238]">
                                {{ item.nama_siswa }}
                                <span class="text-[12px] font-normal text-[#607D8B]">({{ item.kelas }})</span>
                            </p>
                            <p class="text-[12px] text-[#0277BD] font-medium mt-0.5">
                                {{ item.tanggal_label }}
                                <span v-if="item.is_edited" class="ml-1.5 text-[10px] text-[#B45309] italic">• Telah dikoreksi siswa</span>
                            </p>
                        </div>
                    </div>

                    <GuruBadge :status="item.status_label" />
                </div>

                <div class="rounded-[9px] bg-[#FAFCFE] border border-[#EEF2F5] p-3.5 text-[13px] text-[#263238] whitespace-pre-line leading-relaxed">
                    {{ item.kegiatan }}
                    <p v-if="item.catatan" class="mt-2 pt-2 border-t border-[#E0E7ED] text-[12px] text-[#607D8B]">
                        Catatan: {{ item.catatan }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div v-if="item.paraf_url" class="flex items-center gap-2 text-[11px] text-[#166534]">
                        <img :src="item.paraf_url" alt="Paraf" class="h-8 border border-[#DCFCE7] rounded bg-white px-1.5" />
                        <span>Terverifikasi dengan paraf digital</span>
                    </div>
                    <span v-else class="text-[11px] text-[#90A4AE]">Belum diparaf</span>

                    <div v-if="!item.is_verified" class="flex flex-wrap items-center gap-2 ml-auto">
                        <button
                            type="button"
                            :disabled="processing"
                            @click="openRevisi(item)"
                            class="px-3.5 py-2 rounded-[8px] border border-[#FECACA] text-[#C62828] hover:bg-[#FEF2F2] text-[12px] font-semibold"
                        >
                            Minta Revisi
                        </button>
                        <button
                            type="button"
                            :disabled="processing"
                            @click="triggerParaf([item.id_jurnal])"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[12px] font-bold disabled:opacity-50"
                        >
                            <GuruIcon name="check" :size="14" />
                            <span>{{ savedSignatureUrl ? "Paraf 1-Klik" : "Beri Paraf" }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Modal Canvas Tanda Tangan -->
        <GuruModal
            :show="signModalOpen"
            title="Bubuhkan Tanda Tangan / Paraf"
            :subtitle="`Mengesahkan ${signTargetIds.length} jurnal kegiatan siswa`"
            max-width-class="max-w-lg"
            @close="signModalOpen = false"
        >
            <div class="flex flex-col gap-3">
                <div v-if="signError" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
                    {{ signError }}
                </div>
                <SignaturePad v-model="drawnSignature" />
                <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#263238]">
                    <input v-model="saveAsDefault" type="checkbox" class="rounded border-[#CFD8DC] text-[#0277BD]" />
                    <span>Simpan tanda tangan ini agar paraf berikutnya cukup <strong>1-klik</strong></span>
                </label>
            </div>
            <template #footer>
                <button type="button" @click="signModalOpen = false" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold">Batal</button>
                <button type="button" :disabled="processing" @click="confirmCanvasParaf" class="px-5 py-2 rounded-[8px] bg-[#16A34A] text-white text-[12px] font-bold disabled:opacity-50">
                    {{ processing ? "Menyimpan..." : "Sahkan & Simpan Paraf" }}
                </button>
            </template>
        </GuruModal>

        <!-- Modal Minta Revisi -->
        <GuruModal
            :show="Boolean(revisiTarget)"
            title="Minta Revisi Jurnal Siswa"
            :subtitle="revisiTarget ? `${revisiTarget.nama_siswa} • ${revisiTarget.tanggal_label}` : ''"
            max-width-class="max-w-md"
            @close="revisiTarget = null"
        >
            <div class="flex flex-col gap-2 text-[13px]">
                <label class="font-semibold text-[#263238]">Catatan untuk siswa *</label>
                <textarea
                    v-model="revisiNote"
                    rows="3"
                    placeholder="Contoh: Jelaskan fitur yang dikerjakan dengan lebih rinci."
                    class="w-full rounded-[8px] border border-[#CFD8DC] px-3 py-2"
                />
            </div>
            <template #footer>
                <button type="button" @click="revisiTarget = null" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold">Batal</button>
                <button type="button" :disabled="processing || !revisiNote.trim()" @click="submitRevisi" class="px-4 py-2 rounded-[8px] bg-[#C62828] text-white text-[12px] font-semibold disabled:opacity-50">
                    Kirim Permintaan Revisi
                </button>
            </template>
        </GuruModal>
    </DudiLayout>
</template>
