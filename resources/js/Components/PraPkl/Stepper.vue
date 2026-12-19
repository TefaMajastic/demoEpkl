<script setup>
import { computed } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    currentStep: {
        type: Number,
        required: true
    },
    statusApproval: {
        type: String,
        default: null
    }
});

const steps = [
    { num: 1, label: 'Penyerahan File', icon: 'stepper_file' },
    { num: 2, label: 'Review Kaprodi', icon: 'stepper_review' },
    { num: 3, label: 'Daftar Perusahaan', icon: 'stepper_building' },
    { num: 4, label: 'Review surat Izin OrangTua', icon: 'stepper_surat' },
    { num: 5, label: 'Siap PKL', icon: 'stepper_siap' }
];

const getIconClass = (stepNum) => {
    // Jika currentStep = 3 dan status = rejected, berarti penolakan terjadi di Step 4 (Review Surat).
    // Maka step 4 dimerahkan, step 3 jadi aktif biasa (biru) karena user harus memilih ulang perusahaan.
    const isRejectedFromPhase4 = props.currentStep === 3 && props.statusApproval === 'rejected';

    if (isRejectedFromPhase4) {
        if (stepNum === 4) return 'bg-[#FF0000] text-white'; // Step 4 merah
        if (stepNum === 3) return 'bg-primary text-white'; // Step 3 aktif (biru)
        if (props.currentStep > stepNum) return 'bg-success text-white';
        return 'bg-gray-200 text-gray-400';
    }

    if (props.currentStep > stepNum) {
        return 'bg-success text-white'; // Sudah terlewati -> Hijau
    } else if (props.currentStep === stepNum) {
        if (props.statusApproval === 'rejected') {
            return 'bg-[#FF0000] text-white'; // Ditolak -> Merah
        }
        return 'bg-primary text-white'; // Sedang aktif -> Biru
    }
    return 'bg-gray-200 text-gray-400'; // Inactive -> Abu-abu
};
</script>

<template>
    <div class="bg-white rounded-xl shadow-card mb-6">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-bold text-gray-900">Validasi Dokumen</h2>
        </div>
        
        <div class="p-6 relative">
            <!-- Garis horizontal di belakang (sejajar tengah icon w-14/h-14 -> 56px/2 = 28px -> top-7) -->
            <div class="absolute top-[52px] left-8 right-8 h-[1px] bg-gray-200 z-0 hidden sm:block"></div>
            
            <div class="flex justify-between relative z-10">
                <div 
                    v-for="step in steps" 
                    :key="step.num"
                    class="flex flex-col items-center flex-1"
                >
                    <div 
                        class="w-14 h-14 rounded-full flex items-center justify-center mb-3 transition-colors duration-300 shadow-sm"
                        :class="getIconClass(step.num)"
                    >
                        <Icon :name="`stepper/${step.icon}`" class="w-6 h-6 brightness-0" :class="{ 'invert': props.currentStep >= step.num, 'opacity-40': props.currentStep < step.num }" />
                    </div>
                    <span class="text-xs font-medium text-center" :class="props.currentStep >= step.num ? 'text-gray-900' : 'text-gray-400'">
                        {{ step.label }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
