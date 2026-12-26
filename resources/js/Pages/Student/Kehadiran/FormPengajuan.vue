<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    type: String, // 'izin' atau 'sakit'
});

const isSakit = props.type === "sakit";

// Mengubah struktur dokumen menjadi array untuk menampung beberapa file
const form = useForm({
    tanggal_mulai: "",
    tanggal_selesai: "",
    deskripsi: "",
    dokumen: [],
});

const fileInputRef = ref(null);

// Fungsi untuk membaca ekstensi file dan menentukan ikon formatnya
const getFileIcon = (fileName) => {
    const ext = fileName.split(".").pop().toLowerCase();
    if (ext === "pdf") return "action/pdf";
    return "action/img";
};

const formatFileSize = (bytes) => {
    if (bytes === 0) return "0 Bytes";
    const k = 1024;
    const sizes = ["Bytes", "KB", "MB"];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(0)) + " " + sizes[i];
};

const handleFileUpload = (e) => {
    const files = Array.from(e.target.files);
    form.clearErrors("dokumen");

    files.forEach((file) => {
        // Validasi ukuran maksimal 2 MB
        if (file.size > 2 * 1024 * 1024) {
            form.setError(
                "dokumen",
                `Ukuran file "${file.name}" melebihi maksimal 2 MB!`,
            );
            return;
        }

        // Cek agar tidak ada file duplikat dengan nama yang sama
        if (!form.dokumen.some((doc) => doc.name === file.name)) {
            form.dokumen.push(file);
        }
    });

    // Reset input file agar bisa memilih file yang sama jika sebelumnya dihapus
    if (fileInputRef.value) fileInputRef.value.value = "";
};

const removeFile = (index) => {
    form.dokumen.splice(index, 1);
};

const isSubmitting = ref(false);

const submitForm = () => {
    form.clearErrors();

    if (form.tanggal_mulai && form.tanggal_selesai) {
        const start = new Date(form.tanggal_mulai);
        const end = new Date(form.tanggal_selesai);
        const diffDays = Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1;

        if (diffDays < 1) {
            form.setError(
                "tanggal_selesai",
                "Tanggal selesai tidak boleh lebih awal dari tanggal mulai.",
            );
            return;
        }

        if (diffDays > 7) {
            form.setError(
                "tanggal_selesai",
                "Rentang tanggal pengajuan izin atau sakit maksimal 7 hari dalam satu pengajuan.",
            );
            return;
        }
    }

    if (form.dokumen.length === 0) {
        form.setError(
            "dokumen",
            "Lampiran surat bukti wajib diunggah minimal 1 file.",
        );
        return;
    }

    form.transform((data) => ({
        ...data,
        type: props.type,
    })).post(route("kehadiran.pengajuan-izin"), {
        forceFormData: true,
        onStart: () => {
            isSubmitting.value = true;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="isSakit ? 'Laporan Sakit PKL' : 'Pengajuan Izin PKL'" />

    <div class="max-w-4xl mx-auto sm:p-2 md:p-4">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-black">
                {{ isSakit ? "Laporan Sakit PKL" : "Pengajuan Izin PKL" }}
            </h1>
            <p class="text-gray-500 mt-1 text-sm">
                {{
                    isSakit
                        ? "Kirimkan laporan medis Anda dan dokumen pendukung untuk ditinjau."
                        : "Formulir pengajuan izin untuk kegiatan praktik kerja lapangan (PKL)"
                }}
            </p>
        </div>

        <div
            class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <div
                class="bg-[#005B8A] px-5 sm:px-8 py-4 sm:py-5 flex items-center gap-3 text-white"
            >
                <div class="bg-[#CAF1FF] p-2 rounded-lg">
                    <Icon
                        :name="
                            isSakit
                                ? 'navigation/formulirs_biru'
                                : 'navigation/formulir_biru'
                        "
                        class="w-6 h-6 text-white"
                    />
                </div>
                <h2 class="font-bold text-lg">
                    {{
                        isSakit
                            ? "Formulir Izin Sakit"
                            : "Detail Pengajuan Izin"
                    }}
                </h2>
            </div>

            <form @submit.prevent="submitForm" class="p-5 sm:p-8 md:p-10 space-y-6 sm:space-y-8">
                <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800 leading-relaxed">
                    Jika pengajuan izin atau sakit Anda sebelumnya berstatus
                    <strong>Ditolak (rejected)</strong>, Anda dapat mengajukan
                    ulang pada tanggal yang sama dengan dokumen bukti baru untuk
                    menimpa catatan sebelumnya.
                </div>

                <!-- Alert Error Validasi -->
                <div v-if="Object.keys(form.errors).length > 0" class="p-4 bg-red-50 border border-red-200 rounded-xl">
                    <p class="text-sm font-bold text-red-700 mb-1">Gagal mengirimkan pengajuan:</p>
                    <ul class="list-disc list-inside text-xs text-red-600 space-y-0.5">
                        <li v-for="(errMsg, errField) in form.errors" :key="errField">{{ errMsg }}</li>
                    </ul>
                </div>

                <!-- Grid Tanggal -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-black"
                            >Tanggal Mulai</label
                        >
                        <div class="relative">
                            <input
                                v-model="form.tanggal_mulai"
                                type="date"
                                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-[#039BE5] focus:border-[#039BE5] outline-none text-gray-700"
                                required
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-black"
                            >Tanggal Selesai</label
                        >
                        <div class="relative">
                            <input
                                v-model="form.tanggal_selesai"
                                type="date"
                                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-[#039BE5] focus:border-[#039BE5] outline-none text-gray-700"
                                required
                            />
                        </div>
                    </div>
                </div>

                <!-- Deskripsi -->
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-black">
                        {{ isSakit ? "Deskripsi Sakit" : "Deskripsi Izin" }}
                    </label>
                    <textarea
                        v-model="form.deskripsi"
                        :placeholder="
                            isSakit
                                ? 'Jelaskan secara singkat gejala atau kondisi anda!'
                                : 'Masukan penjelasan detail terkait keperluan izin anda!'
                        "
                        class="w-full border border-gray-200 rounded-xl px-4 py-3 h-32 resize-none focus:ring-2 focus:ring-[#039BE5] focus:border-[#039BE5] outline-none text-gray-700"
                        required
                    ></textarea>
                </div>

                <!-- Bagian Dokumen Pendukung (Refactored Animasi & List Stack) -->
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-black">
                        {{
                            isSakit
                                ? "Dokumen Pendukung (Surat Dokter - Wajib)"
                                : "Dokumen Pendukung (Surat Izin - Wajib)"
                        }}
                        <span class="text-red-500">*</span>
                    </label>

                    <!-- CONTAINER UTAMA DOKUMEN -->
                    <div
                        class="border border-gray-300 rounded-2xl overflow-hidden bg-white transition-all duration-300"
                    >
                        <!-- JIKA BELUM ADA FILE: Tampilan Dropzone Awal -->
                        <div
                            v-if="form.dokumen.length === 0"
                            @click="fileInputRef.click()"
                            class="p-10 flex flex-col items-center justify-center cursor-pointer hover:bg-gray-50/80 transition-all group"
                        >
                            <Icon
                                name="action/upload-hitam"
                                class="w-16 h-16 text-gray-600 group-hover:text-[#039BE5] transition mb-4"
                            />
                            <p class="text-xs font-bold text-gray-600 mb-1">
                                Sertakan Bukti atau Masukan Lampiran
                            </p>
                            <p
                                class="text-[10px] text-gray-400 font-medium mb-4"
                            >
                                JPEG, PNG, PDF, up to 2 MB
                            </p>
                            <span
                                class="px-6 py-2 border border-gray-200 rounded-lg text-xs font-bold text-gray-700 bg-white shadow-sm group-hover:border-[#039BE5] group-hover:text-[#039BE5] transition"
                            >
                                Temukan File
                            </span>
                        </div>

                        <div v-else class="p-5 space-y-4">
                            <TransitionGroup
                                name="list"
                                tag="div"
                                class="space-y-3"
                            >
                                <div
                                    v-for="(file, idx) in form.dokumen"
                                    :key="file.name"
                                    class="flex items-center justify-between p-4 border border-gray-200 rounded-xl bg-white shadow-sm"
                                >
                                    <div class="flex items-center gap-4">
                                        <Icon
                                            :name="getFileIcon(file.name)"
                                            class="w-10 h-10 object-contain"
                                        />
                                        <div>
                                            <p
                                                class="text-sm font-bold text-gray-900 leading-tight"
                                            >
                                                {{ file.name }}
                                            </p>
                                            <p
                                                class="text-[11px] text-gray-400 font-medium mt-1"
                                            >
                                                {{ formatFileSize(file.size) }}
                                            </p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="removeFile(idx)"
                                        class="p-2 text-gray-400 hover:text-red-500 rounded-lg hover:bg-red-50 transition"
                                    >
                                        <Icon
                                            name="action/Trash"
                                            class="w-5 h-5 text-current"
                                        />
                                    </button>
                                </div>
                            </TransitionGroup>

                            <div
                                class="border-t border-gray-100 pt-4 mt-2 text-center"
                            >
                                <button
                                    type="button"
                                    @click="fileInputRef.click()"
                                    class="text-sm font-bold text-[#005B8A] hover:text-[#039BE5] transition py-1 px-4 rounded-lg focus:outline-none"
                                >
                                    Tambah File
                                </button>
                            </div>
                        </div>

                        <input
                            type="file"
                            ref="fileInputRef"
                            class="hidden"
                            accept=".jpg,.jpeg,.png,.pdf"
                            multiple
                            @change="handleFileUpload"
                        />
                    </div>
                    <p
                        v-if="form.errors.dokumen"
                        class="mt-2 text-xs font-medium text-red-600"
                    >
                        {{ form.errors.dokumen }}
                    </p>
                </div>

                <div class="flex justify-end gap-4">
                    <Link
                        :href="route('kehadiran.index')"
                        class="px-8 py-3 rounded-xl border border-gray-200 font-bold text-gray-400 hover:bg-gray-50 transition"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || isSubmitting"
                        class="flex items-center gap-2 px-8 py-3 rounded-xl font-bold text-white bg-[#039BE5] hover:bg-[#0288d1] transition-all shadow-md disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <Icon name="action/send-putih" class="w-5 h-5" />
                        <span v-if="form.processing || isSubmitting">Mengirim...</span>
                        <span v-else>{{ isSakit ? "Kirim Laporan" : "Kirim Pengajuan" }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>
/* Animasi Transisi Halus List Stack (Vue Transition) */
.list-enter-active,
.list-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.list-enter-from {
    opacity: 0;
    transform: translateY(-15px);
}
.list-leave-to {
    opacity: 0;
    transform: translateY(15px);
}

/* Memastikan elemen di sekelilingnya ikut bergerak mulus saat item dihapus */
.list-move {
    transition: transform 0.3s ease;
}
</style>
