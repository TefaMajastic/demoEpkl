<script setup>
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    laporanId: {
        type: [Number, String],
        default: 1,
    },
    laporanData: {
        type: Object,
        default: null,
    },
});

const pdfModalOpen = ref(false);
const downloadToast = ref("");

const laporan = computed(() => {
    if (props.laporanData) return props.laporanData;
    const id = Number(props.laporanId);
    return (
        guruPrototypeState.laporanList.find((l) => l.id === id) ||
        guruPrototypeState.laporanList[0]
    );
});

const isLiveMode = computed(() => Boolean(props.laporanData));

const assessmentHref = computed(() => {
    if (isLiveMode.value) {
        return `/guru/penilaian/${laporan.value.id}/edit`;
    }
    const matched = guruPrototypeState.penilaianList.find(
        (p) => p.nis === laporan.value.nis,
    );
    return matched ? `/guru/penilaian/${matched.id}/edit` : "/guru/penilaian";
});

const triggerMockDownload = () => {
    if (!laporan.value.fileName) return;
    if (laporan.value.downloadUrl) {
        window.location.href = laporan.value.downloadUrl;
        return;
    }
    downloadToast.value = `Mengunduh berkas aktif "${laporan.value.fileName}" (${laporan.value.fileSize}).`;
};
</script>

<template>
    <GuruLayout
        title="Detail Laporan"
        description="Periksa berkas PDF aktif siswa sebelum memberikan nilai laporan."
        breadcrumb="Detail Laporan"
        active-nav="laporan"
    >
        <template #banner>
            <GuruToast
                v-if="downloadToast"
                type="info"
                :message="downloadToast"
                @close="downloadToast = ''"
            />
        </template>

        <div>
            <Link
                href="/guru/laporan"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke daftar laporan
            </Link>
        </div>

        <!-- Ringkasan Siswa & Status Berkas -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-2"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold text-[#263238]">
                        {{ laporan.nama }} • NIS {{ laporan.nis }}
                    </h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        {{ laporan.perusahaan }} • {{ laporan.kelas }}
                    </p>
                </div>
                <GuruBadge :status="laporan.statusUpload" />
            </div>
        </section>

        <!-- Dua Kolom: Pratinjau PDF + Informasi Berkas Aktif -->
        <div class="grid grid-cols-1 lg:grid-cols-[1fr_330px] gap-6 items-start">
            <!-- Pratinjau laporan PDF -->
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <div>
                    <h3 class="text-[17px] font-semibold text-[#263238]">
                        Pratinjau laporan PDF
                    </h3>
                    <p
                        v-if="laporan.fileName"
                        class="text-[12px] text-[#607D8B] mt-0.5"
                    >
                        {{ laporan.fileName }} • {{ laporan.fileSize }} • format
                        dan ukuran valid
                    </p>
                    <p v-else class="text-[12px] text-[#607D8B] mt-0.5">
                        Siswa belum mengunggah file laporan PDF.
                    </p>
                </div>

                <template v-if="laporan.fileName">
                    <div
                        v-if="laporan.previewUrl"
                        class="rounded-[8px] bg-[#F5F8FA] border border-[#E0E7ED] overflow-hidden"
                    >
                        <iframe
                            :src="laporan.previewUrl"
                            title="Pratinjau PDF Laporan PKL"
                            class="w-full h-[480px] bg-white"
                        />
                    </div>
                    <div
                        v-else
                        class="rounded-[8px] bg-[#F5F8FA] p-6 flex flex-col gap-4"
                    >
                        <div
                            class="rounded-[6px] bg-white border border-[#E0E7ED] p-7 sm:p-9 flex flex-col gap-5"
                        >
                            <p class="text-[13px] font-semibold text-[#263238]">
                                LAPORAN PRAKTIK KERJA LAPANGAN
                            </p>
                            <p
                                class="text-[16px] sm:text-[18px] font-semibold text-[#0277BD] break-all leading-snug"
                            >
                                {{ laporan.fileName }}
                            </p>
                            <p class="text-[13px] font-medium text-[#263238] uppercase">
                                {{ laporan.perusahaan }}
                            </p>
                            <div class="text-[12px] text-[#607D8B] space-y-0.5">
                                <p>Disusun oleh:</p>
                                <p class="font-medium text-[#263238]">
                                    {{ laporan.nama }}
                                </p>
                                <p>NIS {{ laporan.nis }}</p>
                                <p>{{ laporan.kelas }}</p>
                            </div>
                            <div class="pt-4 border-t border-[#E0E7ED]">
                                <p
                                    class="text-[12px] font-semibold text-[#263238]"
                                >
                                    SMK NEGERI 1 MAJALENGKA
                                </p>
                                <p
                                    class="text-[12px] font-semibold text-[#263238]"
                                >
                                    TAHUN AKADEMIK 2026/2027
                                </p>
                                <p class="text-[9px] text-[#607D8B] mt-2">
                                    DOKUMEN CONTOH • DATA DUMMY
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="pdfModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                        >
                            <GuruIcon name="eye" :size="15" />
                            <span>Buka pratinjau lengkap</span>
                        </button>

                        <a
                            v-if="laporan.downloadUrl"
                            :href="laporan.downloadUrl"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                        >
                            <GuruIcon name="download" :size="15" />
                            <span>Unduh PDF</span>
                        </a>
                        <button
                            v-else
                            type="button"
                            @click="triggerMockDownload"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                        >
                            <GuruIcon name="download" :size="15" />
                            <span>Unduh PDF</span>
                        </button>
                    </div>
                </template>

                <div
                    v-else
                    class="rounded-[8px] bg-[#F5F8FA] border border-[#E0E7ED] p-8 text-center text-[12px] text-[#607D8B]"
                >
                    Belum ada file PDF laporan yang dapat ditampilkan. Nilai
                    Laporan PKL tetap terkunci hingga siswa mengunggah berkas.
                </div>
            </section>

            <!-- Sidebar Informasi Berkas Aktif -->
            <div class="flex flex-col gap-5">
                <section
                    class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
                >
                    <h3 class="text-[17px] font-semibold text-[#263238]">
                        Informasi berkas aktif
                    </h3>

                    <div class="flex flex-col gap-1">
                        <p class="text-[11px] text-[#607D8B]">Status berkas</p>
                        <p class="text-[13px] font-medium text-[#263238]">
                            {{ laporan.statusUpload }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <p class="text-[11px] text-[#607D8B]">Nama file</p>
                        <p class="text-[13px] font-medium text-[#263238] break-all">
                            {{ laporan.fileName || "—" }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <p class="text-[11px] text-[#607D8B]">Waktu unggah</p>
                        <p class="text-[13px] font-medium text-[#263238]">
                            {{ laporan.waktuUpload }}
                        </p>
                    </div>

                    <div
                        v-if="laporan.teleponSiswa && laporan.teleponSiswa !== '-'"
                        class="flex flex-col gap-1"
                    >
                        <p class="text-[11px] text-[#607D8B]">
                            Kontak siswa (WhatsApp revisi)
                        </p>
                        <p class="text-[13px] font-medium text-[#263238]">
                            {{ laporan.teleponSiswa }}
                        </p>
                    </div>

                    <GuruInfoBanner>
                        Ketentuan PDF: maksimal 10 MB. File baru yang diunggah
                        siswa langsung menggantikan file lama di server; catatan
                        revisi disampaikan langsung oleh guru pembimbing.
                    </GuruInfoBanner>
                </section>

                <section
                    v-if="laporan.statusUpload === 'Terunggah'"
                    class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-3"
                >
                    <h3 class="text-[16px] font-semibold text-[#263238]">
                        Tindak lanjut penilaian
                    </h3>
                    <p class="text-[12px] text-[#607D8B] leading-relaxed">
                        Karena file laporan PDF sudah tersedia, komponen Nilai
                        Laporan &amp; Presentasi siswa dapat langsung dinilai.
                    </p>
                    <Link
                        :href="assessmentHref"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                    >
                        Buka Input Nilai Laporan →
                    </Link>
                </section>
            </div>
        </div>

        <!-- Modal Pratinjau PDF Lengkap (OPEN:PDF) -->
        <GuruModal
            :show="pdfModalOpen"
            :title="laporan.fileName || 'Pratinjau PDF'"
            :subtitle="`${laporan.nama} • ${laporan.perusahaan}`"
            max-width-class="max-w-4xl"
            @close="pdfModalOpen = false"
        >
            <div
                v-if="laporan.previewUrl"
                class="rounded-[8px] border border-[#E0E7ED] overflow-hidden bg-[#F5F8FA]"
            >
                <iframe
                    :src="laporan.previewUrl"
                    title="Pratinjau Lengkap PDF Laporan PKL"
                    class="w-full h-[70vh] bg-white"
                />
            </div>
            <div
                v-else
                class="rounded-[10px] bg-[#F5F8FA] p-5 border border-[#E0E7ED] space-y-4"
            >
                <div class="bg-white rounded-[8px] border border-[#E0E7ED] p-6 space-y-4">
                    <div class="flex items-center justify-between text-[11px] text-[#607D8B]">
                        <span>Pratinjau Dokumen PDF (MinIO/S3 Viewer)</span>
                        <span>{{ laporan.fileSize }}</span>
                    </div>
                    <h4 class="text-[15px] font-semibold text-[#0277BD] break-all">
                        {{ laporan.fileName }}
                    </h4>
                    <div class="space-y-2 text-[12px] text-[#263238] leading-relaxed">
                        <p>
                            <strong>BAB I PENDAHULUAN:</strong> Latar belakang,
                            tujuan pelaksanaan PKL, serta profil singkat
                            {{ laporan.perusahaan }}.
                        </p>
                        <p>
                            <strong>BAB II PROSES PELAKSANAAN:</strong>
                            Rincian waktu, alat kerja, diagram jaringan/instalasi,
                            penerapan K3LH, serta hasil implementasi lapangan.
                        </p>
                        <p>
                            <strong>BAB III TEMUAN &amp; ANALISIS USAHA:</strong>
                            Analisis keterlaksanaan kompetensi, manfaat, dan
                            peluang kewirausahaan mandiri di bidang TKJ.
                        </p>
                        <p>
                            <strong>BAB IV PENUTUP:</strong> Kesimpulan kegiatan
                            serta saran pengembangan untuk sekolah dan mitra DUDI.
                        </p>
                    </div>
                </div>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="pdfModalOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Tutup
                </button>
                <a
                    v-if="laporan.downloadUrl"
                    :href="laporan.downloadUrl"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    Unduh PDF
                </a>
                <button
                    v-else
                    type="button"
                    @click="triggerMockDownload"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    Unduh PDF
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
