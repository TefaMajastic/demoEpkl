<script setup>
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    studentId: {
        type: [Number, String],
        default: 1,
    },
    studentData: {
        type: Object,
        default: null,
    },
});

const emptyModalOpen = ref(false);
const emptyModalTopic = ref("");

const student = computed(() => {
    if (props.studentData) return props.studentData;
    const id = Number(props.studentId);
    return (
        guruPrototypeState.students.find((s) => s.id === id) ||
        guruPrototypeState.students[0]
    );
});

const isPraPklOnly = computed(() => student.value.status === "Pra-PKL");

const laporanRingkas = computed(() => {
    if (!student.value.laporanFile) return "Belum diunggah";
    return `Terunggah • ${student.value.laporanFile}`;
});

const activityLinks = computed(() => [
    {
        title: "Riwayat presensi",
        summary:
            student.value.presensiLinkSummary ??
            (isPraPklOnly.value
                ? "Belum ada presensi PKL"
                : "02 Des 2026 • Masuk • 07.55–16.05"),
        href: student.value.latestPresensiId
            ? `/guru/presensi/${student.value.latestPresensiId}`
            : null,
    },
    {
        title: "Jurnal kegiatan harian",
        summary:
            student.value.jurnalLinkSummary ??
            (isPraPklOnly.value
                ? "Belum ada jurnal PKL"
                : "27 Nov 2026 • Konfigurasi VLAN dan pengujian jaringan"),
        href: student.value.latestJurnalId
            ? `/guru/jurnal/${student.value.latestJurnalId}`
            : null,
    },
    {
        title: "Riwayat monitoring visit",
        summary:
            student.value.visitLinkSummary ??
            (isPraPklOnly.value
                ? "Belum ada visit"
                : `02 Des 2026 • ${student.value.perusahaan}`),
        href: student.value.latestVisitId
            ? `/guru/visit/${student.value.latestVisitId}`
            : null,
    },
    {
        title: "File laporan PKL",
        summary: laporanRingkas.value,
        href: student.value.latestLaporanId
            ? `/guru/laporan/${student.value.latestLaporanId}`
            : null,
    },
    {
        title: "Rekap nilai",
        summary: student.value.nilaiSummary,
        href: student.value.latestPenilaianId
            ? `/guru/penilaian/${student.value.latestPenilaianId}/edit`
            : null,
    },
]);

const openEmptyNotice = (title) => {
    emptyModalTopic.value = title;
    emptyModalOpen.value = true;
};
</script>

<template>
    <GuruLayout
        title="Detail Siswa"
        description="Kelola dan pantau siswa yang menjadi tanggung jawab Anda."
        breadcrumb="Detail Siswa"
        active-nav="siswa"
    >
        <!-- Back Button -->
        <div>
            <Link
                href="/guru/siswa"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke data siswa
            </Link>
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
                    :name="student.nama"
                    size-class="w-16 h-16 text-lg"
                />
                <div class="flex flex-col gap-1">
                    <p class="text-[18px] font-semibold text-[#263238]">
                        {{ student.nama }}
                    </p>
                    <p class="text-[12px] text-[#607D8B]">
                        NIS {{ student.nis }} • {{ student.kelas }}
                    </p>
                    <p class="text-[12px] font-medium text-[#0277BD]">
                        {{ student.perusahaan }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Dua Kolom: Informasi PKL + Ringkasan perkembangan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Informasi PKL
                </h2>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Program Keahlian</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.programLengkap }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Pembimbing DUDI</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.pembimbingDudi }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Periode PKL</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.periodeLengkap }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Alamat perusahaan</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.alamatPerusahaan }}
                    </p>
                </div>

                <div class="pt-1">
                    <GuruBadge :status="student.status" />
                </div>
            </section>

            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <h2 class="text-[17px] font-semibold text-[#263238]">
                    Ringkasan perkembangan
                </h2>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Presensi</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.presensiSummary }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Jurnal harian</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.jurnalSummary }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Monitoring visit</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.visitSummary }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Laporan PKL</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{
                            student.laporanFile
                                ? `Terunggah (${student.laporanFile})`
                                : "Belum diunggah"
                        }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="text-[11px] text-[#607D8B]">Rekap nilai</p>
                    <p class="text-[13px] font-medium text-[#263238]">
                        {{ student.nilaiSummary }}
                    </p>
                </div>
            </section>
        </div>

        <!-- Riwayat dan aktivitas siswa -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
        >
            <h2 class="text-[17px] font-semibold text-[#263238]">
                Riwayat dan aktivitas siswa
            </h2>

            <p
                v-if="isPraPklOnly"
                class="text-[13px] text-[#607D8B] py-2"
            >
                Belum ada aktivitas PKL. Siswa masih dalam tahap verifikasi
                Pra-PKL.
            </p>

            <div v-else class="divide-y divide-[#E0E7ED]">
                <div
                    v-for="row in activityLinks"
                    :key="row.title"
                    class="py-3.5 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div>
                        <p class="text-[13px] font-medium text-[#263238]">
                            {{ row.title }}
                        </p>
                        <p class="text-[11px] text-[#607D8B] mt-0.5">
                            {{ row.summary }}
                        </p>
                    </div>

                    <Link
                        v-if="row.href"
                        :href="row.href"
                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition shrink-0"
                    >
                        Lihat detail
                    </Link>
                    <button
                        v-else
                        type="button"
                        @click="openEmptyNotice(row.title)"
                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#607D8B] hover:bg-[#F5F8FA] transition shrink-0"
                    >
                        Lihat detail
                    </button>
                </div>
            </div>
        </section>

        <!-- Empty State Modal (OPEN:Data kosong) -->
        <GuruModal
            :show="emptyModalOpen"
            :title="emptyModalTopic"
            subtitle="Informasi data aktivitas siswa"
            max-width-class="max-w-md"
            @close="emptyModalOpen = false"
        >
            <p class="text-[13px] text-[#607D8B] leading-relaxed">
                Belum ada catatan
                <span class="font-medium text-[#263238]">{{
                    emptyModalTopic.toLowerCase()
                }}</span>
                yang tercatat untuk
                <span class="font-medium text-[#263238]">{{
                    student.nama
                }}</span
                >.
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="emptyModalOpen = false"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                >
                    Tutup
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
