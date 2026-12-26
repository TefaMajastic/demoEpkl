<script setup>
import { computed, reactive, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";

const props = defineProps({
    student: { type: Object, required: true },
    sikapIndicators: { type: Array, default: () => [] },
    teknisIndicators: { type: Array, default: () => [] },
    ketBaruIndicators: { type: Array, default: () => [] },
    sinkronisasiCp: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
});

const saving = ref(false);
const errorMsg = ref("");

const sikapRows = reactive(props.sikapIndicators.map((i) => ({ ...i })));
const teknisRows = reactive(props.teknisIndicators.map((i) => ({ ...i })));
const ketBaruRows = reactive(props.ketBaruIndicators.map((i) => ({ ...i })));

const avgOf = (arr) => {
    const nums = arr.map((r) => Number(r.nilai)).filter((n) => !Number.isNaN(n) && rIsFilled(arr, n));
    if (!nums.length) return "—";
    return Math.round(nums.reduce((a, b) => a + b, 0) / nums.length);
};

const rIsFilled = () => true;
const calcAvg = (arr) => {
    const filled = arr.filter((r) => r.nilai !== "" && r.nilai !== null && !Number.isNaN(Number(r.nilai)));
    if (!filled.length) return "—";
    return Math.round(filled.reduce((sum, r) => sum + Number(r.nilai), 0) / filled.length);
};

const sikapAvg = computed(() => calcAvg(sikapRows));
const teknisAvg = computed(() => calcAvg(teknisRows));
const ketBaruAvg = computed(() => calcAvg(ketBaruRows));

const isScoreOutOfRange = (val) => {
    if (val === "" || val === null || val === undefined) return false;
    const n = Number(val);
    return Number.isNaN(n) || !Number.isInteger(n) || n < 0 || n > 100;
};

const submit = () => {
    errorMsg.value = "";
    const filled = [...sikapRows, ...teknisRows, ...ketBaruRows].filter(
        (r) => r.nilai !== "" && r.nilai !== null && r.nilai !== undefined,
    );

    const invalidRow = filled.find((r) => isScoreOutOfRange(r.nilai));
    if (invalidRow) {
        errorMsg.value = `Nilai untuk "${invalidRow.nama_indikator}" (${invalidRow.nilai}) tidak valid. Masukkan bilangan bulat antara 0 sampai 100.`;
        return;
    }

    const allItems = filled.map((r) => ({
        id_indikator: r.id_indikator,
        nilai: Number(r.nilai),
        catatan: r.catatan || null,
    }));

    if (allItems.length === 0) {
        errorMsg.value = "Isi minimal satu nilai angka (0–100) sebelum menyimpan.";
        return;
    }

    router.post(
        `/dudi/penilaian/${props.student.id_pkl}`,
        { items: allItems },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan penilaian.";
            },
        },
    );
};
</script>

<template>
    <DudiLayout
        :title="`Penilaian — ${student.nama_siswa}`"
        :description="`${student.nis} • ${student.kelas} • ${student.jurusan}`"
        breadcrumb="Penilaian / Input"
        active-nav="penilaian"
    >
        <div>
            <Link href="/dudi/penilaian" class="inline-flex items-center px-3.5 py-2 rounded-[8px] border border-[#CFD8DC] bg-white text-[12px] font-semibold text-[#0277BD] hover:bg-[#E1F5FE]">
                ← Kembali ke Daftar Siswa
            </Link>
        </div>

        <GuruInfoBanner v-if="summary.is_locked">
            <strong>Penilaian Terkunci:</strong> Siswa ini telah disahkan <strong>Lulus</strong> oleh Kaprodi. Nilai ditampilkan baca-saja.
        </GuruInfoBanner>

        <div v-if="errorMsg" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-[12px] text-[#B91C1C]">
            {{ errorMsg }}
        </div>

        <!-- Sinkronisasi CP Siswa (Read-Only Reference) -->
        <section v-if="sinkronisasiCp.length > 0" class="rounded-[12px] bg-[#F8FAFC] border border-[#E0E7ED] p-5 flex flex-col gap-3">
            <h2 class="text-[14px] font-bold text-[#263238]">Catatan Pekerjaan Siswa (Sinkronisasi CP — Referensi)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-[12px]">
                <div v-for="cp in sinkronisasiCp" :key="cp.id_indikator" class="rounded-[8px] bg-white border border-[#E0E7ED] p-3">
                    <p class="font-semibold text-[#0277BD]">{{ cp.nama_indikator }}</p>
                    <p class="text-[#455A64] mt-1 whitespace-pre-line">{{ cp.catatan || "Belum diisi siswa." }}</p>
                </div>
            </div>
        </section>

        <!-- 1. Aspek Non-Teknis / Sikap (50%) -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[16px] font-bold text-[#263238]">1. Aspek Non-Teknis / Sikap (Bobot 50%)</h2>
                    <p class="text-[12px] text-[#607D8B]">Skala nilai angka 0 – 100 (KKM 75).</p>
                </div>
                <span class="px-3 py-1.5 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] text-[13px] font-bold">
                    Rata-rata: {{ sikapAvg }}
                </span>
            </div>
            <div class="divide-y divide-[#EEF2F5]">
                <div v-for="row in sikapRows" :key="row.id_indikator" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <label class="text-[13px] font-medium text-[#263238]">{{ row.nama_indikator }}</label>
                    <input
                        v-model="row.nilai"
                        type="number"
                        min="0"
                        max="100"
                        :disabled="summary.is_locked"
                        placeholder="0 - 100"
                        class="w-28 h-10 px-3 text-center font-bold rounded-[8px] border text-[14px] disabled:bg-[#F1F5F9]"
                        :class="isScoreOutOfRange(row.nilai) ? 'border-[#C62828] bg-[#FEF2F2] text-[#B91C1C]' : 'border-[#CFD8DC]'"
                    />
                </div>
            </div>
        </section>

        <!-- 2. Aspek Teknis / Keterampilan (20%) -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[16px] font-bold text-[#263238]">2. Aspek Teknis / Keterampilan (Bobot 20%)</h2>
                    <p class="text-[12px] text-[#607D8B]">Penilaian kompetensi teknis sesuai pekerjaan di perusahaan.</p>
                </div>
                <span class="px-3 py-1.5 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] text-[13px] font-bold">
                    Rata-rata: {{ teknisAvg }}
                </span>
            </div>
            <div class="divide-y divide-[#EEF2F5]">
                <div v-for="row in teknisRows" :key="row.id_indikator" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <label class="text-[13px] font-medium text-[#263238]">{{ row.nama_indikator }}</label>
                    <input
                        v-model="row.nilai"
                        type="number"
                        min="0"
                        max="100"
                        :disabled="summary.is_locked"
                        placeholder="0 - 100"
                        class="w-28 h-10 px-3 text-center font-bold rounded-[8px] border text-[14px] disabled:bg-[#F1F5F9]"
                        :class="isScoreOutOfRange(row.nilai) ? 'border-[#C62828] bg-[#FEF2F2] text-[#B91C1C]' : 'border-[#CFD8DC]'"
                    />
                </div>
            </div>
        </section>

        <!-- 3. Keterampilan Baru DUDI (10%) -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[16px] font-bold text-[#263238]">3. Keterampilan Baru di Industri (Bobot 10%)</h2>
                    <p class="text-[12px] text-[#607D8B]">Kompetensi tambahan baru yang diperoleh siswa di perusahaan Anda.</p>
                </div>
                <span class="px-3 py-1.5 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] text-[13px] font-bold">
                    Nilai: {{ ketBaruAvg }}
                </span>
            </div>
            <div v-for="row in ketBaruRows" :key="row.id_indikator" class="flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <label class="text-[13px] font-medium text-[#263238]">{{ row.nama_indikator }}</label>
                    <input
                        v-model="row.nilai"
                        type="number"
                        min="0"
                        max="100"
                        :disabled="summary.is_locked"
                        placeholder="0 - 100"
                        class="w-28 h-10 px-3 text-center font-bold rounded-[8px] border text-[14px] disabled:bg-[#F1F5F9]"
                        :class="isScoreOutOfRange(row.nilai) ? 'border-[#C62828] bg-[#FEF2F2] text-[#B91C1C]' : 'border-[#CFD8DC]'"
                    />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#455A64] mb-1">Nama / Deskripsi Keterampilan Baru (Opsional)</label>
                    <input
                        v-model="row.catatan"
                        type="text"
                        :disabled="summary.is_locked"
                        placeholder="Contoh: Deployment Docker, Laravel Inertia, Figma Prototyping..."
                        class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] text-[13px] disabled:bg-[#F1F5F9]"
                    />
                </div>
            </div>
        </section>

        <div v-if="!summary.is_locked" class="flex justify-end">
            <button
                type="button"
                :disabled="saving"
                @click="submit"
                class="px-6 py-3 rounded-[10px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[14px] font-bold shadow-xs transition disabled:opacity-50"
            >
                {{ saving ? "Menyimpan Nilai..." : "Simpan Semua Nilai Industri" }}
            </button>
        </div>
    </DudiLayout>
</template>
