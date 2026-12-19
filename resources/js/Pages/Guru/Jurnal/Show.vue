<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    jurnalId: {
        type: [Number, String],
        default: 1,
    },
    jurnalData: {
        type: Object,
        default: null,
    },
});

const jurnal = computed(() => {
    if (props.jurnalData) return props.jurnalData;
    const id = Number(props.jurnalId);
    return (
        guruPrototypeState.jurnalList.find((j) => j.id === id) ||
        guruPrototypeState.jurnalList[0]
    );
});
</script>

<template>
    <GuruLayout
        title="Detail Jurnal"
        description="Pantau catatan kegiatan siswa selama menjalani PKL."
        breadcrumb="Detail Jurnal"
        active-nav="jurnal"
    >
        <div>
            <Link
                href="/guru/jurnal"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke jurnal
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
                <GuruAvatar :name="jurnal.nama" size-class="w-16 h-16 text-lg" />
                <div class="flex flex-col gap-1">
                    <p class="text-[18px] font-semibold text-[#263238]">
                        {{ jurnal.nama }}
                    </p>
                    <p class="text-[12px] text-[#607D8B]">
                        NIS {{ jurnal.nis }} • {{ jurnal.kelas }}
                    </p>
                    <p class="text-[12px] font-medium text-[#0277BD]">
                        {{ jurnal.perusahaan }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Detail Jurnal Kegiatan -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Jurnal kegiatan • {{ jurnal.tanggalLengkap }}
                </h2>
                <GuruBadge
                    :status="
                        jurnal.statusEdit === 'Telah Diedit'
                            ? 'Telah Diedit • indikator permanen'
                            : 'Belum Diedit'
                    "
                    :tone="jurnal.statusEdit === 'Telah Diedit' ? 'blue' : 'amber'"
                />
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">Uraian pekerjaan</p>
                <p class="text-[13px] font-medium text-[#263238] leading-relaxed">
                    {{ jurnal.uraianLengkap }}
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="text-[11px] text-[#607D8B]">Keterangan tambahan</p>
                <p class="text-[13px] font-medium text-[#263238]">
                    {{ jurnal.keterangan }}
                </p>
            </div>

            <div class="flex flex-col gap-2">
                <p class="text-[11px] text-[#607D8B]">
                    Paraf Pembimbing DUDI
                </p>
                <div class="flex flex-wrap items-center gap-2.5">
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ jurnal.pembimbingDudi }}
                    </p>
                    <GuruBadge :status="jurnal.parafDudi" />
                </div>

                <div
                    v-if="
                        (jurnal.parafDudi === 'Sudah Diparaf' ||
                            jurnal.parafDudi === 'Terverifikasi') &&
                        jurnal.parafImageUrl
                    "
                    class="mt-1 rounded-[8px] border border-[#E0E7ED] bg-[#F5F8FA] p-4 max-w-xs flex flex-col items-center gap-2"
                >
                    <img
                        :src="jurnal.parafImageUrl"
                        alt="Tanda tangan digital Pembimbing DUDI"
                        class="h-16 object-contain"
                    />
                    <span class="text-[10px] text-[#607D8B]">
                        Arsip paraf PNG • {{ jurnal.pembimbingDudi }}
                    </span>
                </div>
                <div
                    v-else-if="
                        jurnal.parafDudi === 'Sudah Diparaf' ||
                        jurnal.parafDudi === 'Terverifikasi'
                    "
                    class="mt-1 rounded-[8px] border border-dashed border-[#E0E7ED] bg-[#F5F8FA] px-4 py-3 text-[11px] text-[#607D8B] max-w-md"
                >
                    Status terverifikasi tercatat, arsip file gambar PNG paraf
                    DUDI belum tersedia.
                </div>
                <div
                    v-else
                    class="mt-1 rounded-[8px] border border-dashed border-[#E0E7ED] bg-[#F5F8FA] px-4 py-3 text-[11px] text-[#607D8B] max-w-md"
                >
                    Belum ada file paraf digital PNG dari Pembimbing DUDI melalui Portal DUDI.
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Waktu pembuatan</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ jurnal.createdAt }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Terakhir diperbarui</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ jurnal.updatedAt }}
                    </p>
                </div>
            </div>
        </section>

        <GuruInfoBanner>
            Baca-saja. Guru tidak dapat mengubah atau menghapus jurnal. Tanggal
            jurnal serta paraf asli Pembimbing DUDI tetap dipertahankan.
        </GuruInfoBanner>
    </GuruLayout>
</template>
