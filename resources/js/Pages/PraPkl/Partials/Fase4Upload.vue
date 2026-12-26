<script setup>
import { ref } from 'vue';
import Icon from '@/Components/Icon.vue';
import { useForm, router } from '@inertiajs/vue3';
import DropzoneUpload from '@/Components/PraPkl/DropzoneUpload.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    status_approval: String,
    catatan_penolakan: String,
    url_template_izin: String,
    url_template_pengantar: String,
    batasan_upload: {
        type: Object,
        default: () => ({
            maksimal_file: 2,
            maksimal_ukuran_mb: 2,
            tipe_diizinkan: ["application/pdf", "image/jpeg", "image/png"]
        })
    },
    riwayat_upload: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    dokumen_pendukung: []
});

const showConfirmModal = ref(false);
const showDeleteModal = ref(false);
const deleteTarget = ref(null);
const showAlertModal = ref(false);
const alertMessage = ref('');

const showError = (msg) => {
    alertMessage.value = msg;
    showAlertModal.value = true;
};

const handleFilesUpdate = (files) => {
    form.dokumen_pendukung = files;
};

const openConfirmModal = () => {
    if (form.dokumen_pendukung.length === 0) {
        showError("Pilih file terlebih dahulu.");
        return;
    }
    showConfirmModal.value = true;
};

import axios from 'axios';

const submitFiles = () => {
    showConfirmModal.value = false;
    form.processing = true;

    const formData = new FormData();
    form.dokumen_pendukung.forEach((file) => {
        formData.append('dokumen_pendukung[]', file);
    });

    axios.post('/prapkl/upload-lanjutan', formData, {
        headers: {
            'Content-Type': 'multipart/form-data'
        }
    }).then((response) => {
        // Berhasil! Kosongkan dropzone
        form.reset();
        // Muat ulang data props dari server TANPA refresh browser
        router.reload({ only: ['step_aktif', 'status_approval', 'catatan_penolakan', 'riwayat_upload'] });
    }).catch((error) => {
        console.error("Upload error:", error);
        if (error.response?.data?.errors) {
            let errorMsg = "PENGUNGGAHAN DITOLAK:\n";
            for (let field in error.response.data.errors) {
                errorMsg += "- " + error.response.data.errors[field][0] + "\n";
            }
            showError(errorMsg);
        } else if (error.response?.data?.error) {
            showError(error.response.data.error);
        } else {
            showError("Gagal mengunggah dokumen. Terjadi kesalahan pada sistem.");
        }
    }).finally(() => {
        form.processing = false;
    });
};

const deleteFile = (id_file) => {
    deleteTarget.value = id_file;
    showDeleteModal.value = true;
};

const deleteAllFiles = () => {
    deleteTarget.value = 'all';
    showDeleteModal.value = true;
};

const executeDelete = async () => {
    const target = deleteTarget.value;
    showDeleteModal.value = false;
    deleteTarget.value = null;

    if (target === 'all') {
        try {
            for (const file of props.riwayat_upload) {
                if (file.can_delete) {
                    await axios.delete(`/prapkl/file/${file.id_file}`);
                }
            }
            router.reload({ only: ['step_aktif', 'status_approval', 'catatan_penolakan', 'riwayat_upload'] });
        } catch (error) {
            console.error("Delete all error:", error);
            showError("Terjadi kesalahan saat menghapus dokumen.");
        }
        return;
    }

    if (target) {
        axios.delete(`/prapkl/file/${target}`)
            .then(() => {
                router.reload({ only: ['step_aktif', 'status_approval', 'catatan_penolakan', 'riwayat_upload'] });
            })
            .catch((error) => {
                console.error("Delete error:", error);
                showError("Gagal menghapus dokumen.");
            });
    }
};
</script>

<template>
    <div class="flex flex-col gap-6">

        <!-- Aturan Upload File -->
        <div class="bg-white rounded-xl shadow-card p-6">
            <div class="flex items-center gap-3 mb-6">
                <Icon name="stepper/info_circle" class="w-6 h-6" />
                <h3 class="text-lg font-semibold text-gray-900">Aturan Upload File</h3>
            </div>

            <ul class="space-y-4">
                <li class="flex items-start gap-3">
                    <Icon name="stepper/check_circle" class="w-5 h-5 mt-0.5" />
                    <span class="text-sm font-medium text-gray-800">
                        Masukkan file pendukung berupa Surat Izin Orang Tua.
                        <template v-if="props.url_template_izin">
                            Berikut template izin orang tua <a :href="props.url_template_izin" target="_blank" rel="noopener" class="text-primary hover:underline">download</a>
                        </template>
                        <span v-else class="text-gray-400 italic">(template belum tersedia)</span>
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <Icon name="stepper/check_circle" class="w-5 h-5 mt-0.5" />
                    <span class="text-sm font-medium text-gray-800">
                        Masukkan file pendukung berupa Surat Pengantar Perusahaan.
                        <template v-if="props.url_template_pengantar">
                            Berikut template surat pengantar perusahaan <a :href="props.url_template_pengantar" target="_blank" rel="noopener" class="text-primary hover:underline">download</a>
                        </template>
                        <span v-else class="text-gray-400 italic">(template belum tersedia)</span>
                    </span>
                </li>
            </ul>
        </div>

        <!-- Alert Status Menunggu (Pending) -->
        <div v-if="props.status_approval === 'pending'" class="bg-[#E9F9E9] border border-[#BDE7BD] rounded-xl p-4 flex gap-4 items-center mb-6">
            <Icon name="stepper/info_success" class="w-8 h-8" />
            <p class="text-success font-semibold">Anda sudah mengirim file pendukung. Silahkan tunggu status berikutnya.</p>
        </div>

        <!-- Alert Penolakan -->
        <div v-if="props.status_approval === 'rejected'" class="bg-danger rounded-xl p-4 flex gap-4 items-center mb-6 shadow-sm">
            <Icon name="stepper/alert_box" class="w-8 h-8" />
            <p class="text-white font-medium">File Anda Ditolak, silahkan hapus riwayat unggahan dan lakukan pengiriman ulang file.</p>
        </div>

        <!-- Dokumen Pendukung (Dropzone) -->
        <div v-if="props.status_approval !== 'pending' && props.status_approval !== 'approved' && props.status_approval !== 'rejected'">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Dokumen Pendukung</h3>
            <div class="bg-white rounded-xl shadow-card p-6">
                <!-- Hitung sisa kuota file -->
                <DropzoneUpload
                    v-model="form.dokumen_pendukung"
                    :maxFiles="props.batasan_upload.maksimal_file - props.riwayat_upload.length"
                    :accept="props.batasan_upload.tipe_diizinkan.join(', ')"
                />
            </div>
        </div>

        <!-- Riwayat Upload (Tabel) -->
        <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-4 mt-6">Riwayat Upload</h3>
            <div class="bg-white rounded-[15px] shadow-card overflow-hidden border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-table-header text-white font-medium">
                        <tr class="divide-x divide-blue-800/50">
                            <th class="px-6 py-4">Nama Dokumen</th>
                            <th class="px-6 py-4 text-center">Hari / Tanggal</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-if="props.riwayat_upload.length === 0" class="bg-white divide-x divide-gray-200">
                            <td class="px-6 py-8 text-center text-gray-500 font-medium">
                                Belum ada dokumen
                            </td>
                            <td class="px-6 py-8 text-center text-gray-500 font-medium">-</td>
                            <td class="px-6 py-8 text-center text-gray-500 font-medium">-</td>
                            <td class="px-6 py-8 text-center text-gray-500 font-medium">-</td>
                        </tr>
                        <tr v-for="file in props.riwayat_upload" :key="file.id_file" class="bg-white divide-x divide-gray-200">
                            <td class="px-6 py-4 font-medium text-gray-900">{{ file.nama_dokumen }}</td>
                            <td class="px-6 py-4 text-center text-gray-600">{{ file.tanggal_upload }}</td>
                            <td class="px-6 py-4 text-center">
                                <StatusBadge :status="file.status_file" />
                            </td>
                            <td class="px-6 py-4 flex justify-center gap-3">
                                <a :href="file.url_file" target="_blank" class="p-2 hover:bg-gray-100 rounded-lg transition-colors" title="Lihat">
                                    <Icon name="stepper/action_eye" class="w-5 h-5 opacity-70" />
                                </a>
                                <button v-if="file.can_delete" @click="deleteFile(file.id_file)" class="p-2 hover:bg-danger/10 rounded-lg transition-colors" title="Hapus">
                                    <Icon name="stepper/action_trash" class="w-5 h-5 text-danger" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        </div>

        <!-- Tombol Aksi Bawah -->
        <div v-if="props.status_approval !== 'pending' && props.status_approval !== 'approved'" class="flex justify-end gap-4 mt-2">
            <button @click="deleteAllFiles" v-if="props.riwayat_upload.length > 0" class="px-6 py-2.5 text-sm font-medium text-gray-600 hover:text-danger hover:bg-danger/10 rounded-lg transition-colors">
                Hapus
            </button>
            <button
                @click="openConfirmModal"
                :disabled="form.processing || form.dokumen_pendukung.length !== (props.batasan_upload.maksimal_file - props.riwayat_upload.length)"
                class="px-8 py-2.5 bg-primary text-white rounded-lg text-sm font-medium hover:bg-blue-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <span v-if="form.processing">Mengirim...</span>
                <span v-else>Kirim</span>
            </button>
        </div>

        <!-- Modal Konfirmasi Kirim -->
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50">
            <div class="bg-white rounded-2xl w-full max-w-sm p-8 text-center shadow-2xl transform transition-all">
                <div class="w-16 h-16 mx-auto mb-4 bg-success rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Konfirmasi</h3>
                <p class="text-gray-600 mb-8 text-sm">Apakah Anda yakin ingin mengirim file ini?</p>

                <div class="flex justify-center gap-4">
                    <button
                        @click="showConfirmModal = false"
                        class="px-8 py-2.5 rounded-lg border border-danger text-danger font-medium hover:bg-red-50 transition-colors"
                    >
                        Tidak
                    </button>
                    <button
                        @click="submitFiles"
                        class="px-8 py-2.5 rounded-lg bg-success text-white font-medium hover:bg-green-600 transition-colors"
                    >
                        Kirim
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50">
            <div class="bg-white rounded-2xl w-full max-w-sm p-8 text-center shadow-2xl transform transition-all">
                <div class="w-16 h-16 mx-auto mb-4 bg-danger rounded-full flex items-center justify-center">
                    <Icon name="stepper/alert_box" class="w-8 h-8 text-white" />
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Hapus Dokumen?</h3>
                <p class="text-gray-600 mb-8 text-sm">
                    {{ deleteTarget === 'all' ? 'Apakah Anda yakin ingin menghapus semua dokumen dalam riwayat unggahan ini?' : 'Apakah Anda yakin ingin menghapus dokumen ini?' }}
                </p>

                <div class="flex justify-center gap-4">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="px-6 py-2.5 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeDelete"
                        class="px-6 py-2.5 rounded-lg bg-danger text-white font-medium hover:bg-red-600 transition-colors"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Alert (Error) -->
        <div v-if="showAlertModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50">
            <div class="bg-white rounded-2xl w-full max-w-sm p-8 text-center shadow-2xl transform transition-all">
                <div class="w-16 h-16 mx-auto mb-4 bg-danger rounded-full flex items-center justify-center">
                    <Icon name="stepper/alert_box" class="w-8 h-8 text-white" />
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Peringatan</h3>
                <p class="text-gray-600 mb-8 text-sm whitespace-pre-line">{{ alertMessage }}</p>

                <div class="flex justify-center">
                    <button
                        @click="showAlertModal = false"
                        class="px-8 py-2.5 rounded-lg bg-danger text-white font-medium hover:bg-red-600 transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
