<script setup>
import { computed, onMounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    praPklId: {
        type: [Number, String],
        default: 1,
    },
    submissionData: {
        type: Object,
        default: null,
    },
});

const item = computed(() => {
    if (props.submissionData) return props.submissionData;
    const id = Number(props.praPklId);
    return (
        guruPrototypeState.praPklList.find((p) => p.id === id) ||
        guruPrototypeState.praPklList[0]
    );
});

const previewModalOpen = ref(false);
const activeDoc = ref(null);
const decisionModalOpen = ref(false);
const decisionType = ref("approve"); // approve | reject
const decisionNote = ref("");
const decisionToast = ref("");
const decisionToastType = ref("success");

onMounted(() => {
    if (item.value.status === "Pending") {
        item.value.status = "Under Review";
    }
});

const stage1Docs = computed(() =>
    (item.value.dokumen || []).filter((d) => d.tahap === 1),
);
const stage2Docs = computed(() =>
    (item.value.dokumen || []).filter((d) => d.tahap === 2),
);

const openDocPreview = (doc) => {
    activeDoc.value = doc;
    previewModalOpen.value = true;
};

const openDecisionModal = (type) => {
    decisionType.value = type;
    decisionNote.value = "";
    decisionModalOpen.value = true;
};

const confirmDecision = () => {
    if (decisionType.value === "approve") {
        item.value.status = "Approved";
        item.value.keputusanGuru = "Disetujui";
        item.value.catatanGuru = decisionNote.value.trim();
        decisionToastType.value = "success";
        decisionToast.value =
            "Rekomendasi persetujuan berhasil disimpan. Menunggu persetujuan digital Kaprodi.";
    } else {
        item.value.status = "Rejected";
        item.value.keputusanGuru = "Perlu perbaikan";
        item.value.catatanGuru = decisionNote.value.trim();
        decisionToastType.value = "success";
        decisionToast.value =
            "Hasil review perlu perbaikan berhasil disimpan dan diteruskan kepada Kaprodi.";
    }
    decisionModalOpen.value = false;
};
</script>

<template>
    <GuruLayout
        title="Review Pra-PKL"
        description="Periksa kelengkapan dokumen siswa sesuai tahap pengajuan."
        breadcrumb="Review Pra-PKL"
        active-nav="pra-pkl"
    >
        <template #banner>
            <GuruToast
                v-if="decisionToast"
                :type="decisionToastType"
                :message="decisionToast"
                @close="decisionToast = ''"
            />
        </template>

        <div>
            <Link
                href="/guru/pra-pkl"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke pengajuan
            </Link>
        </div>

        <!-- Identitas siswa -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <h2 class="text-[17px] font-semibold text-[#263238]">
                Identitas siswa
            </h2>

            <div class="flex items-center gap-4">
                <GuruAvatar :name="item.nama" size-class="w-16 h-16 text-lg" />
                <div class="flex flex-col gap-1">
                    <p class="text-[18px] font-semibold text-[#263238]">
                        {{ item.nama }}
                    </p>
                    <p class="text-[12px] text-[#607D8B]">
                        NIS {{ item.nis }} • {{ item.kelas }}
                    </p>
                    <p class="text-[12px] font-medium text-[#0277BD]">
                        {{
                            item.perusahaan === "Belum ditetapkan"
                                ? "Perusahaan belum ditetapkan"
                                : item.perusahaan
                        }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Status pemeriksaan -->
        <div class="flex flex-wrap items-center gap-3">
            <GuruBadge :status="item.status" />
            <span class="text-[12px] text-[#607D8B]">
                {{
                    item.keputusanGuru
                        ? `Review guru selesai (${item.keputusanGuru}) • ${item.dibukaPada}`
                        : `Dibuka untuk diperiksa • ${item.dibukaPada}`
                }}
            </span>
        </div>

        <GuruInfoBanner>
            Status otomatis menjadi Under Review ketika pemeriksaan dibuka.
            Berkas siswa terkunci. Keputusan Anda adalah hasil review guru,
            bukan persetujuan digital final Kaprodi.
        </GuruInfoBanner>

        <!-- Dua Kolom Tahap 1 & Tahap Lanjutan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <!-- Tahap 1 -->
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <h3 class="text-[17px] font-semibold text-[#263238]">
                    Tahap 1 – Pendaftaran Awal
                </h3>

                <div
                    v-for="doc in stage1Docs"
                    :key="doc.key"
                    class="rounded-[8px] bg-[#F5F8FA] p-[18px] flex flex-col gap-3"
                >
                    <div
                        class="bg-white border border-[#E0E7ED] p-[18px] flex flex-col gap-2"
                    >
                        <p class="text-[10px] font-semibold text-[#263238]">
                            SMK NEGERI 1 MAJALENGKA
                        </p>
                        <p class="text-[12px] font-semibold text-[#263238]">
                            {{ doc.judul }}
                        </p>
                        <p class="text-[8px] text-[#607D8B]">
                            DOKUMEN CONTOH • DATA DUMMY
                        </p>
                        <p
                            class="text-[10px] text-[#607D8B] whitespace-pre-line leading-relaxed"
                        >
                            {{ doc.ringkasan }}
                        </p>
                        <p
                            v-if="doc.catatanFile"
                            class="text-[9px] text-[#607D8B] whitespace-pre-line"
                        >
                            {{ doc.catatanFile }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            @click="openDocPreview(doc)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                        >
                            <span>Lihat dokumen</span>
                            <GuruIcon name="arrow-up-right" :size="14" />
                        </button>
                        <GuruBadge
                            :status="
                                item.keputusanGuru === 'Disetujui'
                                    ? 'Terverifikasi'
                                    : 'Menunggu verifikasi'
                            "
                            tone="blue"
                        />
                    </div>
                </div>
            </section>

            <!-- Tahap Lanjutan -->
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <div>
                    <h3 class="text-[17px] font-semibold text-[#263238]">
                        Tahap Lanjutan
                    </h3>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        Setelah siswa mendapatkan perusahaan.
                    </p>
                </div>

                <div
                    v-for="doc in stage2Docs"
                    :key="doc.key"
                    class="rounded-[8px] bg-[#F5F8FA] p-[18px] flex flex-col gap-2"
                >
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ doc.label }}
                    </p>
                    <p
                        class="text-[11px] text-[#607D8B] whitespace-pre-line leading-relaxed"
                    >
                        {{ doc.ringkasan }}
                    </p>
                    <div v-if="doc.uploaded" class="pt-1">
                        <button
                            type="button"
                            @click="openDocPreview(doc)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                        >
                            <span>Lihat dokumen</span>
                            <GuruIcon name="arrow-up-right" :size="14" />
                        </button>
                    </div>
                </div>

                <GuruInfoBanner>
                    Surat ACC wajib memiliki tanda tangan dan stempel
                    perusahaan. Periksa tahap yang berlaku sebelum memberikan
                    hasil review.
                </GuruInfoBanner>
            </section>
        </div>

        <!-- Hasil review guru -->
        <section
            v-if="
                item.status === 'Pending' || item.status === 'Under Review'
            "
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <div>
                <h3 class="text-[17px] font-semibold text-[#263238]">
                    Hasil review guru
                </h3>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Mohon periksa kembali dokumen sebelum memberikan keputusan.
                    Hasil review diteruskan sesuai alur approval sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    @click="openDecisionModal('reject')"
                    class="px-4 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#FDEEEE] hover:text-[#D32F2F] transition"
                >
                    Tolak Pengajuan
                </button>
                <button
                    type="button"
                    @click="openDecisionModal('approve')"
                    class="px-5 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                >
                    Setujui Pengajuan
                </button>
            </div>
        </section>

        <!-- Modal Pratinjau Dokumen -->
        <GuruModal
            :show="previewModalOpen"
            :title="activeDoc?.label || 'Pratinjau Dokumen'"
            :subtitle="`${item.nama} • ${activeDoc?.file || ''}`"
            max-width-class="max-w-lg"
            @close="previewModalOpen = false"
        >
            <div
                v-if="activeDoc"
                class="rounded-[8px] bg-[#F5F8FA] p-5 border border-[#E0E7ED]"
            >
                <div
                    class="rounded-[6px] bg-white border border-[#E0E7ED] p-6 space-y-3"
                >
                    <p class="text-[11px] font-semibold text-[#0277BD]">
                        SMK NEGERI 1 MAJALENGKA
                    </p>
                    <h4 class="text-[15px] font-semibold text-[#263238]">
                        {{ activeDoc.judul }}
                    </h4>
                    <p
                        class="text-[12px] text-[#263238] whitespace-pre-line leading-relaxed"
                    >
                        {{ activeDoc.ringkasan }}
                    </p>
                    <p
                        v-if="activeDoc.catatanFile"
                        class="text-[11px] text-[#607D8B] whitespace-pre-line"
                    >
                        {{ activeDoc.catatanFile }}
                    </p>
                </div>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="previewModalOpen = false"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    Tutup
                </button>
            </template>
        </GuruModal>

        <!-- Modal Konfirmasi Review Pra-PKL -->
        <GuruModal
            :show="decisionModalOpen"
            :title="
                decisionType === 'approve'
                    ? 'Setujui Pengajuan Pra-PKL?'
                    : 'Tolak / Minta Perbaikan Pra-PKL?'
            "
            :subtitle="`${item.nama} • ${item.tahap}`"
            max-width-class="max-w-md"
            @close="decisionModalOpen = false"
        >
            <div class="space-y-3 text-[12px] text-[#263238]">
                <p>
                    {{
                        decisionType === "approve"
                            ? "Rekomendasi persetujuan akan disimpan dan diteruskan untuk persetujuan digital final Kaprodi."
                            : "Pengajuan akan ditandai perlu perbaikan agar siswa dapat mengunggah ulang berkas."
                    }}
                </p>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#607D8B]">
                        Catatan review (opsional)
                    </label>
                    <textarea
                        v-model="decisionNote"
                        rows="3"
                        placeholder="Tuliskan catatan untuk Kaprodi atau siswa..."
                        class="w-full rounded-[7px] border border-[#E0E7ED] text-[12px] p-2.5 focus:ring-[#039BE5] focus:border-[#039BE5]"
                    />
                </div>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="decisionModalOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="confirmDecision"
                    class="px-4 py-2 rounded-[7px] text-white text-[12px] font-medium transition"
                    :class="
                        decisionType === 'approve'
                            ? 'bg-[#039BE5] hover:bg-[#0277BD]'
                            : 'bg-[#D32F2F] hover:bg-[#B71C1C]'
                    "
                >
                    {{
                        decisionType === "approve"
                            ? "Ya, Setujui"
                            : "Ya, Tolak"
                    }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
