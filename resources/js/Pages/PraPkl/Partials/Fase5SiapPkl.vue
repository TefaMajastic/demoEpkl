<script setup>
import { computed } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    detail_penempatan: {
        type: Object,
        default: () => ({})
    },
    url_panduan_pkl: {
        type: String,
        default: '#'
    }
});

const info = computed(() => {
    return props.detail_penempatan || {
        nama_perusahaan: 'Nama Perusahaan',
        lokasi: 'Lokasi tidak tersedia',
        icon_url: null,
        bidang_diperoleh: 'Tidak spesifik',
        nama_mentor: 'Belum Ditentukan',
        posisi_mentor: 'Mentor PKL',
        waktu_magang: '6 Bulan',
        periode_magang: 'Menunggu Jadwal'
    };
});
</script>

<template>
    <div class="flex flex-col gap-6 animate-fade-in">
        
        <!-- Header Section -->
        <div class="bg-white rounded-t-xl rounded-b-md shadow-card">
            <div class="p-6 border-b border-gray-100 flex items-center gap-3">
                <Icon name="stepper/info_circle" class="w-7 h-7" />
                <h2 class="text-xl font-bold text-gray-900">Detail Penempatan PKL</h2>
            </div>
            
            <div class="p-6">
                <!-- Grid Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    
                    <!-- Card 1: Nama Perusahaan -->
                    <div class="bg-[#F0F7FF] rounded-xl p-5 flex flex-col gap-3">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Perusahaan</p>
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-white rounded-full flex-shrink-0 flex items-center justify-center overflow-hidden border border-gray-200 shadow-sm">
                                <img v-if="info.icon_url" :src="info.icon_url" class="w-full h-full object-cover" />
                                <svg v-else class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-lg font-bold text-gray-900 truncate">{{ info.nama_perusahaan }}</h4>
                                <p class="text-xs font-semibold text-gray-600 truncate mt-0.5">{{ info.lokasi }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Nama Mentor -->
                    <div class="bg-[#F0F7FF] rounded-xl p-5 flex flex-col gap-3">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Mentor</p>
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-white rounded-full flex-shrink-0 flex items-center justify-center border border-gray-200 shadow-sm">
                                <span class="text-primary font-extrabold text-xl">{{ (info.nama_mentor || 'BD').substring(0,2).toUpperCase() }}</span>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-lg font-bold text-gray-900 truncate">{{ info.nama_mentor || 'Belum Ditentukan' }}</h4>
                                <p class="text-xs font-semibold text-gray-600 truncate mt-0.5">{{ info.posisi_mentor || 'Mentor Perusahaan' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Waktu Magang -->
                    <div class="bg-[#F0F7FF] rounded-xl p-5 flex flex-col gap-3">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Waktu Magang</p>
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-[#0A4A76] rounded-full flex-shrink-0 flex items-center justify-center shadow-sm">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-lg font-bold text-gray-900 truncate">{{ info.waktu_magang }}</h4>
                                <p class="text-xs font-semibold text-gray-600 truncate mt-0.5">{{ info.periode_magang }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Bidang Diperoleh -->
                    <div class="bg-[#F0F7FF] rounded-xl p-5 flex flex-col gap-3">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Bidang Diperoleh</p>
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-[#415C9C] rounded-full flex-shrink-0 flex items-center justify-center shadow-sm">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"></path></svg>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-lg font-bold text-gray-900 truncate">{{ info.bidang_diperoleh }}</h4>
                                <p class="text-xs font-semibold text-gray-600 truncate mt-0.5">Penempatan Role</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Panduan Awal PKL Banner -->
        <div class="bg-[#3A6CE5] rounded-xl p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 shadow-lg relative overflow-hidden">
            <!-- Decorative circle -->
            <div class="absolute -right-10 -top-10 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl"></div>
            
            <div class="relative z-10 max-w-lg">
                <h3 class="text-2xl font-bold text-white mb-2">Panduan Awal PKL</h3>
                <p class="text-blue-100 text-sm sm:text-base leading-relaxed">
                    Sebelum mulai bekerja, pastikan Anda telah membaca buku panduan teknis atau mengunduhnya.
                </p>
            </div>
            
            <a
                v-if="url_panduan_pkl && url_panduan_pkl !== '#'"
                :href="url_panduan_pkl"
                target="_blank"
                rel="noopener"
                class="relative z-10 flex-shrink-0 px-6 py-3 bg-[#E8F2FF] text-[#3A6CE5] font-bold rounded-lg shadow hover:bg-white transition-colors flex items-center gap-2"
            >
                Download Panduan
            </a>
            <span
                v-else
                class="relative z-10 flex-shrink-0 px-5 py-3 bg-white/15 text-white/90 text-sm font-semibold rounded-lg border border-white/25"
            >
                Panduan belum tersedia
            </span>
        </div>
        
    </div>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.5s ease-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
