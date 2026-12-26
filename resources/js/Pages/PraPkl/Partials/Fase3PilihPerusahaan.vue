<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    status_approval: String,
    catatan_penolakan: String
});

const isLoading = ref(true);
const isDetailLoading = ref(false);

const kategoriTersedia = ref([]);
const daftarPerusahaan = ref([]);
const activeCategory = ref('Semua Kategori');

const selectedCompany = ref(null);

// Modal & error state
const showConfirmModal = ref(false);
const pendingCompanyId = ref(null);
const pendingCompanyName = ref('');
const errorMessage = ref('');

const fetchDaftarPerusahaan = async () => {
    isLoading.value = true;
    try {
        const response = await axios.get('/prapkl/perusahaan');
        kategoriTersedia.value = response.data.kategori_tersedia || [];
        daftarPerusahaan.value = response.data.daftar_perusahaan || [];
    } catch (error) {
        console.error("Gagal memuat daftar perusahaan:", error);
    } finally {
        isLoading.value = false;
    }
};

const fetchDetailPerusahaan = async (id_perusahaan) => {
    isDetailLoading.value = true;
    errorMessage.value = '';
    try {
        const response = await axios.get(`/prapkl/perusahaan/${id_perusahaan}`);
        selectedCompany.value = response.data;
    } catch (error) {
        console.error("Gagal memuat detail perusahaan:", error);
        errorMessage.value = "Gagal memuat detail perusahaan. Silakan coba lagi.";
    } finally {
        isDetailLoading.value = false;
    }
};

const goBackToGrid = () => {
    selectedCompany.value = null;
};

const selectCategory = (kat) => {
    activeCategory.value = kat;
};

const filteredPerusahaan = computed(() => {
    if (activeCategory.value === 'Semua Kategori') {
        return daftarPerusahaan.value;
    }
    return daftarPerusahaan.value.filter(p => p.bidang_usaha === activeCategory.value);
});

onMounted(() => {
    fetchDaftarPerusahaan();
});

// Aksi trigger modal
const pilihPerusahaanAction = (id_perusahaan, nama_perusahaan) => {
    pendingCompanyId.value = id_perusahaan;
    pendingCompanyName.value = nama_perusahaan;
    showConfirmModal.value = true;
};

const closeConfirmModal = () => {
    showConfirmModal.value = false;
    pendingCompanyId.value = null;
    pendingCompanyName.value = '';
};

// Eksekusi API saat user setuju di Modal
const executePilihPerusahaan = () => {
    if (!pendingCompanyId.value) return;
    
    axios.post('/prapkl/pilih-perusahaan', { id_perusahaan: pendingCompanyId.value })
        .then(res => {
            closeConfirmModal();
            router.reload();
        })
        .catch(err => {
            console.error(err);
            closeConfirmModal();
            errorMessage.value = err.response?.data?.error || "Gagal memilih perusahaan.";
        });
};
</script>

<template>
    <div class="flex flex-col gap-6">
        
        <div
            v-if="errorMessage"
            class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex items-center justify-between gap-3"
        >
            <span>{{ errorMessage }}</span>
            <button type="button" @click="errorMessage = ''" class="text-xs font-semibold text-red-600 hover:underline shrink-0">
                Tutup
            </button>
        </div>

        <!-- Alert Status Ditolak -->
        <div v-if="props.status_approval === 'rejected'" class="bg-[#FF0000] rounded-xl p-4 flex gap-4 items-start mb-6 shadow-sm text-white">
            <Icon name="stepper/alert_box" class="w-6 h-6 flex-shrink-0 mt-0.5" />
            <div class="flex flex-col gap-1">
                <p class="font-bold">Pengajuan Anda sebelumnya ditolak!</p>
                <p class="text-white/90 text-sm font-medium">Alasan Penolakan: {{ props.catatan_penolakan || 'Tidak ada catatan' }}</p>
                <p class="text-white/80 text-sm mt-1">Semua dokumen penempatan yang sebelumnya Anda unggah telah dibatalkan. Silakan pilih kembali perusahaan mitra untuk mengajukan penempatan baru.</p>
            </div>
        </div>

        <!-- TAMPILAN GRID (DAFTAR PERUSAHAAN) -->
        <div v-if="!selectedCompany" class="animate-fade-in">
            <!-- Header Teks -->
            <div class="mb-8 text-center sm:text-left">
                <h3 class="text-2xl font-bold text-primary mb-3">Pilih Penempatan Perusahaan</h3>
                <p class="text-gray-700 leading-relaxed max-w-4xl">
                    Selamat! Dokumen PKL Anda telah diverifikasi. Anda sekarang dapat menelusuri dan memilih salah satu perusahaan mitra berikut untuk penempatan magang Anda.
                </p>
            </div>

            <!-- Filter Kategori -->
            <div class="flex flex-wrap gap-3 mb-8">
                <button 
                    v-for="kat in kategoriTersedia" 
                    :key="kat"
                    @click="selectCategory(kat)"
                    :class="[
                        'px-5 py-2.5 rounded-full text-sm font-semibold transition-all duration-200 border',
                        activeCategory === kat 
                            ? 'bg-primary text-white border-primary shadow-md' 
                            : 'bg-white text-gray-600 border-gray-300 hover:border-primary hover:text-primary'
                    ]"
                >
                    {{ kat }}
                </button>
            </div>

            <!-- Loading Skeleton -->
            <div v-if="isLoading" class="flex justify-center py-10">
                <div class="w-10 h-10 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
            </div>

            <!-- Empty State -->
            <div v-else-if="filteredPerusahaan.length === 0" class="bg-white rounded-xl shadow-card p-10 text-center">
                <Icon name="stepper/building_empty" class="w-20 h-20 mx-auto mb-4 opacity-50" />
                <h4 class="text-lg font-semibold text-gray-800">Tidak ada perusahaan tersedia</h4>
                <p class="text-gray-500">Belum ada mitra perusahaan untuk kategori ini.</p>
            </div>

            <!-- Grid Perusahaan -->
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <div 
                    v-for="p in filteredPerusahaan" 
                    :key="p.id_perusahaan" 
                    class="bg-white rounded-xl border border-gray-100 shadow-card p-5 hover:shadow-lg transition-shadow duration-300 flex flex-col h-full"
                >
                    <!-- Header Kartu -->
                    <div class="flex items-start gap-4 mb-4">
                        <div class="w-14 h-14 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0 overflow-hidden border border-gray-100">
                            <img v-if="p.icon_url" :src="p.icon_url" class="w-full h-full object-cover" />
                            <Icon v-else name="stepper/building_default" class="w-8 h-8 text-primary opacity-50" />
                        </div>
                        <div>
                            <h4 class="text-md font-bold text-gray-900 leading-tight mb-1">{{ p.nama_perusahaan }}</h4>
                            <div class="flex flex-col gap-1 mt-2">
                                <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                    <Icon name="stepper/icon_kategori" class="w-3.5 h-3.5" />
                                    <span class="truncate">{{ p.bidang_usaha }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                    <Icon name="stepper/icon_lokasi" class="w-3.5 h-3.5" />
                                    <span class="truncate">{{ p.lokasi }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                    <Icon name="stepper/icon_kuota" class="w-3.5 h-3.5" />
                                    <span class="truncate">{{ p.slot_tersisa }} Slot Tersisa</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="mt-auto pt-4 flex flex-col gap-2">
                        <button 
                            @click="pilihPerusahaanAction(p.id_perusahaan, p.nama_perusahaan)"
                            class="w-full py-2 bg-blue-100 text-primary font-semibold rounded-lg text-sm hover:bg-primary hover:text-white transition-colors"
                        >
                            Pilih Perusahaan
                        </button>
                        <button 
                            @click="fetchDetailPerusahaan(p.id_perusahaan)"
                            class="w-full py-2 bg-white border border-primary text-primary font-semibold rounded-lg text-sm hover:bg-blue-50 transition-colors"
                        >
                            <span v-if="isDetailLoading">Memuat...</span>
                            <span v-else>Lihat Detail</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAMPILAN DETAIL PERUSAHAAN -->
        <div v-else class="animate-fade-in flex flex-col gap-6">
            
            <!-- Header Kembali -->
            <div class="bg-white rounded-xl shadow-card p-4">
                <button @click="goBackToGrid" class="flex items-center gap-2 text-primary font-semibold text-sm hover:text-blue-700 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Pilih Kembali Perusahaan
                </button>
            </div>

            <!-- Profil Header -->
            <div class="bg-white rounded-xl shadow-card p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <h5 class="text-xs font-bold text-primary mb-2 uppercase tracking-wider">Profil Perusahaan</h5>
                    <h2 class="text-3xl font-extrabold text-gray-900 leading-tight">
                        {{ selectedCompany.nama_perusahaan }}
                    </h2>
                </div>
                <div class="bg-blue-50 text-gray-900 px-4 py-2 rounded-lg font-semibold text-sm whitespace-nowrap self-start md:self-auto">
                    {{ selectedCompany.bidang_usaha }}
                </div>
            </div>

            <!-- Konten Utama Detail -->
            <div class="bg-white rounded-xl shadow-card p-8">
                
                <!-- Deskripsi Pekerjaan -->
                <div class="mb-10">
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Deskripsi Pekerjaan</h3>
                    <p class="text-gray-600 leading-relaxed text-justify">
                        {{ selectedCompany.deskripsi || 'Tidak ada deskripsi tersedia untuk perusahaan ini.' }}
                    </p>
                </div>

                <hr class="border-gray-100 mb-10" />

                <!-- Lokasi Pekerjaan -->
                <div class="mb-10">
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Lokasi Pekerjaan</h3>
                    <div class="flex flex-col lg:flex-row gap-8">
                        <div class="flex-1">
                            <p class="text-gray-600 leading-relaxed">
                                {{ selectedCompany.alamat_lengkap || 'Alamat tidak tersedia.' }}
                            </p>
                        </div>
                        <div class="flex-1">
                            <div class="w-full h-48 bg-gray-200 rounded-xl overflow-hidden shadow-inner border border-gray-200 flex items-center justify-center">
                                <!-- Placeholder Peta -->
                                <div class="text-gray-400 flex flex-col items-center">
                                    <svg class="w-10 h-10 mb-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                                    <span class="text-sm font-medium">Peta Lokasi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100 mb-10" />

                <!-- Benefit & Keahlian -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-10 mb-10">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 mb-4">Benefit</h3>
                        <div v-if="selectedCompany.benefit && selectedCompany.benefit.length > 0" class="flex flex-wrap gap-2">
                            <span 
                                v-for="(ben, idx) in selectedCompany.benefit" 
                                :key="idx"
                                class="px-3 py-1.5 bg-[#E8F0FE] text-gray-800 rounded-md text-sm font-medium"
                            >
                                {{ ben }}
                            </span>
                        </div>
                        <p v-else class="text-gray-500 italic text-sm">Tidak ada benefit dicantumkan.</p>
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-gray-900 mb-4">Keahlian</h3>
                        <div v-if="selectedCompany.keahlian && selectedCompany.keahlian.length > 0" class="flex flex-wrap gap-2">
                            <span 
                                v-for="(skill, idx) in selectedCompany.keahlian" 
                                :key="idx"
                                class="px-3 py-1.5 bg-[#E8F0FE] text-gray-800 rounded-md text-sm font-medium"
                            >
                                {{ skill }}
                            </span>
                        </div>
                        <p v-else class="text-gray-500 italic text-sm">Tidak ada keahlian khusus yang diminta.</p>
                    </div>
                </div>

                <hr class="border-gray-100 mb-10" />

                <!-- Hubungi Kami -->
                <div>
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Hubungi Kami :</h3>
                    <div class="flex flex-wrap gap-4">
                        <!-- Kotak Email -->
                        <div class="w-64 bg-[#E8F0FE] rounded-xl p-4 flex items-center gap-4">
                            <Icon name="stepper/icon_email" class="w-8 h-8 flex-shrink-0" />
                            <div class="overflow-hidden">
                                <p class="text-xs text-primary font-semibold mb-0.5">Email Perusahaan</p>
                                <p class="text-sm text-gray-900 font-medium truncate">{{ selectedCompany.kontak?.email || 'Tidak tersedia' }}</p>
                            </div>
                        </div>

                        <!-- Kotak Telepon -->
                        <div class="w-64 bg-[#E8F0FE] rounded-xl p-4 flex items-center gap-4">
                            <Icon name="stepper/icon_phone" class="w-8 h-8 flex-shrink-0" />
                            <div class="overflow-hidden">
                                <p class="text-xs text-primary font-semibold mb-0.5">Telepon Perusahaan</p>
                                <p class="text-sm text-gray-900 font-medium truncate">{{ selectedCompany.kontak?.telepon || 'Tidak tersedia' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100 my-10" />

                <!-- Tombol Aksi Pilih -->
                <div class="flex justify-end">
                    <button 
                        @click="pilihPerusahaanAction(selectedCompany.id_perusahaan, selectedCompany.nama_perusahaan)"
                        class="px-8 py-3 bg-primary text-white font-bold rounded-lg hover:bg-blue-600 transition-colors shadow-sm"
                    >
                        Pilih Perusahaan
                    </button>
                </div>

            </div>
        </div>

        <!-- Modal Konfirmasi -->
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50 animate-fade-in">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto bg-blue-100 rounded-full mb-4">
                        <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold text-center text-gray-900 mb-2">Konfirmasi Pilihan</h3>
                    <p class="text-center text-gray-600 mb-6">
                        Apakah Anda yakin ingin memilih perusahaan <span class="font-bold text-gray-900">{{ pendingCompanyName }}</span>? 
                        <br/><br/>
                        <span class="text-sm text-red-600 font-semibold">Perhatian: Anda tidak dapat mengubah pilihan ini kembali kecuali jika pengajuan Anda ditolak oleh guru/kaprodi.</span>
                    </p>
                    <div class="flex gap-3">
                        <button @click="closeConfirmModal" class="flex-1 px-4 py-2.5 bg-gray-100 text-gray-700 font-bold rounded-lg hover:bg-gray-200 transition-colors">
                            Batal
                        </button>
                        <button @click="executePilihPerusahaan" class="flex-1 px-4 py-2.5 bg-primary text-white font-bold rounded-lg hover:bg-blue-600 transition-colors">
                            Ya, Lanjutkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.4s ease-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
