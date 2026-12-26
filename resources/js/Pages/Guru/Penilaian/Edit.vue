<script setup>
import { computed, reactive, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import RubricInputForm from "./Partials/RubricInputForm.vue";
import DudiScoreReadOnlyCard from "./Partials/DudiScoreReadOnlyCard.vue";
import { computeRubricAverage, computeWeightedTotal } from "@/Utils/penilaianHelpers";

const props = defineProps({
    penilaianId: { type: [Number, String], default: 2 },
    penilaianData: { type: Object, default: null },
});

const page = usePage();
const item = computed(() => props.penilaianData ?? {});

const analisisField = {
    key: "analisisUsaha",
    code: "01",
    label: "Analisis Usaha Secara Mandiri melalui Pembuatan Laporan dan Presentasi",
};

const laporanFields = [
    { key: "bab1", code: "1a", label: "Bab I Pendahuluan (latar belakang, tujuan)" },
    { key: "bab2", code: "1b", label: "Bab II Proses Pelaksanaan (waktu, tempat, alat, proses pengerjaan, K3LH, hasil)" },
    { key: "bab3", code: "1c", label: "Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis & rencana usaha)" },
    { key: "bab4", code: "1d", label: "Bab IV Penutup (kesimpulan, saran)" },
    { key: "format", code: "1e", label: "Format Penulisan Laporan (sistematika, kaidah bahasa EYD, diketik & dijilid rapi)" },
];

const presentasiFields = [
    { key: "penyajian", code: "2a", label: "Kemampuan Berbicara di Depan Umum (Penyajian, Isi, Logika, Penampilan)" },
    { key: "bahasa", code: "2b", label: "Penguasaan Materi Presentasi & Tanya Jawab" },
    { key: "tanyaJawab", code: "2c", label: "Kualitas Media Presentasi (Slide/Visual)" },
];

const initialRubric = item.value.rubrikLaporan || {};
const rubricForm = reactive({
    analisisUsaha: initialRubric.analisisUsaha ?? "",
    bab1: initialRubric.bab1 ?? "",
    bab2: initialRubric.bab2 ?? "",
    bab3: initialRubric.bab3 ?? "",
    bab4: initialRubric.bab4 ?? "",
    format: initialRubric.format ?? "",
    penyajian: initialRubric.penyajian ?? "",
    bahasa: initialRubric.bahasa ?? "",
    tanyaJawab: initialRubric.tanyaJawab ?? "",
});

const usulanGuru = ref(item.value.usulanGuru || "");
const toastMsg = ref("");
const confirmSaveModal = ref(false);
const saving = ref(false);
const validationError = ref("");

watch(
    () => props.penilaianData,
    (next) => {
        if (!next) return;
        const r = next.rubrikLaporan || {};
        Object.assign(rubricForm, {
            analisisUsaha: r.analisisUsaha ?? "",
            bab1: r.bab1 ?? "",
            bab2: r.bab2 ?? "",
            bab3: r.bab3 ?? "",
            bab4: r.bab4 ?? "",
            format: r.format ?? "",
            penyajian: r.penyajian ?? "",
            bahasa: r.bahasa ?? "",
            tanyaJawab: r.tanyaJawab ?? "",
        });
        usulanGuru.value = next.usulanGuru ?? "";
    },
);

const isRemedial = computed(() => item.value.statusKelulusan === "Remedial" || Boolean(item.value.remedial));
const isLaporanLocked = computed(() => !item.value.laporanUploaded);
const isLockedAfterLulus = computed(() => Boolean(item.value.isLockedAfterLulus));
const isFormDisabled = computed(() => isLaporanLocked.value || isLockedAfterLulus.value);

const previewRubricSummary = computed(() => computeRubricAverage(rubricForm));

const previewWeighted = computed(() =>
    computeWeightedTotal({
        sikapDudi: item.value.sikapDudi,
        teknisDudi: item.value.teknisDudi,
        keterampilanBaruDudi: item.value.keterampilanBaruDudi,
        laporanPresentasi: isLaporanLocked.value ? null : previewRubricSummary.value.overallAverage,
    }),
);

const filledComponentCount = computed(() => {
    let count = 0;
    if (item.value.sikapDudi !== null && item.value.sikapDudi !== undefined) count++;
    if (item.value.teknisDudi !== null && item.value.teknisDudi !== undefined) count++;
    if (item.value.keterampilanBaruDudi !== null && item.value.keterampilanBaruDudi !== undefined) count++;
    if (!isLaporanLocked.value && previewRubricSummary.value.overallAverage !== null) count++;
    return count;
});

const trySave = () => {
    validationError.value = "";
    if (isLockedAfterLulus.value) {
        validationError.value = "Nilai siswa yang telah disahkan Lulus oleh Kaprodi bersifat final.";
        return;
    }
    if (isLaporanLocked.value) {
        validationError.value = "Form nilai Analisis Usaha, Laporan & Presentasi terkunci hingga siswa mengunggah file PDF laporan PKL.";
        return;
    }

    for (const f of [analisisField, ...laporanFields, ...presentasiFields]) {
        const raw = rubricForm[f.key];
        if (raw === "" || raw === null || raw === undefined) {
            validationError.value = `Indikator "${f.label}" wajib diisi (0–100).`;
            return;
        }
        const num = Number(raw);
        if (Number.isNaN(num) || !Number.isInteger(num) || num < 0 || num > 100) {
            validationError.value = `Nilai indikator "${f.label}" harus bilangan bulat antara 0 sampai 100.`;
            return;
        }
    }

    confirmSaveModal.value = true;
};

const confirmSave = () => {
    const cleanRubric = {};
    for (const f of [analisisField, ...laporanFields, ...presentasiFields]) {
        cleanRubric[f.key] = Number(rubricForm[f.key]);
    }

    router.post(
        `/guru/penilaian/${item.value.id}`,
        { ...cleanRubric, usulanGuru: usulanGuru.value.trim() },
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => {
                saving.value = false;
                confirmSaveModal.value = false;
            },
            onSuccess: () => {
                toastMsg.value = page.props.flash?.success
                    ? ""
                    : "Nilai rubrik Analisis Usaha, Laporan & Presentasi berhasil disimpan.";
            },
            onError: (errors) => {
                validationError.value = Object.values(errors)[0] || "Gagal menyimpan nilai rubrik Guru.";
            },
        },
    );
};
</script>

<template>
    <GuruLayout
        title="Input Nilai & Evaluasi"
        description="Kelola nilai guru dan siapkan bahan rapat evaluasi kelulusan PKL."
        breadcrumb="Input Nilai & Evaluasi"
        active-nav="penilaian"
    >
        <template #banner>
            <GuruToast v-if="toastMsg" type="success" :message="toastMsg" @close="toastMsg = ''" />
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/guru/penilaian"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke penilaian
            </Link>

            <Link
                :href="`/guru/penilaian/${item.id}`"
                class="inline-flex items-center px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                Lihat Rekap &amp; Pengesahan
            </Link>
        </div>

        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold text-[#263238]">
                        {{ item.nama }} • NIS {{ item.nis }}
                    </h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        {{ item.perusahaan }} • periode PKL selesai: {{ item.periodeSelesai }}
                    </p>
                </div>
                <GuruBadge :status="item.statusKelulusan" />
            </div>

            <GuruInfoBanner>
                <template v-if="isLockedAfterLulus">
                    Kelulusan siswa telah disahkan <strong>Lulus</strong> oleh Kaprodi. Nilai akhir bersifat final dan terkunci.
                </template>
                <template v-else-if="isLaporanLocked">
                    Form Nilai Analisis Usaha, Laporan PKL &amp; Presentasi (20%) terkunci karena siswa belum mengunggah file PDF laporan PKL.
                </template>
                <template v-else-if="isRemedial">
                    Siswa berstatus <strong>Remedial</strong>. Perbarui nilai rubrik Guru setelah perbaikan selesai agar siap dievaluasi ulang bersama Kaprodi.
                </template>
                <template v-else>
                    File PDF laporan telah diunggah siswa (<strong>{{ item.laporanFile }}</strong>). Silakan lengkapi
                    9 indikator panduan penilaian Analisis Usaha, Laporan PKL &amp; Presentasi (bobot 20%, KKM 75).
                </template>
            </GuruInfoBanner>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <RubricInputForm
                :rubric-form="rubricForm"
                :analisis-field="analisisField"
                :laporan-fields="laporanFields"
                :presentasi-fields="presentasiFields"
                :preview-rubric-summary="previewRubricSummary"
                :validation-error="validationError"
                :is-laporan-locked="isLaporanLocked"
                :is-locked-after-lulus="isLockedAfterLulus"
                :is-form-disabled="isFormDisabled"
                :is-remedial="isRemedial"
                :saving="saving"
                @submit="trySave"
            />

            <DudiScoreReadOnlyCard
                :item="item"
                :preview-weighted="previewWeighted"
                :filled-component-count="filledComponentCount"
            />
        </div>

        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4">
            <div>
                <h3 class="text-[17px] font-semibold text-[#263238]">Persiapan rapat evaluasi kelulusan</h3>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Bahan evaluasi bersama Kaprodi. Bukan pengesahan sepihak.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Berkas laporan PKL</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ item.laporanUploaded ? `Terunggah • ${item.laporanFile}` : "Belum diunggah siswa" }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Status kelulusan</p>
                    <p class="text-[13px] font-medium text-[#263238]">{{ item.statusPengesahan }}</p>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-[12px] font-medium text-[#263238]">Usulan Guru / catatan rapat</label>
                <textarea
                    v-model="usulanGuru"
                    :disabled="isLockedAfterLulus"
                    rows="2"
                    placeholder="Tuliskan catatan atau rekomendasi rapat yudisium untuk Kaprodi..."
                    class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                />
            </div>

            <GuruInfoBanner>
                Pilihan hasil rapat Kaprodi: Lulus atau Remedial (status Tidak Lulus hanya untuk siswa yang tidak menyelesaikan PKL / gugur). Pengesahan akhir dilakukan oleh Kaprodi di halaman detail rekap.
            </GuruInfoBanner>
        </section>

        <GuruModal
            :show="confirmSaveModal"
            title="Simpan Nilai Guru Pembimbing?"
            :subtitle="`${item.nama} • NIS ${item.nis}`"
            max-width-class="max-w-md"
            @close="confirmSaveModal = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Pastikan nilai 9 indikator Analisis Usaha, Laporan &amp; Presentasi serta catatan usulan rapat evaluasi sudah benar sebelum disimpan.
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="confirmSaveModal = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="saving"
                    @click="confirmSave"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-60"
                >
                    {{ saving ? "Menyimpan..." : "Ya, Simpan Nilai" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
