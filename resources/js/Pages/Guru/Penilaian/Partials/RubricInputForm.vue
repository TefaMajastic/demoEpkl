<script setup>
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

defineProps({
    rubricForm: {
        type: Object,
        required: true,
    },
    analisisField: {
        type: Object,
        required: true,
    },
    laporanFields: {
        type: Array,
        required: true,
    },
    presentasiFields: {
        type: Array,
        required: true,
    },
    previewRubricSummary: {
        type: Object,
        required: true,
    },
    validationError: {
        type: String,
        default: "",
    },
    isLaporanLocked: Boolean,
    isLockedAfterLulus: Boolean,
    isFormDisabled: Boolean,
    isRemedial: Boolean,
    saving: Boolean,
});

const emit = defineEmits(["submit"]);
</script>

<template>
    <form
        @submit.prevent="emit('submit')"
        class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-5"
    >
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-[17px] font-semibold text-[#263238]">
                    Analisis Usaha, Laporan &amp; Presentasi (20%)
                </h3>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    Mengikuti panduan blangko resmi SMKN 1 Majalengka • KKM 75
                </p>
            </div>
            <GuruBadge
                v-if="previewRubricSummary.overallAverage !== null"
                :status="
                    previewRubricSummary.overallAverage >= 75
                        ? `Rata-rata ${previewRubricSummary.overallAverage} • Kompeten`
                        : `Rata-rata ${previewRubricSummary.overallAverage} • Belum Kompeten`
                "
                :tone="previewRubricSummary.overallAverage >= 75 ? 'green' : 'red'"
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
            <!-- Kelompok 0: Analisis Usaha Mandiri -->
            <div class="space-y-2 rounded-[9px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]/70">
                <p class="text-[12px] font-semibold text-[#263238]">0. Analisis Usaha Mandiri</p>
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

            <!-- Kelompok 1 & 2: Laporan PKL dan Presentasi -->
            <div
                v-for="group in [
                    {
                        title: '1. Laporan PKL',
                        avg: previewRubricSummary.laporanAvg,
                        fields: laporanFields,
                    },
                    {
                        title: '2. Presentasi',
                        avg: previewRubricSummary.presentasiAvg,
                        fields: presentasiFields,
                    },
                ]"
                :key="group.title"
                class="space-y-3 rounded-[9px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]/70"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[12px] font-semibold text-[#263238]">{{ group.title }}</p>
                    <span class="text-[11px] font-medium text-[#0277BD]">
                        Rata-rata: {{ group.avg ?? "—" }}
                    </span>
                </div>

                <div v-for="field in group.fields" :key="field.key" class="flex flex-col gap-1">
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
</template>
