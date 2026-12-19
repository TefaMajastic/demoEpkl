<script setup>
import { computed, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    visitId: {
        type: [Number, String],
        default: 1,
    },
    saved: {
        type: Boolean,
        default: false,
    },
    visitData: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const showSavedToast = ref(
    props.saved || Boolean(page.props.flash?.success),
);

const visit = computed(() => {
    if (props.visitData) return props.visitData;
    const id = Number(props.visitId);
    return (
        guruPrototypeState.visitList.find((v) => v.id === id) ||
        guruPrototypeState.visitList[0]
    );
});
</script>

<template>
    <GuruLayout
        title="Detail Monitoring Visit"
        description="Catat kunjungan lapangan dan perkembangan siswa di industri."
        breadcrumb="Detail Monitoring Visit"
        active-nav="visit"
    >
        <template #banner>
            <GuruToast
                v-if="showSavedToast"
                type="success"
                message="Data kunjungan berhasil disimpan. Tanggal dan catatan tidak dapat diubah."
                @close="showSavedToast = false"
            />
        </template>

        <div>
            <Link
                href="/guru/visit"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke monitoring
            </Link>
        </div>

        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-[18px]"
        >
            <div>
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Kunjungan • {{ visit.perusahaan }}
                </h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    {{ visit.tanggalLengkap }} • catatan tersimpan
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">Guru Pembimbing</p>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ visit.guru }}
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">
                    Siswa bimbingan di perusahaan
                </p>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ visit.siswaDisplay }}
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">Tanggal visit</p>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ visit.tanggalLengkap }} • tanggal server, terkunci
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">
                    Catatan evaluasi lapangan
                </p>
                <p class="text-[13px] font-medium text-[#263238] leading-relaxed">
                    {{ visit.catatanLengkap }}
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">Paraf Guru</p>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ visit.parafDetail }}
                </p>
            </div>

            <GuruInfoBanner>
                Baca-saja. Kunjungan yang telah tersimpan tidak dapat diedit
                atau dihapus. Siswa di perusahaan terkait juga hanya dapat
                membaca catatan ini.
            </GuruInfoBanner>
        </section>
    </GuruLayout>
</template>
