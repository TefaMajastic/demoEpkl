<script setup>
import { Head } from '@inertiajs/vue3';
import Stepper from '@/Components/PraPkl/Stepper.vue';
import Fase1Upload from './Partials/Fase1Upload.vue';
import Fase3PilihPerusahaan from './Partials/Fase3PilihPerusahaan.vue';
import Fase4Upload from './Partials/Fase4Upload.vue';
import Fase5SiapPkl from './Partials/Fase5SiapPkl.vue';

const props = defineProps({
    step_aktif: {
        type: Number,
        required: true
    },
    // Props Fase 1, 2, 4
    status_approval: String,
    catatan_penolakan: String,
    url_template_izin: String,
    url_template_pengantar: String,
    batasan_upload: Object,
    riwayat_upload: Array,
    
    // Props Fase 3 (Nanti)
    kategori_industri: Array,
    daftar_perusahaan: Array,
    
    // Props Fase 5 (Nanti)
    detail_penempatan: Object,
    url_panduan_pkl: String
});
</script>

<template>
    <Head title="Pra-PKL | Validasi Dokumen" />
    
    <!-- Idealnya dibungkus dengan AppLayout (Layout/AppLayout.vue), 
         untuk sekarang kita gunakan min-h-screen bg-background -->
    <div class="min-h-screen bg-background py-10 px-4 sm:px-6 lg:px-8 font-sans text-gray-900">
        <div class="max-w-4xl mx-auto">
            
            <!-- Stepper Global -->
            <Stepper 
                :current-step="props.step_aktif" 
                :status-approval="props.status_approval"
            />
            
            <!-- Konten Dinamis Berdasarkan Fase -->
            
            <!-- Fase 1 & 2: Penyerahan File & Review Kaprodi -->
            <div v-if="props.step_aktif === 1 || props.step_aktif === 2">
                <Fase1Upload 
                    :status_approval="props.status_approval"
                    :catatan_penolakan="props.catatan_penolakan"
                    :batasan_upload="props.batasan_upload"
                    :riwayat_upload="props.riwayat_upload"
                />
            </div>
            
            <!-- Fase 3: Pilih Perusahaan -->
            <div v-else-if="props.step_aktif === 3">
                <Fase3PilihPerusahaan 
                    :status_approval="props.status_approval"
                    :catatan_penolakan="props.catatan_penolakan"
                />
            </div>
            
            <!-- Fase 4: Validasi Lanjutan -->
            <div v-else-if="props.step_aktif === 4">
                <Fase4Upload 
                    :status_approval="props.status_approval"
                    :catatan_penolakan="props.catatan_penolakan"
                    :batasan_upload="props.batasan_upload"
                    :riwayat_upload="props.riwayat_upload"
                    :url_template_izin="props.url_template_izin"
                    :url_template_pengantar="props.url_template_pengantar"
                />
            </div>
            
            <!-- Fase 5: Siap PKL -->
            <div v-else-if="props.step_aktif === 5">
                <Fase5SiapPkl 
                    :detail_penempatan="props.detail_penempatan"
                    :url_panduan_pkl="props.url_panduan_pkl"
                />
            </div>

        </div>
    </div>
</template>
