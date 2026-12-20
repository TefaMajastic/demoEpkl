<script setup>
import { computed, reactive, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import {
    computeRubricAverage,
    computeWeightedTotal,
    guruPrototypeState,
} from "@/Data/guruMockData";

const props = defineProps({
    penilaianId: {
        type: [Number, String],
        default: 2,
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
        guruPrototypeState.penilaianList[1]
    );
});

const analisisField = {
    key: "analisisUsaha",
    code: "01",
    label: "Analisis Usaha Secara Mandiri melalui Pembuatan Laporan dan Presentasi",
};

const laporanFields = [
    {
        key: "bab1",
        code: "1a",
        label: "Bab I Pendahuluan (latar belakang, tujuan)",
    },
    {
        key: "bab2",
        code: "1b",
        label: "Bab II Proses Pelaksanaan (waktu, tempat, alat, proses pengerjaan, K3LH, hasil)",
    },
    {
        key: "bab3",
        code: "1c",
        label: "Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis & rencana usaha)",
    },
    {
        key: "bab4",
        code: "1d",
        label: "Bab IV Penutup (kesimpulan, saran)",
    },
    {
        key: "format",
        code: "1e",
        label: "Format Penulisan Laporan (sistematika, kaidah bahasa EYD, diketik & dijilid rapi)",
    },
];

const presentasiFields = [
    {
        key: "penyajian",
        code: "2a",
        label: "Kemampuan Berbicara di Depan Umum (Penyajian, Isi, Logika, Penampilan)",
    },
    {
        key: "bahasa",
        code: "2b",
        label: "Penguasaan Materi Presentasi & Tanya Jawab",
    },
    {
        key: "tanyaJawab",
        code: "2c",
        label: "Kualitas Media Presentasi (Slide/Visual)",
    },
];

const initialRubric = item.value.rubrikLaporan || {};
const rubricForm = reactive({
    analisisUsaha: initialRubric.analisisUsaha ?? (isLiveMode.value ? "" : 82),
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
        rubricForm.analisisUsaha = r.analisisUsaha ?? "";
        rubricForm.bab1 = r.bab1 ?? "";
        rubricForm.bab2 = r.bab2 ?? "";
        rubricForm.bab3 = r.bab3 ?? "";
        rubricForm.bab4 = r.bab4 ?? "";
        rubricForm.format = r.format ?? "";
        rubricForm.penyajian = r.penyajian ?? "";
        rubricForm.bahasa = r.bahasa ?? "";
        rubricForm.tanyaJawab = r.tanyaJawab ?? "";
        usulanGuru.value = next.usulanGuru ?? "";
    },
);

const isRemedial = computed(
    () =>
        item.value.statusKelulusan === "Remedial" ||
        Boolean(item.value.remedial),
);
const isLaporanLocked = computed(() => !item.value.laporanUploaded);
const isLockedAfterLulus = computed(() =>
    Boolean(item.value.isLockedAfterLulus),
);
const isFormDisabled = computed(
    () => isLaporanLocked.value || isLockedAfterLulus.value,
);

const previewRubricSummary = computed(() => computeRubricAverage(rubricForm));

const previewWeighted = computed(() =>
    computeWeightedTotal({
        sikapDudi: item.value.sikapDudi,
        teknisDudi: item.value.teknisDudi,
        keterampilanBaruDudi: item.value.keterampilanBaruDudi,
        laporanPresentasi: isLaporanLocked.value
            ? null
            : previewRubricSummary.value.overallAverage,
    }),
);

const filledComponentCount = computed(() => {
    let count = 0;
    if (item.value.sikapDudi !== null) count++;
    if (item.value.teknisDudi !== null) count++;
    if (item.value.keterampilanBaruDudi !== null) count++;
    if (
        !isLaporanLocked.value &&
        previewRubricSummary.value.overallAverage !== null
    )
        count++;
    return count;
});

const trySave = () => {
    validationError.value = "";
    if (isLockedAfterLulus.value) {
        validationError.value =
            "Nilai siswa yang telah disahkan Lulus oleh Kaprodi bersifat final.";
        return;
    }
    if (isLaporanLocked.value) {
        validationError.value =
            "Form nilai Analisis Usaha, Laporan & Presentasi terkunci hingga siswa mengunggah file PDF laporan PKL.";
        return;
    }

    const allFields = [analisisField, ...laporanFields, ...presentasiFields];
    for (const f of allFields) {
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

    if (isLiveMode.value) {
        router.post(
            `/guru/penilaian/${item.value.id}`,
            {
                ...cleanRubric,
                usulanGuru: usulanGuru.value.trim(),
            },
            {
                preserveScroll: true,
                onStart: () => {
                    saving.value = true;
                },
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
                    validationError.value =
                        Object.values(errors)[0] ||
                        "Gagal menyimpan nilai rubrik Guru.";
                },
            },
        );
        return;
    }

    const summary = computeRubricAverage(cleanRubric);
    item.value.rubrikLaporan = cleanRubric;
    item.value.laporanPresentasi = summary.overallAverage;
    item.value.usulanGuru = usulanGuru.value;
    confirmSaveModal.value = false;
    toastMsg.value =
        "Nilai rubrik Analisis Usaha, Laporan & Presentasi serta usulan rapat evaluasi berhasil disimpan.";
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
            <GuruToast
                v-if="toastMsg"
                type="success"
                :message="toastMsg"
                @close="toastMsg = ''"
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
                :href="`/guru/penilaian/${item.id}`"
                class="inline-flex items-center px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                Lihat Rekap &amp; Pengesahan
            </Link>
        </div>

        <!-- Ringkasan Identitas & Konteks Penilaian -->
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
                    </p>
                </div>
                <GuruBadge :status="item.statusKelulusan" />
            </div>

            <GuruInfoBanner>
                <template v-if="isLockedAfterLulus">
                    Kelulusan siswa telah disahkan <strong>Lulus</strong> oleh
                    Kaprodi. Nilai akhir bersifat final dan terkunci.
                </template>
                <template v-else-if="isLaporanLocked">
                    Form Nilai Analisis Usaha, Laporan PKL &amp; Presentasi
                    (20%) terkunci karena siswa belum mengunggah file PDF laporan
                    PKL.
                </template>
                <template v-else-if="isRemedial">
                    Siswa berstatus <strong>Remedial</strong>. Perbarui nilai
                    rubrik Guru setelah perbaikan selesai agar siap dievaluasi
                    ulang bersama Kaprodi.
                </template>
                <template v-else>
                    File PDF laporan telah diunggah siswa
                    (<strong>{{ item.laporanFile }}</strong>). Silakan lengkapi
                    9 indikator panduan penilaian Analisis Usaha, Laporan PKL
                    &amp; Presentasi (bobot 20%, KKM 75).
                </template>
            </GuruInfoBanner>
        </section>

        <!-- Dua Kolom Form Nilai -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <!-- Kiri: Nilai Guru Pembimbing (Analisis Usaha / Laporan / Presentasi • 20%) -->
            <form
                @submit.prevent="trySave"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-5"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-[17px] font-semibold text-[#263238]">
                            Analisis Usaha, Laporan &amp; Presentasi (20%)
                        </h3>
                        <p class="text-[11px] text-[#607D8B] mt-0.5">
                            Mengikuti panduan blangko resmi SMKN 1 Majalengka •
                            KKM 75
                        </p>
                    </div>
                    <GuruBadge
                        v-if="previewRubricSummary.overallAverage !== null"
                        :status="
                            previewRubricSummary.overallAverage >= 75
                                ? `Rata-rata ${previewRubricSummary.overallAverage} • Kompeten`
                                : `Rata-rata ${previewRubricSummary.overallAverage} • Belum Kompeten`
                        "
                        :tone="
                            previewRubricSummary.overallAverage >= 75
                                ? 'green'
                                : 'red'
                        "
                    />
                </div>

                <div
                    v-if="validationError"
                    class="rounded-[8px] bg-[#FDEEEE] text-[#D32F2F] px-3.5 py-2.5 text-[12px] font-medium"
                >
                    {{ validationError }}
                </div>

                <div
                    v-if="isLaporanLocked"
                    class="flex items-center justify-between w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3.5 py-3 text-[12px] text-[#607D8B]"
                >
                    <span>Terkunci • file PDF laporan belum diunggah siswa</span>
                    <GuruIcon name="lock" :size="15" />
                </div>

                <template v-else>
                    <!-- Analisis Usaha Mandiri -->
                    <div class="space-y-2 rounded-[9px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]/70">
                        <p class="text-[12px] font-semibold text-[#263238]">
                            0. Analisis Usaha Mandiri
                        </p>
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-medium text-[#263238]">
                                {{ analisisField.code }}. {{ analisisField.label }}
                            </label>
                            <input
                                v-model="rubricForm.analisisUsaha"
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                :disabled="isLockedAfterLulus"
                                placeholder="0–100"
                                class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-2 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                            />
                        </div>
                    </div>

                    <!-- Kelompok 1: Laporan PKL (Bab I-IV & Format) -->
                    <div class="space-y-3 rounded-[9px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]/70">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[12px] font-semibold text-[#263238]">
                                1. Laporan PKL
                            </p>
                            <span class="text-[11px] font-medium text-[#0277BD]">
                                Rata-rata:
                                {{ previewRubricSummary.laporanAvg ?? "—" }}
                            </span>
                        </div>

                        <div
                            v-for="field in laporanFields"
                            :key="field.key"
                            class="flex flex-col gap-1"
                        >
                            <label class="text-[11px] font-medium text-[#263238]">
                                {{ field.code }}. {{ field.label }}
                            </label>
                            <input
                                v-model="rubricForm[field.key]"
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                :disabled="isLockedAfterLulus"
                                placeholder="0–100"
                                class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-2 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                            />
                        </div>
                    </div>

                    <!-- Kelompok 2: Presentasi (3 sub-indikator sesuai blangko Figma & Siswa Laporan) -->
                    <div class="space-y-3 rounded-[9px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]/70">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[12px] font-semibold text-[#263238]">
                                2. Presentasi
                            </p>
                            <span class="text-[11px] font-medium text-[#0277BD]">
                                Rata-rata:
                                {{ previewRubricSummary.presentasiAvg ?? "—" }}
                            </span>
                        </div>

                        <div
                            v-for="field in presentasiFields"
                            :key="field.key"
                            class="flex flex-col gap-1"
                        >
                            <label class="text-[11px] font-medium text-[#263238]">
                                {{ field.code }}. {{ field.label }}
                            </label>
                            <input
                                v-model="rubricForm[field.key]"
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                :disabled="isLockedAfterLulus"
                                placeholder="0–100"
                                class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-2 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                            />
                        </div>
                    </div>
                </template>

                <div class="pt-1">
                    <button
                        type="submit"
                        :disabled="isFormDisabled || saving"
                        class="px-5 py-2.5 rounded-[7px] text-white text-[12px] font-medium transition"
                        :class="
                            isFormDisabled || saving
                                ? 'bg-[#B0BEC5] cursor-not-allowed'
                                : 'bg-[#039BE5] hover:bg-[#0277BD]'
                        "
                    >
                        {{ isRemedial ? "Simpan pembaruan nilai" : "Simpan nilai guru" }}
                    </button>
                </div>
            </form>

            <!-- Kanan: Nilai Industri • baca-saja -->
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

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[11px] font-medium text-[#263238]">
                            Soft Skill / Sikap (50%)
                        </label>
                        <input
                            type="text"
                            :value="item.sikapDudi ?? '—'"
                            disabled
                            class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-[11px] font-medium text-[#263238]">
                            Hard Skill / Teknis (20%)
                        </label>
                        <input
                            type="text"
                            :value="item.teknisDudi ?? '—'"
                            disabled
                            class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-[11px] font-medium text-[#263238]">
                            Keterampilan Baru (10%)
                        </label>
                        <input
                            type="text"
                            :value="item.keterampilanBaruDudi ?? '—'"
                            disabled
                            class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#263238]">
                        Referensi kehadiran (non-bobot)
                    </label>
                    <input
                        type="text"
                        :value="item.hadirSummary"
                        disabled
                        class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#607D8B]"
                    />
                </div>

                <div class="flex flex-col gap-1 pt-1">
                    <p class="text-[11px] text-[#607D8B]">
                        Total nilai terbobot (integer 0–100)
                    </p>
                    <p class="text-[14px] font-semibold text-[#263238]">
                        {{
                            previewWeighted !== null
                                ? `${previewWeighted} • seluruh komponen lengkap`
                                : "— • menunggu kelengkapan nilai"
                        }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Status kelengkapan</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{
                            filledComponentCount === 4
                                ? "Lengkap • 4 dari 4 komponen utama"
                                : `Belum lengkap • ${filledComponentCount} dari 4 komponen utama`
                        }}
                    </p>
                </div>
            </section>
        </div>

        <!-- Card Persiapan Rapat Evaluasi Kelulusan -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <div>
                <h3 class="text-[17px] font-semibold text-[#263238]">
                    Persiapan rapat evaluasi kelulusan
                </h3>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Bahan evaluasi bersama Kaprodi. Bukan pengesahan sepihak.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Berkas laporan PKL</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{
                            item.laporanUploaded
                                ? `Terunggah • ${item.laporanFile}`
                                : "Belum diunggah siswa"
                        }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Status kelulusan</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ item.statusPengesahan }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-[12px] font-medium text-[#263238]">
                    Usulan Guru / catatan rapat
                </label>
                <textarea
                    v-model="usulanGuru"
                    :disabled="isLockedAfterLulus"
                    rows="2"
                    placeholder="Tuliskan catatan atau rekomendasi rapat yudisium untuk Kaprodi..."
                    class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                />
            </div>

            <GuruInfoBanner>
                Pilihan hasil rapat: Lulus, Tidak Lulus, atau Remedial.
                Pengesahan akhir dilakukan oleh Kaprodi di halaman detail rekap.
            </GuruInfoBanner>
        </section>

        <!-- Modal Konfirmasi Nilai -->
        <GuruModal
            :show="confirmSaveModal"
            title="Simpan Nilai Guru Pembimbing?"
            :subtitle="`${item.nama} • NIS ${item.nis}`"
            max-width-class="max-w-md"
            @close="confirmSaveModal = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Pastikan nilai 9 indikator Analisis Usaha, Laporan &amp;
                Presentasi serta catatan usulan rapat evaluasi sudah benar
                sebelum disimpan.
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
