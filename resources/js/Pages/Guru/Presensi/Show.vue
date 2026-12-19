<script setup>
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    presensiId: {
        type: [Number, String],
        default: 1,
    },
    presensiData: {
        type: Object,
        default: null,
    },
});

const proofModalOpen = ref(false);
const activeProofTitle = ref("");
const activeProofUrl = ref(null);
const cancelAlpaModalOpen = ref(false);
const cancellingAlpa = ref(false);

const presensi = computed(() => {
    if (props.presensiData) return props.presensiData;
    const id = Number(props.presensiId);
    return (
        guruPrototypeState.presensiList.find((p) => p.id === id) ||
        guruPrototypeState.presensiList[0]
    );
});

const openProofModal = (label, url = null) => {
    activeProofTitle.value = label;
    activeProofUrl.value = url;
    proofModalOpen.value = true;
};

const cancelManualAlpa = () => {
    cancellingAlpa.value = true;
    router.delete(`/guru/presensi/alpa/${presensi.value.id}`, {
        onSuccess: () => {
            cancelAlpaModalOpen.value = false;
        },
        onFinish: () => {
            cancellingAlpa.value = false;
        },
    });
};
</script>

<template>
    <GuruLayout
        title="Detail Presensi"
        description="Pantau kehadiran dan tindak lanjuti pengajuan izin siswa."
        breadcrumb="Detail Presensi"
        active-nav="presensi"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/guru/presensi"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke presensi
            </Link>

            <button
                v-if="presensi.isManualAlpa"
                type="button"
                @click="cancelAlpaModalOpen = true"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#D32F2F] hover:bg-[#FDEEEE] transition"
            >
                Batalkan Status Alpa
            </button>
        </div>

        <!-- Card Identitas siswa -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <h2 class="text-[17px] font-semibold text-[#263238]">
                Identitas siswa
            </h2>

            <div class="flex items-center gap-4">
                <GuruAvatar
                    :name="presensi.nama"
                    size-class="w-16 h-16 text-lg"
                />
                <div class="flex flex-col gap-1">
                    <p class="text-[18px] font-semibold text-[#263238]">
                        {{ presensi.nama }}
                    </p>
                    <p class="text-[12px] text-[#607D8B]">
                        NIS {{ presensi.nis }} • {{ presensi.kelas }}
                    </p>
                    <p class="text-[12px] font-medium text-[#0277BD]">
                        {{ presensi.perusahaan }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Dua Kolom: Informasi Kehadiran + Bukti Presensi -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Informasi kehadiran
                </h2>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Tanggal presensi</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ presensi.tanggalLengkap }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Jam datang / pulang</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ presensi.datang }} / {{ presensi.pulang }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <GuruBadge :status="presensi.status" />
                    <span
                        v-if="presensi.statusApproval"
                        class="text-[11px] text-[#607D8B] capitalize"
                    >
                        ({{ presensi.statusApproval }})
                    </span>
                </div>

                <div
                    v-if="presensi.keterangan"
                    class="flex flex-col gap-1"
                >
                    <p class="text-[11px] text-[#607D8B]">Keterangan</p>
                    <p class="text-[13px] font-medium text-[#263238] leading-relaxed">
                        {{ presensi.keterangan }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">
                        Koordinat GPS saat datang
                    </p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ presensi.koordinatDatang || presensi.koordinat }}
                    </p>
                </div>

                <div
                    v-if="presensi.koordinatPulang"
                    class="flex flex-col gap-1"
                >
                    <p class="text-[11px] text-[#607D8B]">
                        Koordinat GPS saat pulang
                    </p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ presensi.koordinatPulang }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Lokasi tercatat</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ presensi.lokasi }}
                    </p>
                </div>
            </section>

            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Bukti presensi &amp; dokumen
                </h2>

                <template v-if="presensi.dokumenIzin?.length">
                    <div
                        v-for="doc in presensi.dokumenIzin"
                        :key="doc.id_file"
                        class="rounded-[8px] bg-[#F5F8FA] p-4 flex items-center justify-between gap-3 border border-[#E0E7ED]/60"
                    >
                        <div class="min-w-0">
                            <p class="text-[12px] font-medium text-[#263238] truncate">
                                {{ doc.ori_name }}
                            </p>
                            <p class="text-[10px] text-[#607D8B]">
                                Dokumen pengajuan izin/sakit
                            </p>
                        </div>
                        <a
                            v-if="doc.url"
                            :href="doc.url"
                            target="_blank"
                            class="px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition shrink-0"
                        >
                            Lihat berkas
                        </a>
                    </div>
                </template>

                <template v-else-if="presensi.hasBukti">
                    <p class="text-[12px] text-[#607D8B]">
                        Dokumentasi foto WebP saat presensi datang dan pulang.
                    </p>

                    <div
                        class="rounded-[8px] bg-[#F5F8FA] p-4 flex items-center gap-4 border border-[#E0E7ED]/60"
                    >
                        <img
                            v-if="presensi.fotoDatangUrl"
                            :src="presensi.fotoDatangUrl"
                            alt="Foto Datang"
                            class="w-[68px] h-[68px] rounded-[8px] object-cover border border-[#E0E7ED] shrink-0"
                        />
                        <div
                            v-else
                            class="w-[68px] h-[68px] rounded-full bg-[#E1F5FE] text-[#0277BD] flex items-center justify-center shrink-0"
                        >
                            <GuruIcon name="camera" :size="24" />
                        </div>
                        <div class="flex flex-col gap-2 min-w-0">
                            <p class="text-[12px] font-medium text-[#263238]">
                                {{ presensi.fotoDatang }}
                            </p>
                            <div>
                                <button
                                    type="button"
                                    @click="
                                        openProofModal(
                                            presensi.fotoDatang,
                                            presensi.fotoDatangUrl,
                                        )
                                    "
                                    class="px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                >
                                    Lihat bukti
                                </button>
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-[8px] bg-[#F5F8FA] p-4 flex items-center gap-4 border border-[#E0E7ED]/60"
                    >
                        <img
                            v-if="presensi.fotoPulangUrl"
                            :src="presensi.fotoPulangUrl"
                            alt="Foto Pulang"
                            class="w-[68px] h-[68px] rounded-[8px] object-cover border border-[#E0E7ED] shrink-0"
                        />
                        <div
                            v-else
                            class="w-[68px] h-[68px] rounded-full bg-[#E1F5FE] text-[#0277BD] flex items-center justify-center shrink-0"
                        >
                            <GuruIcon name="camera" :size="24" />
                        </div>
                        <div class="flex flex-col gap-2 min-w-0">
                            <p class="text-[12px] font-medium text-[#263238]">
                                {{ presensi.fotoPulang }}
                            </p>
                            <div>
                                <button
                                    type="button"
                                    @click="
                                        openProofModal(
                                            presensi.fotoPulang,
                                            presensi.fotoPulangUrl,
                                        )
                                    "
                                    class="px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                >
                                    Lihat bukti
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div
                    v-else
                    class="rounded-[8px] bg-[#F5F8FA] border border-[#E0E7ED] p-5 text-[12px] text-[#607D8B] leading-relaxed"
                >
                    Tidak ada foto selfie presensi untuk status
                    <strong class="text-[#263238]">{{ presensi.status }}</strong
                    >.
                </div>
            </section>
        </div>

        <GuruInfoBanner>
            Data presensi dan bukti lokasi hanya dapat dipantau Guru. Permohonan
            izin dan sakit ditinjau melalui menu Pengajuan Izin &amp; Sakit.
        </GuruInfoBanner>

        <!-- Modal Pratinjau Bukti Foto -->
        <GuruModal
            :show="proofModalOpen"
            :title="activeProofTitle"
            :subtitle="`${presensi.nama} • ${presensi.perusahaan}`"
            max-width-class="max-w-md"
            @close="proofModalOpen = false"
        >
            <div
                class="rounded-[10px] bg-[#F5F8FA] border border-[#E0E7ED] p-5 flex flex-col items-center justify-center text-center gap-3"
            >
                <img
                    v-if="activeProofUrl"
                    :src="activeProofUrl"
                    :alt="activeProofTitle"
                    class="max-h-[340px] w-full rounded-[8px] object-contain bg-white border border-[#E0E7ED]"
                />
                <div
                    v-else
                    class="w-16 h-16 rounded-full bg-[#E1F5FE] text-[#0277BD] flex items-center justify-center"
                >
                    <GuruIcon name="camera" :size="28" />
                </div>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ activeProofTitle }}
                </p>
                <p class="text-[11px] text-[#607D8B]">
                    Lokasi tercatat: {{ presensi.lokasi }} ({{
                        presensi.koordinat
                    }})
                </p>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="proofModalOpen = false"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    Tutup
                </button>
            </template>
        </GuruModal>

        <!-- Modal Batalkan Status Alpa Manual -->
        <GuruModal
            :show="cancelAlpaModalOpen"
            title="Batalkan Penandaan Alpa?"
            :subtitle="`${presensi.nama} • ${presensi.tanggalLengkap}`"
            max-width-class="max-w-md"
            @close="cancelAlpaModalOpen = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Catatan <strong>Alpa</strong> manual ini akan dihapus apabila
                sebelumnya terjadi kekeliruan input. Lanjutkan?
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="cancelAlpaModalOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="cancellingAlpa"
                    @click="cancelManualAlpa"
                    class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50"
                >
                    {{ cancellingAlpa ? "Menghapus..." : "Ya, Batalkan Alpa" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
