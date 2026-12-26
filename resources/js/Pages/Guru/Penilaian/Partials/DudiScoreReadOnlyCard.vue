<script setup>
defineProps({
    item: {
        type: Object,
        required: true,
    },
    previewWeighted: {
        type: Number,
        default: null,
    },
    filledComponentCount: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4">
        <div>
            <h3 class="text-[17px] font-semibold text-[#263238]">Nilai Industri (DUDI) • baca-saja</h3>
            <p class="text-[12px] text-[#607D8B] mt-0.5">
                Diinput oleh {{ item.pembimbingDudi }}, Pembimbing DUDI.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#263238]">Soft Skill / Sikap (50%)</label>
                <input
                    type="text"
                    :value="item.sikapDudi ?? '—'"
                    disabled
                    class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                />
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#263238]">Hard Skill / Teknis (20%)</label>
                <input
                    type="text"
                    :value="item.teknisDudi ?? '—'"
                    disabled
                    class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                />
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="text-[11px] font-medium text-[#263238]">Keterampilan Baru (10%)</label>
                <input
                    type="text"
                    :value="item.keterampilanBaruDudi ?? '—'"
                    disabled
                    class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-2.5 text-[12px] text-[#607D8B]"
                />
            </div>
        </div>

        <div class="flex flex-col gap-1.5">
            <label class="text-[11px] font-medium text-[#263238]">Referensi kehadiran (non-bobot)</label>
            <input
                type="text"
                :value="item.hadirSummary"
                disabled
                class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#607D8B]"
            />
        </div>

        <div class="flex flex-col gap-1 pt-1">
            <p class="text-[11px] text-[#607D8B]">Total nilai terbobot (integer 0–100)</p>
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
</template>
