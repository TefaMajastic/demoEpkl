<script setup>
import { computed, reactive, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import PresensiIzinTab from "./Partials/PresensiIzinTab.vue";
import PresensiModals from "./Partials/PresensiModals.vue";

const props = defineProps({
    initialTab: { type: String, default: "rekap" },
    presensiItems: { type: Array, default: null },
    presensiStats: { type: Array, default: null },
    izinItems: { type: Array, default: null },
    bimbinganStudents: { type: Array, default: null },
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

const todayIso = new Date().toISOString().slice(0, 10);
const manualAlpaModal = ref(false);
const manualAlpaForm = reactive({ id_pkl: "", tanggal: todayIso, catatan: "" });
const manualAlpaError = ref("");
const processingAlpa = ref(false);

const cancelAlpaModal = ref(false);
const targetCancelAlpa = ref(null);
const processingCancelAlpa = ref(false);

const presensiRows = computed(() => props.presensiItems ?? []);
const izinRows = computed(() => props.izinItems ?? []);
const studentAssignments = computed(() => props.bimbinganStudents ?? []);
const pendingIzinCount = computed(() => izinRows.value.filter((i) => i.status === "Menunggu approval").length);

const statCards = computed(() => {
    if (props.presensiStats) return props.presensiStats;
    const countStatus = (target) => presensiRows.value.filter((r) => r.status === target).length;
    return [
        { label: "Masuk", value: countStatus("Masuk") },
        { label: "Izin", value: countStatus("Izin") },
        { label: "Sakit", value: countStatus("Sakit") },
        { label: "Alpa", value: countStatus("Alpa") },
    ];
});

const studentOptions = computed(() => Array.from(new Set(presensiRows.value.map((r) => r.nama))).sort());
const companyOptions = computed(() => Array.from(new Set(presensiRows.value.map((r) => r.perusahaan))).sort());

const filteredPresensi = computed(() =>
    presensiRows.value.filter((r) => {
        const matchDate = !selectedDate.value || r.tanggalIso === selectedDate.value || r.tanggal === selectedDate.value;
        const matchStudent = !selectedStudent.value || r.nama === selectedStudent.value;
        const matchCompany = !selectedCompany.value || r.perusahaan === selectedCompany.value;
        const matchStatus = !selectedStatus.value || r.status === selectedStatus.value;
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
    if (!item || !Array.isArray(item.absensiIds)) return;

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
                    errors.decision || errors.catatan_penolakan || Object.values(errors)[0] || "Gagal memproses keputusan.";
            },
            onFinish: () => {
                processingDecision.value = false;
            },
        },
    );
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
                    errors.tanggal || errors.id_pkl || errors.catatan || Object.values(errors)[0] || "Gagal mencatat Alpa.";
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
        :title="activeTab === 'izin' ? 'Pengajuan Izin & Sakit' : 'Presensi & Perizinan'"
        description="Pantau kehadiran, tandai Alpa manual, dan tindak lanjuti pengajuan izin siswa."
        :breadcrumb="activeTab === 'izin' ? 'Pengajuan Izin & Sakit' : 'Presensi & Perizinan'"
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
            <GuruToast v-if="toastMessage" :type="toastType" :message="toastMessage" @close="toastMessage = ''" />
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
                <span>Pengajuan Izin &amp; Sakit</span>
                <span
                    class="px-1.5 py-0.5 rounded-[5px] text-[10px] font-semibold"
                    :class="activeTab === 'izin' ? 'bg-white/20 text-white' : 'bg-[#E1F5FE] text-[#0277BD]'"
                >
                    {{ pendingIzinCount }}
                </span>
            </button>
        </div>

        <template v-if="activeTab === 'rekap'">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div
                    v-for="st in statCards"
                    :key="st.label"
                    class="rounded-[9px] bg-white border border-[#E0E7ED] p-4 flex flex-col gap-1.5"
                >
                    <p class="text-[24px] font-semibold text-[#263238] leading-tight">{{ st.value }}</p>
                    <p class="text-[11px] text-[#607D8B]">{{ st.label }}</p>
                </div>
            </div>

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

                <select v-model="selectedStudent" class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2">
                    <option value="">Semua siswa</option>
                    <option v-for="s in studentOptions" :key="s" :value="s">{{ s }}</option>
                </select>

                <select v-model="selectedCompany" class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2">
                    <option value="">Semua perusahaan</option>
                    <option v-for="c in companyOptions" :key="c" :value="c">{{ c }}</option>
                </select>

                <select v-model="selectedStatus" class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2">
                    <option value="">Semua kehadiran</option>
                    <option value="Masuk">Masuk</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4">
                <h2 class="text-[16px] font-semibold text-[#263238]">Rekap presensi siswa</h2>

                <div v-if="filteredPresensi.length === 0" class="py-10 text-center text-[12px] text-[#607D8B]">
                    Belum ada data presensi yang cocok dengan filter ini.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[820px]">
                        <thead>
                            <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                                <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">No.</th>
                                <th class="py-2.5 px-3 w-[190px]">Nama siswa</th>
                                <th class="py-2.5 px-3 w-[140px]">Tanggal</th>
                                <th class="py-2.5 px-3 w-[95px]">Datang</th>
                                <th class="py-2.5 px-3 w-[95px]">Pulang</th>
                                <th class="py-2.5 px-3 w-[135px]">Status</th>
                                <th class="py-2.5 px-3 rounded-r-[6px] w-[170px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                            <tr v-for="(row, idx) in pagedPresensi" :key="row.id" class="hover:bg-[#F5F8FA]/60 transition">
                                <td class="py-3 px-3 text-[#263238]">{{ (currentPage - 1) * perPage + idx + 1 }}</td>
                                <td class="py-3 px-3 leading-snug">
                                    <p class="font-medium text-[#263238]">{{ row.nama }}</p>
                                    <p class="text-[11px] text-[#607D8B]">{{ row.perusahaan }}</p>
                                </td>
                                <td class="py-3 px-3 text-[#263238]">{{ row.tanggal }}</td>
                                <td class="py-3 px-3 text-[#263238]">{{ row.datang }}</td>
                                <td class="py-3 px-3 text-[#263238]">{{ row.pulang }}</td>
                                <td class="py-3 px-3"><GuruBadge :status="row.status" /></td>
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
                dan Alpa. Pencatatan jam hadir mengikuti waktu server saat check-in.
            </GuruInfoBanner>
        </template>

        <PresensiIzinTab
            v-else
            :izin-rows="izinRows"
            :pending-izin-count="pendingIzinCount"
            @open-letter="openLetterPreview"
            @open-decision="openDecisionModal"
        />

        <PresensiModals
            v-model:preview-letter-modal="previewLetterModal"
            v-model:confirm-decision-modal="confirmDecisionModal"
            v-model:reject-reason="rejectReason"
            v-model:manual-alpa-modal="manualAlpaModal"
            v-model:cancel-alpa-modal="cancelAlpaModal"
            :active-letter="activeLetter"
            :pending-decision="pendingDecision"
            :processing-decision="processingDecision"
            :decision-error="decisionError"
            :manual-alpa-form="manualAlpaForm"
            :manual-alpa-error="manualAlpaError"
            :processing-alpa="processingAlpa"
            :student-assignments="studentAssignments"
            :today-iso="todayIso"
            :target-cancel-alpa="targetCancelAlpa"
            :processing-cancel-alpa="processingCancelAlpa"
            @execute-decision="executeDecision"
            @submit-manual-alpa="submitManualAlpa"
            @execute-cancel-alpa="executeCancelAlpa"
        />
    </GuruLayout>
</template>
