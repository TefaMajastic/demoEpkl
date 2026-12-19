<script setup>
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    jurnalItems: {
        type: Array,
        default: null,
    },
    studentSchedules: {
        type: Array,
        default: null,
    },
    todayIso: {
        type: String,
        default: null,
    },
});

const MONTH_SHORT_ID = [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "Mei",
    "Jun",
    "Jul",
    "Agu",
    "Sep",
    "Okt",
    "Nov",
    "Des",
];

const WEEKDAY_SHORT_ID = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

const selectedWeek = ref("");
const selectedStudent = ref("");
const selectedCompany = ref("");
const selectedParaf = ref("");
const currentPage = ref(1);
const perPage = 6;
const printModalOpen = ref(false);
const printStudentId = ref(null);
const printWeekKey = ref("");

const isLiveMode = computed(() => props.jurnalItems !== null);

const sourceRows = computed(
    () => props.jurnalItems ?? guruPrototypeState.jurnalList,
);

const weekOptions = computed(() => {
    const keys = new Set(
        sourceRows.value.map((j) => j.minggu).filter(Boolean),
    );
    return Array.from(keys).sort((a, b) => {
        const na = Number(String(a).replace(/\D/g, "")) || 0;
        const nb = Number(String(b).replace(/\D/g, "")) || 0;
        return na - nb;
    });
});

const studentOptions = computed(() => {
    if (isLiveMode.value && props.studentSchedules?.length) {
        return Array.from(
            new Set(props.studentSchedules.map((s) => s.nama)),
        ).sort();
    }
    return Array.from(new Set(sourceRows.value.map((j) => j.nama))).sort();
});

const companyOptions = computed(() => {
    if (isLiveMode.value && props.studentSchedules?.length) {
        return Array.from(
            new Set(props.studentSchedules.map((s) => s.perusahaan)),
        ).sort();
    }
    return Array.from(new Set(sourceRows.value.map((j) => j.perusahaan))).sort();
});

const filteredRows = computed(() =>
    sourceRows.value.filter((j) => {
        const matchW = !selectedWeek.value || j.minggu === selectedWeek.value;
        const matchS = !selectedStudent.value || j.nama === selectedStudent.value;
        const matchC =
            !selectedCompany.value || j.perusahaan === selectedCompany.value;
        const matchP = !selectedParaf.value || j.parafDudi === selectedParaf.value;
        return matchW && matchS && matchC && matchP;
    }),
);

watch([selectedWeek, selectedStudent, selectedCompany, selectedParaf], () => {
    currentPage.value = 1;
});

const pagedRows = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredRows.value.slice(start, start + perPage);
});

const selectedPrintStudent = computed(() => {
    if (!isLiveMode.value || !props.studentSchedules?.length) return null;
    return (
        props.studentSchedules.find(
            (s) => Number(s.id_pkl) === Number(printStudentId.value),
        ) ?? props.studentSchedules[0]
    );
});

const printWeekChoices = computed(() => {
    return selectedPrintStudent.value?.weeks ?? [];
});

const activePrintWeekMeta = computed(() => {
    const weeks = printWeekChoices.value;
    if (!weeks.length) return null;
    return (
        weeks.find((w) => w.key === printWeekKey.value) ??
        weeks.find((w) => w.key === selectedPrintStudent.value?.currentWeekKey) ??
        weeks[0]
    );
});

const openPrintModal = () => {
    if (isLiveMode.value && props.studentSchedules?.length) {
        const matchedStudent = selectedStudent.value
            ? props.studentSchedules.find((s) => s.nama === selectedStudent.value)
            : null;
        const fallbackStudent =
            matchedStudent ??
            props.studentSchedules.find((s) =>
                sourceRows.value.some((j) => j.id_pkl === s.id_pkl),
            ) ??
            props.studentSchedules[0];

        printStudentId.value = fallbackStudent.id_pkl;

        if (selectedWeek.value) {
            printWeekKey.value = selectedWeek.value;
        } else {
            const firstEntry = sourceRows.value.find(
                (j) => j.id_pkl === fallbackStudent.id_pkl,
            );
            printWeekKey.value =
                firstEntry?.minggu ?? fallbackStudent.currentWeekKey ?? "Minggu 1";
        }
    }
    printModalOpen.value = true;
};

watch(printStudentId, () => {
    if (!selectedPrintStudent.value) return;
    const validWeek = selectedPrintStudent.value.weeks?.some(
        (w) => w.key === printWeekKey.value,
    );
    if (!validWeek) {
        const firstEntry = sourceRows.value.find(
            (j) => j.id_pkl === selectedPrintStudent.value.id_pkl,
        );
        printWeekKey.value =
            firstEntry?.minggu ??
            selectedPrintStudent.value.currentWeekKey ??
            selectedPrintStudent.value.weeks?.[0]?.key ??
            "Minggu 1";
    }
});

const parseIsoUtc = (iso) => {
    const [y, m, d] = String(iso).split("-").map(Number);
    return new Date(Date.UTC(y, (m || 1) - 1, d || 1));
};

const formatDateShortFromUtc = (dateObj) => {
    const day = String(dateObj.getUTCDate()).padStart(2, "0");
    const month = MONTH_SHORT_ID[dateObj.getUTCMonth()] ?? "";
    const weekday = WEEKDAY_SHORT_ID[dateObj.getUTCDay()] ?? "";
    return `${weekday}, ${day} ${month} ${dateObj.getUTCFullYear()}`;
};

const printStudentName = computed(() => {
    if (isLiveMode.value) {
        return selectedPrintStudent.value?.nama ?? "-";
    }
    return selectedStudent.value || studentOptions.value[0] || "Andi Pratama";
});

const printSubtitle = computed(() => {
    if (isLiveMode.value && selectedPrintStudent.value) {
        return `${selectedPrintStudent.value.nama} (${selectedPrintStudent.value.perusahaan}) • ${activePrintWeekMeta.value?.label ?? "-"}`;
    }
    return `${printStudentName.value} • ${selectedWeek.value || "Semua minggu"}`;
});

const printRowsWithEmptyDates = computed(() => {
    if (isLiveMode.value) {
        const st = selectedPrintStudent.value;
        const wk = activePrintWeekMeta.value;
        if (!st || !wk) return [];

        const entriesByDate = new Map();
        sourceRows.value
            .filter((j) => Number(j.id_pkl) === Number(st.id_pkl) && j.tanggalIso)
            .forEach((j) => {
                entriesByDate.set(j.tanggalIso, j);
            });

        const start = parseIsoUtc(wk.tanggal_mulai);
        const weekEnd = parseIsoUtc(wk.tanggal_selesai);
        const todayLimit = props.todayIso ? parseIsoUtc(props.todayIso) : weekEnd;
        const effectiveEnd =
            weekEnd.getTime() > todayLimit.getTime() ? todayLimit : weekEnd;

        const result = [];
        for (
            let cursor = new Date(start.getTime());
            cursor.getTime() <= weekEnd.getTime();
            cursor.setUTCDate(cursor.getUTCDate() + 1)
        ) {
            const iso = cursor.toISOString().slice(0, 10);
            const day = cursor.getUTCDay(); // 1=Senin .. 5=Jumat
            const entry = entriesByDate.get(iso);

            if (entry) {
                result.push({
                    id: `entry-${entry.id}`,
                    tanggal: formatDateShortFromUtc(cursor),
                    uraian: entry.uraianLengkap || entry.uraian,
                    keterangan: entry.keterangan,
                    parafDudi: entry.parafDudi,
                    statusEdit: entry.statusEdit,
                    isEmptySlot: false,
                });
                continue;
            }

            if (day >= 1 && day <= 5 && cursor.getTime() <= effectiveEnd.getTime()) {
                result.push({
                    id: `empty-${iso}`,
                    tanggal: formatDateShortFromUtc(cursor),
                    uraian: "",
                    keterangan: "-",
                    parafDudi: "Menunggu Paraf",
                    statusEdit: "-",
                    isEmptySlot: true,
                });
            }
        }

        return result;
    }

    const rows = sourceRows.value.filter(
        (j) =>
            j.nama === printStudentName.value &&
            (!selectedWeek.value || j.minggu === selectedWeek.value),
    );
    const hasMissedDay = rows.some((r) => r.isMissedDay);
    if (hasMissedDay || rows.length === 0) return rows;
    return [
        ...rows,
        {
            id: "empty-slot-sample",
            tanggal: "28 Nov 2026",
            uraian: "",
            keterangan: "",
            parafDudi: "Menunggu Paraf",
            statusEdit: "Belum Diedit",
            isEmptySlot: true,
        },
    ];
});

const triggerBrowserPrint = () => {
    if (typeof window !== "undefined" && typeof window.print === "function") {
        window.print();
    }
};
</script>

<template>
    <GuruLayout
        title="Jurnal Harian"
        description="Pantau catatan kegiatan siswa selama menjalani PKL."
        breadcrumb="Jurnal Harian"
        active-nav="jurnal"
        :hide-wrapper-on-print="printModalOpen"
    >
        <template #headerActions>
            <button
                type="button"
                @click="openPrintModal"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition self-start"
            >
                <GuruIcon name="printer" :size="15" />
                <span>Cetak Rekap Jurnal</span>
            </button>
        </template>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2.5">
            <select
                v-model="selectedWeek"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua minggu</option>
                <option v-for="w in weekOptions" :key="w" :value="w">
                    {{ w }}
                </option>
            </select>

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
                v-model="selectedParaf"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2"
            >
                <option value="">Semua status paraf</option>
                <option value="Sudah Diparaf">Sudah Diparaf</option>
                <option value="Menunggu Paraf">Menunggu Paraf</option>
                <option value="Perlu Revisi">Perlu Revisi</option>
            </select>
        </div>

        <!-- Tabel Jurnal kegiatan siswa -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Jurnal kegiatan siswa
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[880px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                No.
                            </th>
                            <th class="py-2.5 px-3 w-[185px]">
                                Nama siswa / tanggal
                            </th>
                            <th class="py-2.5 px-3 w-[235px]">
                                Uraian kegiatan
                            </th>
                            <th class="py-2.5 px-3 w-[155px]">Keterangan</th>
                            <th class="py-2.5 px-3 w-[115px]">Paraf DUDI</th>
                            <th class="py-2.5 px-3 w-[135px]">Status edit</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[95px]">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="(row, idx) in pagedRows"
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
                                    {{ row.tanggal }}
                                    <span v-if="row.minggu" class="text-[#0277BD]">
                                        • {{ row.minggu }}
                                    </span>
                                </p>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ row.uraian }}
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge
                                    v-if="row.keterangan === 'Selesai'"
                                    status="Selesai"
                                />
                                <span v-else class="text-[#263238]">{{
                                    row.keterangan
                                }}</span>
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.parafDudi" />
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="row.statusEdit" />
                            </td>
                            <td class="py-3 px-3">
                                <Link
                                    :href="`/guru/jurnal/${row.id}`"
                                    class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="pagedRows.length === 0">
                            <td
                                colspan="7"
                                class="py-8 text-center text-[#607D8B]"
                            >
                                Belum ada catatan jurnal kegiatan untuk filter
                                ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredRows.length"
                :per-page="perPage"
                item-label="data"
            />
        </section>

        <GuruInfoBanner>
            Jurnal hanya dapat dibaca oleh Guru. Indikator “Telah Diedit”
            bersifat permanen. Tanggal jurnal dan paraf PNG asli DUDI tidak
            dapat diubah. Tanggal hari kerja (Senin–Jumat) yang tidak diisi
            tetap kosong pada dokumen cetak.
        </GuruInfoBanner>

        <!-- Modal Pratinjau Cetak Rekap Jurnal (UC-JRN-05) -->
        <GuruModal
            :show="printModalOpen"
            title="Pratinjau Cetak Rekap Jurnal"
            :subtitle="printSubtitle"
            max-width-class="max-w-3xl"
            hide-on-print
            @close="printModalOpen = false"
        >
            <div class="space-y-4 text-[12px] text-[#263238]">
                <div
                    v-if="isLiveMode && props.studentSchedules?.length"
                    class="grid grid-cols-1 sm:grid-cols-2 gap-3"
                >
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-medium text-[#607D8B]">
                            Pilih Siswa Bimbingan
                        </label>
                        <select
                            v-model="printStudentId"
                            class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] px-3 py-2"
                        >
                            <option
                                v-for="st in props.studentSchedules"
                                :key="st.id_pkl"
                                :value="st.id_pkl"
                            >
                                {{ st.nama }} — {{ st.perusahaan }}
                            </option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-medium text-[#607D8B]">
                            Pilih Minggu Kegiatan
                        </label>
                        <select
                            v-model="printWeekKey"
                            class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] px-3 py-2"
                        >
                            <option
                                v-for="wk in printWeekChoices"
                                :key="wk.key"
                                :value="wk.key"
                            >
                                {{ wk.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <p class="text-[11px] text-[#607D8B] leading-relaxed">
                    Sesuai aturan disiplin logbook, hari kerja
                    <strong>Senin–Jumat</strong> yang tidak diisi siswa tampil
                    sebagai <strong>baris kosong</strong> pada dokumen cetak
                    resmi.
                </p>

                <div class="overflow-x-auto rounded-[8px] border border-[#E0E7ED]">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                                <th class="py-2 px-3 w-[135px]">Tanggal</th>
                                <th class="py-2 px-3">Uraian Kegiatan</th>
                                <th class="py-2 px-3 w-[125px]">Paraf DUDI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E7ED] text-[11px]">
                            <tr
                                v-for="row in printRowsWithEmptyDates"
                                :key="row.id"
                                :class="row.isEmptySlot ? 'bg-[#FFFDF5]' : 'bg-white'"
                            >
                                <td class="py-2.5 px-3 font-medium whitespace-nowrap">
                                    {{ row.tanggal }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span
                                        v-if="row.isEmptySlot"
                                        class="italic text-[#607D8B]"
                                    >
                                        (Tidak ada catatan — baris kosong)
                                    </span>
                                    <span v-else>{{ row.uraian }}</span>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    {{
                                        row.isEmptySlot
                                            ? "—"
                                            : row.parafDudi
                                    }}
                                </td>
                            </tr>
                            <tr v-if="printRowsWithEmptyDates.length === 0">
                                <td
                                    colspan="3"
                                    class="py-6 text-center text-[#607D8B]"
                                >
                                    Belum ada hari kerja berjalan pada minggu
                                    yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="printModalOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Tutup
                </button>
                <button
                    type="button"
                    @click="triggerBrowserPrint"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD]"
                >
                    <GuruIcon name="printer" :size="14" />
                    <span>Cetak / Print</span>
                </button>
            </template>
        </GuruModal>

        <!-- Clean Print Layout (hanya tampil saat window.print() ketika modal pratinjau terbuka) -->
        <Teleport to="body">
            <section
                v-if="printModalOpen"
                class="hidden print:block p-8 bg-white text-black text-[12px]"
            >
                <div class="border-b-2 border-black pb-3 mb-4">
                    <h1 class="text-[16px] font-bold uppercase tracking-wide">
                        Rekapitulasi Jurnal Kegiatan Harian PKL — SMKN 1 Majalengka
                    </h1>
                    <p class="text-[11px] text-gray-700 mt-1">
                        {{ printSubtitle }}
                    </p>
                </div>

                <div
                    v-if="selectedPrintStudent"
                    class="grid grid-cols-2 gap-2 text-[11px] mb-4"
                >
                    <div>
                        <p>
                            <strong>Siswa:</strong>
                            {{ selectedPrintStudent.nama }} (NIS
                            {{ selectedPrintStudent.nis }})
                        </p>
                        <p>
                            <strong>Kelas:</strong>
                            {{ selectedPrintStudent.kelas }}
                        </p>
                    </div>
                    <div>
                        <p>
                            <strong>Perusahaan:</strong>
                            {{ selectedPrintStudent.perusahaan }}
                        </p>
                        <p>
                            <strong>Pembimbing DUDI:</strong>
                            {{ selectedPrintStudent.pembimbingDudi }}
                        </p>
                    </div>
                </div>

                <table class="w-full border-collapse border border-black text-[11px]">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-black py-2 px-2.5 w-[130px] text-left">
                                Hari / Tanggal
                            </th>
                            <th class="border border-black py-2 px-2.5 text-left">
                                Uraian Pekerjaan & Keterangan
                            </th>
                            <th class="border border-black py-2 px-2.5 w-[120px] text-left">
                                Status / Paraf DUDI
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in printRowsWithEmptyDates" :key="`p-${row.id}`">
                            <td class="border border-black py-2 px-2.5 align-top whitespace-nowrap">
                                {{ row.tanggal }}
                            </td>
                            <td class="border border-black py-2 px-2.5 align-top">
                                <span v-if="row.isEmptySlot" class="text-gray-400">
                                    &nbsp;
                                </span>
                                <template v-else>
                                    <p>{{ row.uraian }}</p>
                                    <p
                                        v-if="row.keterangan && row.keterangan !== '-'"
                                        class="text-[10px] text-gray-600 mt-0.5"
                                    >
                                        Ket: {{ row.keterangan }}
                                    </p>
                                </template>
                            </td>
                            <td class="border border-black py-2 px-2.5 align-top whitespace-nowrap">
                                {{ row.isEmptySlot ? "" : row.parafDudi }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </Teleport>
    </GuruLayout>
</template>
