<script setup>
import { ref } from "vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";

const props = defineProps({
    uploadMode: {
        type: String,
        required: true,
    },
    activePeriode: {
        type: Object,
        required: true,
    },
    selectedFile: {
        type: Object,
        default: null,
    },
    processingPreview: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    "update:uploadMode",
    "fileSelected",
    "clearFile",
    "invalidFile",
    "reset",
]);

const fileInputRef = ref(null);
const isDragging = ref(false);

const uploadModes = [
    {
        key: "update",
        title: "Update Data (Perbarui)",
        description:
            "Memperbarui kolom penempatan & master data siswa yang sudah ada berdasarkan NIS dan nama.",
    },
    {
        key: "insert",
        title: "Input Data Baru (Insert)",
        description:
            "Menambahkan perusahaan, guru pembimbing, siswa, dan akun login baru dari format Data_Pembimbing.",
    },
];

const formatFileSize = (bytes) => {
    if (!bytes && bytes !== 0) return "";
    if (bytes < 1024) return `${bytes} B`;
    const kb = bytes / 1024;
    if (kb < 1024) return `${kb.toFixed(1)} KB`;
    return `${(kb / 1024).toFixed(2)} MB`;
};

const openFilePicker = () => {
    fileInputRef.value?.click();
};

const validateAndAttach = (file) => {
    if (!file) return;
    const ext = file.name.split(".").pop()?.toLowerCase() || "";
    if (!["xlsx", "xls", "csv"].includes(ext)) {
        emit("invalidFile", "Format file tidak didukung. Gunakan file .xlsx, .xls, atau .csv.");
        return;
    }
    if (file.size > 10 * 1024 * 1024) {
        emit("invalidFile", "Ukuran file melebihi batas maksimal 10 MB.");
        return;
    }
    emit("fileSelected", file);
};

const handleFileChange = (event) => {
    validateAndAttach(event.target.files?.[0]);
};

const handleDrop = (event) => {
    isDragging.value = false;
    validateAndAttach(event.dataTransfer?.files?.[0]);
};

const resetInput = () => {
    if (fileInputRef.value) {
        fileInputRef.value.value = "";
    }
    emit("clearFile");
};

defineExpose({ resetInput });
</script>

<template>
    <section class="bg-white rounded-[12px] border border-[#E0E7ED] p-5 sm:p-7 flex flex-col gap-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <!-- 1. Pilih Aksi Upload -->
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[13px] font-semibold text-[#263238]">Pilih Aksi Upload</h2>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F5F8FA] border border-[#E0E7ED] text-[11px] font-medium text-[#607D8B]">
                    Periode Aktif:
                    <strong class="text-[#263238]">{{ activePeriode.tahun_ajaran }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <button
                    v-for="mode in uploadModes"
                    :key="mode.key"
                    type="button"
                    :disabled="processingPreview"
                    @click="emit('update:uploadMode', mode.key)"
                    class="text-left p-4 rounded-[10px] border transition flex items-start gap-3 disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="
                        uploadMode === mode.key
                            ? 'border-[#039BE5] bg-[#F4FBFF] ring-1 ring-[#039BE5]/30'
                            : 'border-[#E0E7ED] bg-white hover:bg-[#F8FAFC]'
                    "
                >
                    <span
                        class="mt-0.5 w-4 h-4 rounded-full border flex items-center justify-center shrink-0"
                        :class="uploadMode === mode.key ? 'border-[#039BE5]' : 'border-[#B0BEC5]'"
                    >
                        <span v-if="uploadMode === mode.key" class="w-2 h-2 rounded-full bg-[#039BE5]" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[13px] font-semibold text-[#263238]">{{ mode.title }}</p>
                        <p class="text-[11px] text-[#607D8B] mt-1 leading-relaxed">{{ mode.description }}</p>
                    </div>
                </button>
            </div>
        </div>

        <!-- 2. Unduh Template -->
        <div class="rounded-[10px] border border-[#E0E7ED] bg-[#FAFCFE] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[13px] font-semibold text-[#263238]">Unduh Template Sesuai Format Sekolah</p>
                <p class="text-[11px] text-[#607D8B] mt-1 leading-relaxed">
                    Template:
                    <span class="font-medium text-[#0277BD]">template_data_pembimbing_pkl.xlsx</span>
                    • Kolom: No Perusahaan, Perusahaan, Alamat, Kota, NIS, Nama Siswa, Kelas, Jumlah Anak, Pembimbing
                </p>
            </div>

            <a
                href="/admin/bulk-upload/template"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition shrink-0"
            >
                <GuruIcon name="download" :size="16" />
                <span>Export File Template</span>
            </a>
        </div>

        <!-- 3. Dropzone Unggah File Excel / CSV -->
        <div class="flex flex-col gap-2.5">
            <h2 class="text-[13px] font-semibold text-[#263238]">Unggah File Excel / CSV</h2>

            <input
                ref="fileInputRef"
                type="file"
                accept=".xlsx,.xls,.csv"
                class="hidden"
                @change="handleFileChange"
            />

            <div
                @dragover.prevent="!processingPreview && (isDragging = true)"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="!processingPreview && handleDrop($event)"
                class="rounded-[12px] border-[1.5px] border-dashed px-6 py-9 flex flex-col items-center justify-center text-center transition"
                :class="isDragging ? 'border-[#039BE5] bg-[#E1F5FE]/40' : 'border-[#CFD8DC] bg-[#FAFCFE]'"
            >
                <template v-if="!selectedFile">
                    <div class="w-11 h-11 rounded-full bg-white border border-[#E0E7ED] flex items-center justify-center text-[#455A64] mb-3 shadow-xs">
                        <GuruIcon name="upload-cloud" :size="22" />
                    </div>
                    <p class="text-[13px] font-semibold text-[#263238]">Seret file ke sini atau klik untuk memilih file</p>
                    <p class="text-[11px] text-[#607D8B] mt-1">
                        Format didukung: .xlsx, .xls, .csv • Maksimal 10 MB • File otomatis dibaca menjadi pratinjau begitu dipilih
                    </p>
                    <button
                        type="button"
                        :disabled="processingPreview"
                        @click="openFilePicker"
                        class="mt-4 px-4 py-2 rounded-[7px] border border-[#CFD8DC] bg-white hover:bg-[#F5F8FA] text-[12px] font-semibold text-[#0277BD] transition shadow-2xs disabled:opacity-50"
                    >
                        Temukan File
                    </button>
                </template>

                <template v-else>
                    <div class="w-full max-w-md rounded-[10px] border border-[#CFD8DC] bg-white px-4 py-3 flex items-center justify-between gap-3 text-left shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-9 h-9 rounded-[8px] text-white flex items-center justify-center text-[11px] font-bold shrink-0"
                                :class="processingPreview ? 'bg-[#0277BD]' : 'bg-[#16A34A]'"
                            >
                                <svg
                                    v-if="processingPreview"
                                    class="w-4 h-4 animate-spin text-white"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                </svg>
                                <span v-else>XLS</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#263238] truncate">{{ selectedFile.name }}</p>
                                <p class="text-[10px] text-[#607D8B]">
                                    {{ formatFileSize(selectedFile.size) }} •
                                    <span :class="processingPreview ? 'text-[#0277BD] font-medium' : ''">
                                        {{ processingPreview ? "Membaca & memvalidasi file..." : "Pratinjau otomatis tampil di bawah" }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            :disabled="processingPreview"
                            @click="emit('reset')"
                            class="p-1.5 rounded-full text-[#607D8B] hover:bg-[#FDEEEE] hover:text-[#D32F2F] transition disabled:opacity-40"
                            title="Hapus file terpilih"
                        >
                            <GuruIcon name="x" :size="15" />
                        </button>
                    </div>

                    <button
                        type="button"
                        :disabled="processingPreview"
                        @click="openFilePicker"
                        class="mt-3 text-[11px] font-semibold text-[#0277BD] hover:underline disabled:opacity-40"
                    >
                        Ganti File
                    </button>
                </template>
            </div>
        </div>

        <!-- 4. Banner Aturan Validasi Dropdown Data Master -->
        <GuruInfoBanner>
            <span class="block font-semibold text-[#0277BD] mb-0.5">Aturan Validasi Dropdown Data Master</span>
            Jika pilihan data master (misalnya nama Perusahaan, Pembimbing Sekolah, atau Jurusan) belum valid, typo/kosong, atau berisi #REF!, kolom tersebut otomatis ditandai <strong>Dikosongkan</strong> di tabel pratinjau agar Anda dapat memperbaikinya lewat tombol <strong>Edit</strong> sebelum disimpan ke database.
        </GuruInfoBanner>

        <!-- 5. Actions -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <p class="text-[11px] text-[#607D8B]">
                <template v-if="processingPreview">
                    Sedang membaca sheet <strong class="text-[#263238]">Data_Pembimbing</strong>...
                </template>
                <template v-else>
                    Periksa tabel pratinjau di bawah, lalu tekan tombol simpan di bagian bawah untuk mengirim data ke database.
                </template>
            </p>

            <button
                type="button"
                :disabled="processingPreview"
                @click="emit('reset')"
                class="px-5 py-2.5 rounded-[8px] border border-[#CFD8DC] bg-white hover:bg-[#F5F8FA] text-[12px] font-semibold text-[#263238] transition disabled:opacity-50 disabled:cursor-not-allowed"
            >
                Reset
            </button>
        </div>
    </section>
</template>
