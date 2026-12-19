<script setup>
import { ref } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => []
    },
    maxFiles: {
        type: Number,
        default: 2
    },
    accept: {
        type: String,
        default: 'image/jpeg, image/png, application/pdf'
    },
    maxSizeMb: {
        type: Number,
        default: 2
    }
});

const emit = defineEmits(['update:modelValue']);

const fileInput = ref(null);
const showAlertModal = ref(false);
const alertMessage = ref('');

const showError = (msg) => {
    alertMessage.value = msg;
    showAlertModal.value = true;
};

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files);
    addFiles(files);
    // Reset nilai input file agar bisa memilih file yang sama lagi jika dihapus
    if (fileInput.value) fileInput.value.value = '';
};

const handleDrop = (event) => {
    const files = Array.from(event.dataTransfer.files);
    addFiles(files);
};

const addFiles = (files) => {
    if (props.modelValue.length + files.length > props.maxFiles) {
        showError(`Aturan Pengunggahan: Anda tidak bisa mengunggah lebih dari ${props.maxFiles} file secara bersamaan.`);
        return;
    }
    
    for (let file of files) {
        if (file.size > props.maxSizeMb * 1024 * 1024) {
            showError(`Aturan Pengunggahan: Ukuran file "${file.name}" ditolak karena melebihi batas maksimal ${props.maxSizeMb} MB.`);
            return;
        }
    }
    
    const newFiles = [...props.modelValue, ...files];
    emit('update:modelValue', newFiles);
};

const removeFile = (index) => {
    const newFiles = [...props.modelValue];
    newFiles.splice(index, 1);
    emit('update:modelValue', newFiles);
};

const openFileDialog = () => {
    fileInput.value.click();
};

const formatSize = (bytes) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};
</script>

<template>
    <div class="w-full">
        <!-- Area Dropzone (Hanya tampil jika BELUM ADA file yang dipilih sama sekali) -->
        <div 
            v-if="props.modelValue.length === 0"
            @dragover.prevent
            @drop.prevent="handleDrop"
            class="w-full rounded-xl border border-gray-300 bg-background flex flex-col items-center justify-center p-8 mb-4 hover:bg-gray-200 transition-colors cursor-pointer"
            @click="openFileDialog"
        >
            <!-- Ikon Awan -->
            <Icon name="stepper/dropzone_cloud" class="w-12 h-12 mb-4 opacity-70" />
            
            <p class="text-sm font-medium text-gray-700">Sertakan Bukti atau Masukkan Lampiran</p>
            <p class="text-xs text-gray-400 mt-1 mb-4">JPEG, PNG, PDF, up to 2 MB</p>
            
            <button 
                type="button" 
                @click.stop="openFileDialog"
                class="px-4 py-2 bg-white border border-gray-200 shadow-sm rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
                Temukan File
            </button>
        </div>

        <!-- Daftar File yang Dipilih -->
        <div v-if="props.modelValue.length > 0" class="flex flex-col gap-3">
            <div 
                v-for="(file, index) in props.modelValue" 
                :key="index"
                class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-xl"
            >
                <div class="flex items-center gap-4">
                    <Icon v-if="file.type === 'application/pdf'" name="stepper/file_pdf" class="w-8 h-8" />
                    <Icon v-else name="stepper/file_image" class="w-8 h-8" />
                    
                    <div>
                        <p class="text-sm font-semibold text-gray-800">{{ file.name }}</p>
                        <p class="text-xs text-gray-400">{{ formatSize(file.size) }}</p>
                    </div>
                </div>
                
                <button type="button" @click="removeFile(index)" class="p-2 text-danger hover:bg-red-50 rounded-lg">
                    <Icon name="stepper/action_trash" class="w-5 h-5" />
                </button>
            </div>
            
            <!-- Tombol Tambah File Tambahan (di bawah list) -->
            <div v-if="props.modelValue.length < props.maxFiles" class="mt-2">
                 <hr class="border-gray-200 mb-4" />
                 <div class="flex justify-center">
                     <button 
                        type="button" 
                        @click="openFileDialog"
                        class="text-sm font-medium text-gray-600 hover:text-gray-900"
                    >
                        Tambahkan File
                    </button>
                </div>
            </div>
        </div>

        <!-- Input File disembunyikan dan ditaruh di luar v-if agar selalu ada di DOM -->
        <input 
            ref="fileInput" 
            type="file" 
            class="hidden" 
            :accept="props.accept"
            multiple
            @change="handleFileSelect"
        />

        <!-- Modal Alert (Error) -->
        <div v-if="showAlertModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50">
            <div class="bg-white rounded-2xl w-full max-w-sm p-8 text-center shadow-2xl transform transition-all">
                <div class="w-16 h-16 mx-auto mb-4 bg-danger rounded-full flex items-center justify-center">
                    <Icon name="stepper/alert_box" class="w-8 h-8 text-white" />
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Peringatan</h3>
                <p class="text-gray-600 mb-8 text-sm">{{ alertMessage }}</p>
                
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
