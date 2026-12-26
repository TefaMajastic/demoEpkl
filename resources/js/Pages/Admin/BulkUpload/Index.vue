<script setup>
import { computed, reactive, ref, watch } from "vue";
import axios from "axios";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import BulkUploadConfigCard from "./Partials/BulkUploadConfigCard.vue";
import BulkUploadPreviewTable from "./Partials/BulkUploadPreviewTable.vue";
import BulkUploadEditRowModal from "./Partials/BulkUploadEditRowModal.vue";

const props = defineProps({
    activePeriode: {
        type: Object,
        required: true,
    },
    masterOptions: {
        type: Object,
        default: () => ({ companies: [], teachers: [], jurusan_codes: [] }),
    },
    hasCreatedAccountsCsv: {
        type: Boolean,
        default: false,
    },
});

const configCardRef = ref(null);
const uploadMode = ref("update");
const searchQuery = ref("");
const selectedFile = ref(null);

const processingPreview = ref(false);
const committing = ref(false);
const savingEditRow = ref(false);

const feedback = ref(null);
const previewFilename = ref("");
const previewMode = ref("update");
const previewRows = ref([]);
const canDownloadAccounts = ref(props.hasCreatedAccountsCsv);

const editModalOpen = ref(false);
const editingRowIndex = ref(null);
const editForm = reactive({
    no_perusahaan: "",
    perusahaan: "",
    alamat: "",
    kota: "",
    nis: "",
    nama_siswa: "",
    kelas: "",
    jumlah_anak: "",
    pembimbing: "",
    company_suggestion: null,
    guru_suggestion: null,
});

const summary = computed(() => {
    let ready = 0;
    let empty = 0;
    let skipped = 0;

    for (const row of previewRows.value) {
        if (row.status_code === "empty") empty++;
        else if (row.status_code === "skipped") skipped++;
        else ready++;
    }

    return { total: previewRows.value.length, ready, empty, skipped };
});

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return previewRows.value;

    return previewRows.value.filter((row) =>
        [
            row.no_perusahaan,
            row.perusahaan,
            row.alamat,
            row.kota,
            row.nis,
            row.nama_siswa,
            row.kelas,
            row.pembimbing,
            row.status_label,
        ]
            .map((v) => String(v ?? "").toLowerCase())
            .some((text) => text.includes(q)),
    );
});

const handleFileSelected = (file) => {
    selectedFile.value = file;
    feedback.value = null;
    processBulkPreview();
};

watch(uploadMode, () => {
    if (selectedFile.value && !processingPreview.value) {
        processBulkPreview();
    }
});

const resetAll = () => {
    configCardRef.value?.resetInput?.();
    selectedFile.value = null;
    previewFilename.value = "";
    previewRows.value = [];
    feedback.value = null;
    searchQuery.value = "";
};

const extractErrorMessage = (err, fallback) =>
    String(
        err?.response?.data?.message ||
            Object.values(err?.response?.data?.errors || {})?.[0]?.[0] ||
            fallback,
    );

const processBulkPreview = async () => {
    if (!selectedFile.value) {
        feedback.value = { type: "error", text: "Silakan pilih file Excel (.xlsx/.csv) terlebih dahulu." };
        return;
    }

    processingPreview.value = true;
    feedback.value = null;

    try {
        const formData = new FormData();
        formData.append("mode", uploadMode.value);
        formData.append("file", selectedFile.value);

        const { data } = await axios.post("/admin/bulk-upload/preview", formData, {
            headers: { "Content-Type": "multipart/form-data" },
        });

        previewFilename.value = data.filename || selectedFile.value.name;
        previewMode.value = data.mode || uploadMode.value;
        previewRows.value = data.rows || [];

        const s = data.summary || summary.value;
        feedback.value = {
            type: s.empty > 0 ? "info" : "success",
            text: `Pratinjau selesai (${data.sheetName || "Data_Pembimbing"}): ${s.ready} baris siap disimpan, ${s.empty} baris bermasalah/dikosongkan${s.skipped > 0 ? `, ${s.skipped} sudah ada (skip)` : ""}.`,
        };
    } catch (err) {
        previewFilename.value = "";
        previewRows.value = [];
        feedback.value = { type: "error", text: extractErrorMessage(err, "Gagal memproses file Excel/CSV.") };
    } finally {
        processingPreview.value = false;
    }
};

const openEditRow = (row) => {
    editingRowIndex.value = row.row_index;
    Object.assign(editForm, {
        no_perusahaan: row.no_perusahaan === "-" ? "" : row.no_perusahaan || "",
        perusahaan: row.perusahaan || "",
        alamat: row.alamat || "",
        kota: row.kota || "",
        nis: row.nis || "",
        nama_siswa: row.nama_siswa || "",
        kelas: row.kelas || "",
        jumlah_anak: row.jumlah_anak || "1",
        pembimbing: row.pembimbing || "",
        company_suggestion: row.company_suggestion || null,
        guru_suggestion: row.guru_suggestion || null,
    });
    editModalOpen.value = true;
};

const applyRowSuggestion = async ({ row, field, value }) => {
    const updatedRows = previewRows.value.map((r) =>
        r.row_index === row.row_index ? { ...r, [field]: value } : r,
    );
    savingEditRow.value = true;
    try {
        const { data } = await axios.post("/admin/bulk-upload/validate-rows", {
            mode: previewMode.value,
            rows: updatedRows,
        });
        previewRows.value = data.rows || updatedRows;
    } catch (err) {
        feedback.value = {
            type: "error",
            text: extractErrorMessage(err, "Gagal menerapkan saran nama master."),
        };
    } finally {
        savingEditRow.value = false;
    }
};

const saveEditedRow = async () => {
    const idx = previewRows.value.findIndex((r) => r.row_index === editingRowIndex.value);
    if (idx === -1) return;

    const updatedRows = previewRows.value.map((r, i) =>
        i === idx
            ? {
                  ...r,
                  no_perusahaan: editForm.no_perusahaan.trim() || "-",
                  perusahaan: editForm.perusahaan.trim(),
                  alamat: editForm.alamat.trim(),
                  kota: editForm.kota.trim(),
                  nis: editForm.nis.trim(),
                  nama_siswa: editForm.nama_siswa.trim(),
                  kelas: editForm.kelas.trim(),
                  jumlah_anak: editForm.jumlah_anak.trim() || "1",
                  pembimbing: editForm.pembimbing.trim(),
              }
            : r,
    );

    savingEditRow.value = true;
    try {
        const { data } = await axios.post("/admin/bulk-upload/validate-rows", {
            mode: previewMode.value,
            rows: updatedRows,
        });
        previewRows.value = data.rows || updatedRows;
        editModalOpen.value = false;
    } catch (err) {
        feedback.value = {
            type: "error",
            text: extractErrorMessage(err, "Gagal memvalidasi ulang baris yang diedit."),
        };
    } finally {
        savingEditRow.value = false;
    }
};

const commitValidRows = async () => {
    if (summary.value.ready === 0 || committing.value) return;

    committing.value = true;
    feedback.value = null;

    try {
        const { data } = await axios.post("/admin/bulk-upload/commit", {
            mode: previewMode.value,
            rows: previewRows.value,
        });

        if (data.rows) previewRows.value = data.rows;
        if ((data.createdAccountsCount || 0) > 0) canDownloadAccounts.value = true;

        const st = data.stats || {};
        feedback.value = {
            type: "success",
            text: `Berhasil menyimpan ${st.processed_rows || 0} penempatan PKL ke database (Perusahaan baru: ${st.companies_created || 0}, Guru baru: ${st.teachers_created || 0}, Siswa baru: ${st.students_created || 0}, Siswa diperbarui: ${st.students_updated || 0}).`,
        };
    } catch (err) {
        feedback.value = { type: "error", text: extractErrorMessage(err, "Gagal menyimpan data ke database.") };
    } finally {
        committing.value = false;
    }
};
</script>

<template>
    <AdminLayout
        title="Bulk Upload Data"
        description="Impor data baru atau perbarui data yang sudah ada secara massal menggunakan template Excel/CSV."
        breadcrumb="Bulk Upload"
        active-nav="bulk-upload"
        v-model:search-query="searchQuery"
    >
        <GuruToast
            v-if="feedback"
            :message="feedback.text"
            :type="feedback.type"
            @close="feedback = null"
        />

        <BulkUploadConfigCard
            ref="configCardRef"
            v-model:upload-mode="uploadMode"
            :active-periode="activePeriode"
            :selected-file="selectedFile"
            :processing-preview="processingPreview"
            @file-selected="handleFileSelected"
            @clear-file="selectedFile = null"
            @invalid-file="(msg) => (feedback = { type: 'error', text: msg })"
            @reset="resetAll"
        />

        <BulkUploadPreviewTable
            :preview-filename="previewFilename"
            :preview-mode="previewMode"
            :summary="summary"
            :rows="filteredRows"
            :total-rows="previewRows.length"
            :processing-preview="processingPreview"
            :committing="committing"
            :can-download-accounts="canDownloadAccounts"
            @commit="commitValidRows"
            @edit-row="openEditRow"
            @apply-suggestion="applyRowSuggestion"
        />
    </AdminLayout>

    <BulkUploadEditRowModal
        :show="editModalOpen"
        :form="editForm"
        :master-options="masterOptions"
        :saving="savingEditRow"
        @close="editModalOpen = false"
        @save="saveEditedRow"
    />
</template>
