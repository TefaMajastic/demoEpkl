<script setup>
import { computed, reactive, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    initialTab: {
        type: String,
        default: "rekap", // rekap | izin
    },
    presensiItems: {
        type: Array,
        default: null,
    },
    presensiStats: {
        type: Array,
        default: null,
    },
    izinItems: {
        type: Array,
        default: null,
    },
    bimbinganStudents: {
        type: Array,
        default: null,
    },
});

const activeTab = ref(props.initialTab === "izin" ? "izin" : "rekap");
watch(
    () => props.initialTab,
    (val) => {
        activeTab.value = val === "izin" ? "izin" : "rekap";
    },
);

const selectedDate = ref("");
const selectedStudent = ref("");
const selectedCompany = ref("");
const selectedStatus = ref("");
const currentPage = ref(1);
const perPage = 6;

const toastMessage = ref("");
const toastType = ref("success");

const previewLetterModal = ref(false);
const activeLetter = ref(null);

const confirmDecisionModal = ref(false);
const pendingDecision = ref({ item: null, action: "approve" });
const rejectReason = ref("");
const processingDecision = ref(false);
const decisionError = ref("");

// Manual Alpa modal state
const todayIso = new Date().toISOString().slice(0, 10);
const manualAlpaModal = ref(false);
const manualAlpaForm = reactive({
    id_pkl: "",
    tanggal: todayIso,
    catatan: "",
});
const manualAlpaError = ref("");
const processingAlpa = ref(false);

// Cancel Manual Alpa modal state
const cancelAlpaModal = ref(false);
const targetCancelAlpa = ref(null);
const processingCancelAlpa = ref(false);

const isLiveBackend = computed(() => props.presensiItems !== null);

const presensiRows = computed(
    () => props.presensiItems ?? guruPrototypeState.presensiList,
);
const izinRows = computed(
    () => props.izinItems ?? guruPrototypeState.izinRequests,
);
const studentAssignments = computed(
    () => props.bimbinganStudents ?? [],
);

const pendingIzinCount = computed(
    () => izinRows.value.filter((i) => i.status === "Menunggu approval").length,
);

const statCards = computed(() => {
    if (props.presensiStats) return props.presensiStats;
    const countStatus = (target) =>
        presensiRows.value.filter((r) => r.status === target).length;
    return [
        { label: "Masuk", value: countStatus("Masuk") },
        { label: "Izin", value: countStatus("Izin") },
        { label: "Sakit", value: countStatus("Sakit") },
        { label: "Alpa", value: countStatus("Alpa") },
    ];
});

const studentOptions = computed(() =>
    Array.from(new Set(presensiRows.value.map((r) => r.nama))).sort(),
);
const companyOptions = computed(() =>
    Array.from(new Set(presensiRows.value.map((r) => r.perusahaan))).sort(),
);

const filteredPresensi = computed(() =>
    presensiRows.value.filter((r) => {
        const matchDate =
            !selectedDate.value ||
            r.tanggalIso === selectedDate.value ||
            r.tanggal === selectedDate.value;
        const matchStudent =
            !selectedStudent.value || r.nama === selectedStudent.value;
        const matchCompany =
            !selectedCompany.value || r.perusahaan === selectedCompany.value;
        const matchStatus =
            !selectedStatus.value || r.status === selectedStatus.value;
        return matchDate && matchStudent && matchCompany && matchStatus;
    }),
);

watch([selectedDate, selectedStudent, selectedCompany, selectedStatus], () => {
    currentPage.value = 1;
});

const pagedPresensi = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredPresensi.value.slice(start, start + perPage);
});

const openLetterPreview = (req) => {
    activeLetter.value = req;
    previewLetterModal.value = true;
};

const openDecisionModal = (req, action) => {
    pendingDecision.value = { item: req, action };
    rejectReason.value = "";
    decisionError.value = "";
    confirmDecisionModal.value = true;
};

const executeDecision = () => {
    const { item, action } = pendingDecision.value;
    if (!item) return;

    if (isLiveBackend.value && Array.isArray(item.absensiIds)) {
        processingDecision.value = true;
        decisionError.value = "";
        router.post(
            "/guru/presensi/izin/keputusan",
            {
                absensi_ids: item.absensiIds,
                decision: action === "approve" ? "approved" : "rejected",
                catatan_penolakan: rejectReason.value,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    confirmDecisionModal.value = false;
                },
                onError: (errors) => {
                    decisionError.value =
                        errors.decision ||
                        errors.catatan_penolakan ||
                        Object.values(errors)[0] ||
                        "Gagal memproses keputusan.";
                },
                onFinish: () => {
                    processingDecision.value = false;
                },
            },
        );
        return;
    }

    if (action === "approve") {
        item.status = "Disetujui";
        toastType.value = "success";
        toastMessage.value = `Pengajuan ${item.nama} berhasil disetujui. Status izin/sakit menjadi resmi.`;
    } else {
        item.status = "Ditolak";
        if (rejectReason.value.trim()) {
            item.alasan = `${item.alasan} | Ditolak Guru: ${rejectReason.value.trim()}`;
        }
        toastType.value = "error";
        toastMessage.value = `Pengajuan ${item.nama} ditolak. Status kehadiran siswa pada tanggal tersebut menjadi Alpa.`;
    }
    confirmDecisionModal.value = false;
};

const openManualAlpaModal = () => {
    manualAlpaError.value = "";
    manualAlpaForm.id_pkl = studentAssignments.value[0]?.id_pkl || "";
    manualAlpaForm.tanggal = todayIso;
    manualAlpaForm.catatan = "";
    manualAlpaModal.value = true;
};

const submitManualAlpa = () => {
    manualAlpaError.value = "";
    if (!manualAlpaForm.id_pkl) {
        manualAlpaError.value = "Pilih siswa bimbingan terlebih dahulu.";
        return;
    }
    if (!manualAlpaForm.tanggal) {
        manualAlpaError.value = "Tanggal ketidakhadiran wajib diisi.";
        return;
    }

    processingAlpa.value = true;
    router.post(
        "/guru/presensi/alpa",
        {
            id_pkl: manualAlpaForm.id_pkl,
            tanggal: manualAlpaForm.tanggal,
            catatan: manualAlpaForm.catatan,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                manualAlpaModal.value = false;
            },
            onError: (errors) => {
                manualAlpaError.value =
                    errors.tanggal ||
                    errors.id_pkl ||
                    errors.catatan ||
                    Object.values(errors)[0] ||
                    "Gagal mencatat Alpa.";
            },
            onFinish: () => {
                processingAlpa.value = false;
            },
        },
    );
};

const openCancelAlpaModal = (row) => {
    targetCancelAlpa.value = row;
    cancelAlpaModal.value = true;
};

const executeCancelAlpa = () => {
    if (!targetCancelAlpa.value) return;
    processingCancelAlpa.value = true;
    router.delete(`/guru/presensi/alpa/${targetCancelAlpa.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelAlpaModal.value = false;
            targetCancelAlpa.value = null;
        },
        onFinish: () => {
            processingCancelAlpa.value = false;
        },
    });
};
</script>

<template>
    <GuruLayout
        :title="
            activeTab === 'izin'
                ? 'Pengajuan Izin & Sakit'
                : 'Presensi & Perizinan'
        "
        description="Pantau kehadiran, tandai Alpa manual, dan tindak lanjuti pengajuan izin siswa."
        :breadcrumb="
            activeTab === 'izin'
                ? 'Pengajuan Izin & Sakit'
                : 'Presensi & Perizinan'
        "
        active-nav="presensi"
    >
        <template #headerActions>
            <button
                v-if="activeTab === 'rekap' && studentAssignments.length > 0"
                type="button"
                @click="openManualAlpaModal"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition shadow-sm self-start"
            >
                <GuruIcon name="plus" :size="15" />
                <span>Tandai Alpa</span>
            </button>
        </template>

        <template #banner>
            <GuruToast
                v-if="toastMessage"
                :type="toastType"
                :message="toastMessage"
                @close="toastMessage = ''"
            />
        </template>

        <!-- Sub-Tab Switcher -->
        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="activeTab = 'rekap'"
                class="px-4 py-2.5 rounded-[7px] text-[12px] font-medium transition border"
                :class="
                    activeTab === 'rekap'
                        ? 'bg-[#039BE5] text-white border-[#039BE5]'
                        : 'bg-white text-[#0277BD] border-[#E0E7ED] hover:bg-[#E1F5FE]'
                "
            >
                Rekap Presensi
            </button>

            <button
                type="button"
                @click="activeTab = 'izin'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[7px] text-[12px] font-medium transition border"
                :class="
                    activeTab === 'izin'
                        ? 'bg-[#039BE5] text-white border-[#039BE5]'
                        : 'bg-white text-[#0277BD] border-[#E0E7ED] hover:bg-[#E1F5FE]'
                "
            >
                <span>Pengajuan Izin & Sakit</span>
                <span
                    class="px-1.5 py-0.5 rounded-[5px] text-[10px] font-semibold"
                    :class="
                        activeTab === 'izin'
                            ? 'bg-white/20 text-white'
                            : 'bg-[#E1F5FE] text-[#0277BD]'
                    "
                >
                    {{ pendingIzinCount }}
                </span>
            </button>
        </div>

        <!-- TAB 1: REKAP PRESENSI -->
        <template v-if="activeTab === 'rekap'">
            <!-- 4 Ringkasan Presensi (tanpa status telat otomatis) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div
                    v-for="st in statCards"
                    :key="st.label"
                    class="rounded-[9px] bg-white border border-[#E0E7ED] p-4 flex flex-col gap-1.5"
                >
                    <p class="text-[24px] font-semibold text-[#263238] leading-tight">
                        {{ st.value }}
                    </p>
                    <p class="text-[11px] text-[#607D8B]">{{ st.label }}</p>
                </div>
            </div>

            <!-- Filter bar -->
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <input
                        v-model="selectedDate"
                        type="date"
                        aria-label="Filter tanggal presensi"
                        class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] px-3 py-2"
                    />
                    <button
                        v-if="selectedDate"
                        type="button"
                        @click="selectedDate = ''"
                        class="px-2.5 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[11px] text-[#607D8B] hover:bg-[#F5F8FA]"
                    >
                        Semua
                    </button>
                </div>

                <select
                    v-model="selectedStudent"
                    class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
                >
                    <option value="">Semua siswa</option>
                    <option v-for="s in studentOptions" :key="s" :value="s">
                        {{ s }}
                    </option>
                </select>

                <select
                    v-model="selectedCompany"
                    class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
                >
                    <option value="">Semua perusahaan</option>
                    <option v-for="c in companyOptions" :key="c" :value="c">
                        {{ c }}
                    </option>
                </select>

                <select
                    v-model="selectedStatus"
                    class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
                >
                    <option value="">Semua kehadiran</option>
                    <option value="Masuk">Masuk</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <!-- Table Rekap presensi siswa -->
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
            >
                <h2 class="text-[16px] font-semibold text-[#263238]">
                    Rekap presensi siswa
                </h2>

                <div
                    v-if="filteredPresensi.length === 0"
                    class="py-10 text-center text-[12px] text-[#607D8B]"
                >
                    Belum ada data presensi yang cocok dengan filter ini.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[820px]">
                        <thead>
                            <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                                <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                    No.
                                </th>
                                <th class="py-2.5 px-3 w-[190px]">Nama siswa</th>
                                <th class="py-2.5 px-3 w-[140px]">Tanggal</th>
                                <th class="py-2.5 px-3 w-[95px]">Datang</th>
                                <th class="py-2.5 px-3 w-[95px]">Pulang</th>
                                <th class="py-2.5 px-3 w-[135px]">Status</th>
                                <th class="py-2.5 px-3 rounded-r-[6px] w-[170px]">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                            <tr
                                v-for="(row, idx) in pagedPresensi"
                                :key="row.id"
                                class="hover:bg-[#F5F8FA]/60 transition"
                            >
                                <td class="py-3 px-3 text-[#263238]">
                                    {{ (currentPage - 1) * perPage + idx + 1 }}
                                </td>
                                <td class="py-3 px-3 leading-snug">
                                    <p class="font-medium text-[#263238]">
                                        {{ row.nama }}
                                    </p>
                                    <p class="text-[11px] text-[#607D8B]">
                                        {{ row.perusahaan }}
                                    </p>
                                </td>
                                <td class="py-3 px-3 text-[#263238]">
                                    {{ row.tanggal }}
                                </td>
                                <td class="py-3 px-3 text-[#263238]">
                                    {{ row.datang }}
                                </td>
                                <td class="py-3 px-3 text-[#263238]">
                                    {{ row.pulang }}
                                </td>
                                <td class="py-3 px-3">
                                    <GuruBadge :status="row.status" />
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="`/guru/presensi/${row.id}`"
                                            class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                        >
                                            Detail
                                        </Link>
                                        <button
                                            v-if="row.isManualAlpa"
                                            type="button"
                                            @click="openCancelAlpaModal(row)"
                                            class="inline-flex items-center px-2.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#D32F2F] hover:bg-[#FDEEEE] transition"
                                        >
                                            Batalkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <GuruPagination
                    v-if="filteredPresensi.length > 0"
                    v-model:current-page="currentPage"
                    :total-items="filteredPresensi.length"
                    :per-page="perPage"
                    item-label="data"
                />
            </section>

            <GuruInfoBanner>
                Jam datang dan pulang dikosongkan untuk pengajuan izin, sakit,
                dan Alpa. Pencatatan jam hadir mengikuti waktu server saat
                check-in.
            </GuruInfoBanner>
        </template>

        <!-- TAB 2: PENGAJUAN IZIN & SAKIT -->
        <template v-else>
            <GuruInfoBanner>
                Approval dilakukan manual oleh Guru Pembimbing. Jika disetujui,
                izin/sakit menjadi resmi. Jika ditolak, status menjadi Alpa dan
                siswa tetap dapat mengajukan ulang bukti baru pada tanggal tersebut.
            </GuruInfoBanner>

            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4"
            >
                <div>
                    <h2 class="text-[17px] font-semibold text-[#263238]">
                        Pengajuan perlu ditinjau
                    </h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        {{ pendingIzinCount }} pengajuan menunggu keputusan Anda.
                    </p>
                </div>

                <div
                    v-if="izinRows.length === 0"
                    class="py-8 text-center text-[12px] text-[#607D8B]"
                >
                    Belum ada pengajuan izin atau sakit dari siswa bimbingan Anda.
                </div>

                <div v-else class="flex flex-col gap-4">
                    <article
                        v-for="req in izinRows"
                        :key="req.id"
                        class="rounded-[10px] bg-[#F5F8FA] p-[18px] flex flex-col gap-3.5 border border-[#E0E7ED]/60"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3"
                        >
                            <div>
                                <h3
                                    class="text-[15px] font-semibold text-[#263238]"
                                >
                                    {{ req.nama }}
                                </h3>
                                <p class="text-[12px] text-[#607D8B] mt-0.5">
                                    {{ req.jenis }} • {{ req.rentang }}
                                    <span v-if="req.perusahaan">
                                        • {{ req.perusahaan }}
                                    </span>
                                    <span v-if="req.canManage === false && req.namaGuruPembimbing">
                                        • Pembimbing: {{ req.namaGuruPembimbing }}
                                    </span>
                                </p>
                            </div>
                            <GuruBadge :status="req.status" />
                        </div>

                        <p class="text-[12px] text-[#263238] leading-relaxed">
                            {{ req.alasan }}
                        </p>

                        <p class="text-[11px] text-[#607D8B]">
                            Jam datang: — • Jam pulang: —
                        </p>

                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <button
                                type="button"
                                @click="openLetterPreview(req)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                            >
                                <GuruIcon name="eye" :size="14" />
                                <span>{{ req.suratLabel }}</span>
                            </button>

                            <template v-if="req.status === 'Menunggu approval' && req.canManage !== false">
                                <button
                                    type="button"
                                    @click="openDecisionModal(req, 'reject')"
                                    class="px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#FDEEEE] hover:text-[#D32F2F] hover:border-[#FDEEEE] transition"
                                >
                                    Reject
                                </button>
                                <button
                                    type="button"
                                    @click="openDecisionModal(req, 'approve')"
                                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                                >
                                    Approve
                                </button>
                            </template>
                            <span
                                v-else-if="req.status === 'Menunggu approval' && req.canManage === false"
                                class="text-[11px] font-medium text-[#607D8B]"
                            >
                                Keputusan oleh Guru Pembimbing (Baca-saja)
                            </span>
                        </div>
                    </article>
                </div>
            </section>
        </template>

        <!-- Modal Pratinjau Surat -->
        <GuruModal
            :show="previewLetterModal"
            :title="activeLetter?.suratLabel || 'Pratinjau Surat'"
            :subtitle="
                activeLetter
                    ? `${activeLetter.nama} • ${activeLetter.jenis} (${activeLetter.rentang})`
                    : ''
            "
            max-width-class="max-w-2xl"
            @close="previewLetterModal = false"
        >
            <div v-if="activeLetter" class="space-y-4">
                <template v-if="activeLetter.attachments?.length">
                    <div
                        v-for="att in activeLetter.attachments"
                        :key="att.id_file"
                        class="rounded-[10px] bg-[#F5F8FA] p-4 border border-[#E0E7ED] space-y-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[12px] font-semibold text-[#263238] truncate">
                                {{ att.ori_name }}
                            </p>
                            <a
                                v-if="att.url"
                                :href="att.url"
                                target="_blank"
                                class="text-[11px] font-medium text-[#0277BD] underline shrink-0"
                            >
                                Buka di tab baru
                            </a>
                        </div>
                        <iframe
                            v-if="att.is_pdf && att.url"
                            :src="att.url"
                            class="w-full h-[380px] rounded-[6px] border border-[#E0E7ED] bg-white"
                        />
                        <img
                            v-else-if="att.url"
                            :src="att.url"
                            :alt="att.ori_name"
                            class="max-h-[420px] mx-auto rounded-[6px] border border-[#E0E7ED] bg-white object-contain"
                        />
                    </div>
                </template>
                <div
                    v-else-if="activeLetter.suratIsi"
                    class="rounded-[10px] bg-[#F5F8FA] p-4 border border-[#E0E7ED]"
                >
                    <div
                        class="rounded-[8px] bg-white border border-[#E0E7ED] p-5 space-y-3"
                    >
                        <p
                            class="text-[11px] font-semibold text-[#0277BD] uppercase tracking-wider"
                        >
                            {{ activeLetter.suratInstansi }}
                        </p>
                        <h4 class="text-[14px] font-semibold text-[#263238]">
                            {{ activeLetter.suratJudul }}
                        </h4>
                        <p class="text-[11px] text-[#607D8B]">
                            {{ activeLetter.suratNomor }}
                        </p>
                        <hr class="border-[#E0E7ED]" />
                        <p class="text-[12px] text-[#263238] leading-relaxed">
                            {{ activeLetter.suratIsi }}
                        </p>
                    </div>
                </div>
                <p v-else class="text-[12px] text-[#607D8B]">
                    Tidak ada file lampiran yang tercatat pada pengajuan ini.
                </p>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="previewLetterModal = false"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    Tutup
                </button>
            </template>
        </GuruModal>

        <!-- Modal Konfirmasi Approve / Reject Izin -->
        <GuruModal
            :show="confirmDecisionModal"
            :title="
                pendingDecision.action === 'approve'
                    ? 'Setujui Pengajuan Izin/Sakit?'
                    : 'Tolak Pengajuan Izin/Sakit?'
            "
            :subtitle="pendingDecision.item?.nama"
            max-width-class="max-w-md"
            @close="confirmDecisionModal = false"
        >
            <div class="space-y-3 text-[12px] text-[#263238]">
                <div
                    v-if="decisionError"
                    class="rounded-[7px] bg-[#FDEEEE] text-[#D32F2F] px-3 py-2 text-[11px] font-medium"
                >
                    {{ decisionError }}
                </div>
                <p v-if="pendingDecision.action === 'approve'">
                    Pengajuan
                    <strong>{{ pendingDecision.item?.jenis }}</strong> ({{
                        pendingDecision.item?.rentang
                    }}) akan disetujui dan dicatat resmi pada rekap presensi.
                </p>
                <template v-else>
                    <p>
                        Jika pengajuan ditolak, status kehadiran siswa pada
                        rentang tanggal tersebut tercatat sebagai
                        <strong class="text-[#D32F2F]">Alpa</strong> (siswa
                        dapat mengajukan ulang dengan bukti baru).
                    </p>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[11px] font-medium text-[#607D8B]">
                            Catatan penolakan (opsional — ditambahkan ke
                            keterangan absensi)
                        </label>
                        <textarea
                            v-model="rejectReason"
                            rows="3"
                            placeholder="Misal: lampiran surat belum jelas..."
                            class="w-full rounded-[7px] border border-[#E0E7ED] text-[12px] p-2.5 focus:ring-[#039BE5] focus:border-[#039BE5]"
                        />
                    </div>
                </template>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="confirmDecisionModal = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="processingDecision"
                    @click="executeDecision"
                    class="px-4 py-2 rounded-[7px] text-white text-[12px] font-medium transition disabled:opacity-50"
                    :class="
                        pendingDecision.action === 'approve'
                            ? 'bg-[#039BE5] hover:bg-[#0277BD]'
                            : 'bg-[#D32F2F] hover:bg-[#B71C1C]'
                    "
                >
                    {{
                        processingDecision
                            ? "Memproses..."
                            : pendingDecision.action === "approve"
                              ? "Ya, Approve"
                              : "Ya, Reject"
                    }}
                </button>
            </template>
        </GuruModal>

        <!-- Modal Tandai Alpa Manual -->
        <GuruModal
            :show="manualAlpaModal"
            title="Tandai Siswa Tidak Hadir (Alpa)"
            subtitle="Hanya dapat mencatat tanggal hari ini atau sebelumnya tanpa menimpa presensi aktif."
            max-width-class="max-w-md"
            @close="manualAlpaModal = false"
        >
            <div class="space-y-3.5 text-[12px] text-[#263238]">
                <div
                    v-if="manualAlpaError"
                    class="rounded-[7px] bg-[#FDEEEE] text-[#D32F2F] px-3 py-2 text-[11px] font-medium"
                >
                    {{ manualAlpaError }}
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#607D8B]">
                        Siswa bimbingan
                    </label>
                    <select
                        v-model="manualAlpaForm.id_pkl"
                        class="w-full rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] px-3 py-2.5"
                    >
                        <option
                            v-for="st in studentAssignments"
                            :key="st.id_pkl"
                            :value="st.id_pkl"
                        >
                            {{ st.nama }} ({{ st.nis }}) — {{ st.perusahaan }}
                        </option>
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#607D8B]">
                        Tanggal
                    </label>
                    <input
                        v-model="manualAlpaForm.tanggal"
                        type="date"
                        :max="todayIso"
                        class="w-full rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] px-3 py-2.5"
                    />
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] font-medium text-[#607D8B]">
                        Keterangan (opsional)
                    </label>
                    <textarea
                        v-model="manualAlpaForm.catatan"
                        rows="2"
                        placeholder="Contoh: tidak hadir tanpa kabar saat pengecekan DUDI"
                        class="w-full rounded-[7px] border border-[#E0E7ED] text-[12px] p-2.5"
                    />
                </div>
            </div>
            <template #footer>
                <button
                    type="button"
                    @click="manualAlpaModal = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="processingAlpa"
                    @click="submitManualAlpa"
                    class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50"
                >
                    {{ processingAlpa ? "Menyimpan..." : "Simpan Status Alpa" }}
                </button>
            </template>
        </GuruModal>

        <!-- Modal Batalkan Alpa Manual -->
        <GuruModal
            :show="cancelAlpaModal"
            title="Batalkan Penandaan Alpa?"
            :subtitle="targetCancelAlpa ? `${targetCancelAlpa.nama} • ${targetCancelAlpa.tanggal}` : ''"
            max-width-class="max-w-md"
            @close="cancelAlpaModal = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Catatan <strong>Alpa</strong> manual pada tanggal
                <strong>{{ targetCancelAlpa?.tanggal }}</strong> akan dihapus
                apabila sebelumnya terjadi kesalahan input. Lanjutkan?
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="cancelAlpaModal = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="processingCancelAlpa"
                    @click="executeCancelAlpa"
                    class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] disabled:opacity-50"
                >
                    {{ processingCancelAlpa ? "Menghapus..." : "Ya, Batalkan Alpa" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
