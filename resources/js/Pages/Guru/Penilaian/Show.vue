<script setup>
import { computed, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import { computeWeightedTotal, guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    penilaianId: {
        type: [Number, String],
        default: 1,
    },
    penilaianData: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const isLiveMode = computed(() => Boolean(props.penilaianData));

const item = computed(() => {
    if (props.penilaianData) return props.penilaianData;
    const id = Number(props.penilaianId);
    return (
        guruPrototypeState.penilaianList.find((p) => p.id === id) ||
        guruPrototypeState.penilaianList[0]
    );
});

const weightedTotal = computed(() => {
    if (isLiveMode.value) {
        return item.value.totalNilai === null ||
            item.value.totalNilai === undefined
            ? "—"
            : String(item.value.totalNilai);
    }
    const t = computeWeightedTotal(item.value);
    return t === null ? "—" : String(t);
});

const selectedDecision = ref(item.value.kelulusanRaw || "Lulus");
const kaprodiCatatan = ref(item.value.usulanGuru || "");
const confirmRatifyOpen = ref(false);
const ratifying = ref(false);
const decisionError = ref("");
const decisionToast = ref("");

watch(
    () => props.penilaianData,
    (next) => {
        if (!next) return;
        selectedDecision.value =
            next.kelulusanRaw ||
            (next.isComplete4Components && !next.hasBelowKkm
                ? "Lulus"
                : "Remedial");
        kaprodiCatatan.value = next.usulanGuru || "";
    },
);

const canSubmitLulus = computed(() => {
    if (item.value.canRatifyLulus !== undefined) {
        return Boolean(item.value.canRatifyLulus);
    }
    return (
        Boolean(item.value.isComplete4Components) &&
        !item.value.hasBelowKkm &&
        (item.value.totalNilai ?? 0) >= 75
    );
});

const tryRatify = () => {
    decisionError.value = "";
    if (selectedDecision.value === "Lulus" && !canSubmitLulus.value) {
        decisionError.value =
            "Pengesahan Lulus hanya dapat dilakukan bila seluruh 4 komponen nilai & berkas PDF lengkap serta seluruh nilai >= 75.";
        return;
    }
    confirmRatifyOpen.value = true;
};

const confirmRatify = () => {
    router.post(
        `/guru/penilaian/${item.value.id}/pengesahan`,
        {
            kelulusan: selectedDecision.value,
            catatan: kaprodiCatatan.value.trim(),
        },
        {
            preserveScroll: true,
            onStart: () => {
                ratifying.value = true;
            },
            onFinish: () => {
                ratifying.value = false;
                confirmRatifyOpen.value = false;
            },
            onSuccess: () => {
                decisionToast.value = page.props.flash?.success
                    ? ""
                    : "Keputusan kelulusan berhasil disimpan.";
            },
            onError: (errors) => {
                decisionError.value =
                    Object.values(errors)[0] ||
                    "Gagal menyimpan pengesahan kelulusan.";
            },
        },
    );
};
</script>

<template>
    <GuruLayout
        title="Rekap Nilai & Evaluasi"
        description="Ringkasan nilai PKL siswa yang telah dinilai bersama DUDI dan Guru Pembimbing."
        breadcrumb="Rekap Nilai"
        active-nav="penilaian"
    >
        <template #banner>
            <GuruToast
                v-if="decisionToast"
                type="success"
                :message="decisionToast"
                @close="decisionToast = ''"
            />
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/guru/penilaian"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke penilaian
            </Link>

            <Link
                v-if="
                    item.canEditNilaiGuru !== false && !item.isLockedAfterLulus
                "
                :href="`/guru/penilaian/${item.id}/edit`"
                class="inline-flex items-center px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                Ubah Nilai Guru
            </Link>
        </div>

        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-3"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold text-[#263238]">
                        {{ item.nama }} • NIS {{ item.nis }}
                    </h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        {{ item.perusahaan }} • periode PKL selesai:
                        {{ item.periodeSelesai }}
                        <span v-if="item.namaGuruPembimbing">
                            • Pembimbing: {{ item.namaGuruPembimbing }}
                        </span>
                    </p>
                </div>
                <GuruBadge :status="item.statusKelulusan" />
            </div>
            <GuruInfoBanner>
                Rekap penilaian PKL (50% Sikap · 20% Keterampilan · 10% Ket.
                Baru · 20% Laporan &amp; Presentasi). Pengesahan kelulusan akhir
                ditetapkan oleh Kepala Program Studi (Kaprodi).
            </GuruInfoBanner>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <div>
                    <h3 class="text-[17px] font-semibold text-[#263238]">
                        Analisis Usaha, Laporan &amp; Presentasi (20%)
                    </h3>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        Nilai komponen akhir:
                        <strong class="text-[#263238]">
                            {{ item.laporanPresentasi ?? "—" }}
                        </strong>
                    </p>
                </div>

                <div
                    v-if="item.rubrikLaporan"
                    class="rounded-[8px] bg-[#F5F8FA] border border-[#E0E7ED] p-4 grid grid-cols-2 gap-2.5 text-[11px]"
                >
                    <p class="text-[#607D8B] col-span-2">
                        01. Analisis Usaha Mandiri:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.analisisUsaha ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        1a. Bab I Pendahuluan:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.bab1 ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        1b. Bab II Pelaksanaan:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.bab2 ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        1c. Bab III Temuan:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.bab3 ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        1d. Bab IV Penutup:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.bab4 ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        1e. Format Laporan:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.format ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        2a. Berbicara di Depan Umum:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.penyajian ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        2b. Penguasaan Materi:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.bahasa ?? "—"
                        }}</strong>
                    </p>
                    <p class="text-[#607D8B]">
                        2c. Media Presentasi:
                        <strong class="text-[#263238]">{{
                            item.rubrikLaporan.tanyaJawab ?? "—"
                        }}</strong>
                    </p>
                </div>
            </section>

            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <div>
                    <h3 class="text-[17px] font-semibold text-[#263238]">
                        Nilai Industri (DUDI) • baca-saja
                    </h3>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        Diinput oleh {{ item.pembimbingDudi }}, Pembimbing DUDI.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <p class="text-[11px] text-[#607D8B]">Sikap (50%)</p>
                        <p class="text-[15px] font-semibold text-[#263238]">
                            {{ item.sikapDudi ?? "—" }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#607D8B]">
                            Keterampilan (20%)
                        </p>
                        <p class="text-[15px] font-semibold text-[#263238]">
                            {{ item.teknisDudi ?? "—" }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#607D8B]">
                            Ket. Baru (10%)
                        </p>
                        <p class="text-[15px] font-semibold text-[#263238]">
                            {{ item.keterampilanBaruDudi ?? "—" }}
                        </p>
                    </div>
                </div>

                <div class="pt-1 border-t border-[#E0E7ED]">
                    <p class="text-[11px] text-[#607D8B]">
                        Total nilai terbobot (integer 0–100)
                    </p>
                    <p class="text-[16px] font-semibold text-[#0277BD] mt-0.5">
                        {{ weightedTotal }} • nilai akhir
                    </p>
                </div>
            </section>
        </div>

        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <h3 class="text-[17px] font-semibold text-[#263238]">
                Hasil Rapat Evaluasi &amp; Pengesahan Kelulusan
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <p class="text-[11px] text-[#607D8B]">Status berkas PDF</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ item.laporanFile || "Belum diunggah" }}
                    </p>
                </div>
                <div>
                    <p class="text-[11px] text-[#607D8B]">Status kelulusan</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ item.statusPengesahan }}
                    </p>
                </div>
            </div>
            <div>
                <p class="text-[11px] text-[#607D8B]">Catatan rapat</p>
                <p class="text-[13px] text-[#263238] mt-0.5">
                    {{ item.usulanGuru || "—" }}
                </p>
            </div>

            <!-- Pengesahan Yudisium Khusus Role Kaprodi (UC-NIL-07) -->
            <div
                v-if="isLiveMode && item.canApproveKelulusan"
                class="pt-4 border-t border-[#E0E7ED] flex flex-col gap-4"
            >
                <div>
                    <h4 class="text-[15px] font-semibold text-[#263238]">
                        Pengesahan kelulusan (Khusus Kaprodi)
                    </h4>
                    <p class="text-[11px] text-[#607D8B] mt-0.5">
                        Status <strong>Lulus</strong> ditentukan objektif: masa PKL selesai, 4/4 komponen nilai &amp; berkas PDF lengkap, serta seluruh nilai &gt;= KKM 75. Bila ada nilai di bawah 75, tetapkan jalur <strong>Remedial</strong>.
                    </p>
                </div>

                <div
                    v-if="decisionError"
                    class="rounded-[8px] bg-[#FDEEEE] text-[#D32F2F] px-3.5 py-2.5 text-[12px] font-medium"
                >
                    {{ decisionError }}
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-medium text-[#263238]">
                            Keputusan Evaluasi
                        </label>
                        <select
                            v-model="selectedDecision"
                            class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5]"
                        >
                            <option value="Lulus" :disabled="!canSubmitLulus">
                                Lulus{{
                                    !canSubmitLulus
                                        ? " (syarat PKL / 4 nilai / KKM 75 belum terpenuhi)"
                                        : ""
                                }}
                            </option>
                            <option value="Remedial">Remedial</option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-medium text-[#263238]">
                            Catatan Pengesahan / Remedial
                        </label>
                        <input
                            v-model="kaprodiCatatan"
                            type="text"
                            placeholder="Catatan evaluasi Kaprodi (opsional)..."
                            class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5]"
                        />
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        :disabled="ratifying"
                        @click="tryRatify"
                        class="px-5 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition disabled:opacity-60"
                    >
                        Tetapkan Keputusan Kelulusan
                    </button>
                </div>
            </div>
        </section>

        <GuruModal
            :show="confirmRatifyOpen"
            title="Konfirmasi Pengesahan Kelulusan"
            :subtitle="`${item.nama} • Keputusan: ${selectedDecision}`"
            max-width-class="max-w-md"
            @close="confirmRatifyOpen = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Anda akan menetapkan status kelulusan PKL siswa ini sebagai
                <strong>{{ selectedDecision }}</strong
                >. Lanjutkan?
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="confirmRatifyOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="ratifying"
                    @click="confirmRatify"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-60"
                >
                    {{ ratifying ? "Memproses..." : "Ya, Sahkan Keputusan" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
