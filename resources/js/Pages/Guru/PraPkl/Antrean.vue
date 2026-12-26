<script setup>
import { ref, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import axios from 'axios';

const props = defineProps({
    filters: Object,
    daftar_antrean: Object,
    guru_options: {
        type: Array,
        default: () => [],
    },
    default_guru_id: {
        type: Number,
        default: null,
    },
});

const searchQuery = ref(props.filters.search || '');
const filterStatus = ref(props.filters.status || '');
const filterKelas = ref(props.filters.kelas || '');
const filterAngkatan = ref(props.filters.angkatan || '');
const activeTahap = ref(props.filters.tahap || 1);

const isLoading = ref(false);
const showFilter = ref(false);

const applyFilters = () => {
    isLoading.value = true;
    router.get('/guru/antrean', {
        search: searchQuery.value,
        status: filterStatus.value,
        kelas: filterKelas.value,
        angkatan: filterAngkatan.value,
        tahap: activeTahap.value,
        per_page: 10 // Reset per_page when filtering
    }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => isLoading.value = false
    });
};

const isAllLoaded = computed(() => {
    return props.daftar_antrean.current_page >= props.daftar_antrean.last_page;
});

const togglePagination = () => {
    isLoading.value = true;
    let newPerPage = 10;

    if (!isAllLoaded.value) {
        newPerPage = props.daftar_antrean.data.length + 10;
    }

    router.get('/guru/antrean', {
        search: searchQuery.value,
        status: filterStatus.value,
        kelas: filterKelas.value,
        angkatan: filterAngkatan.value,
        tahap: activeTahap.value,
        per_page: newPerPage
    }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => isLoading.value = false
    });
};

watch(activeTahap, applyFilters);
watch([filterStatus, filterKelas, filterAngkatan], applyFilters);

let searchTimeout;
watch(searchQuery, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
});

const isDownloadActive = computed(() => {
    return !!(filterStatus.value || filterKelas.value || filterAngkatan.value);
});

const handleDownload = () => {
    if (!isDownloadActive.value) return;

    const params = new URLSearchParams({
        status: filterStatus.value || '',
        kelas: filterKelas.value || '',
        angkatan: filterAngkatan.value || '',
        tahap: activeTahap.value || 1,
        search: searchQuery.value || ''
    }).toString();

    window.open(`/guru/antrean/download?${params}`, '_blank');
};

// Accordion (Berkas detail)
const expandedId = ref(null);
const fileDetails = ref([]);
const isLoadingFiles = ref(false);

const toggleAccordion = async (id) => {
    if (expandedId.value === id) {
        expandedId.value = null;
        return;
    }

    expandedId.value = id;
    isLoadingFiles.value = true;
    fileDetails.value = [];

    try {
        const res = await axios.get(`/guru/berkas/${id}?tahap=${activeTahap.value}`);
        fileDetails.value = res.data.berkas;
    } catch (err) {
        console.error(err);
    } finally {
        isLoadingFiles.value = false;
    }
};

// Split Screen Review
const selectedReviewId = ref(null);
const reviewData = ref(null);
const isReviewLoading = ref(false);
const reviewForm = ref({
    keputusan: '',
    catatan: '',
    id_guru: props.default_guru_id || '',
});
const isSubmittingReview = ref(false);
const activeFileIdx = ref(0);
const reviewError = ref('');

const openReview = async (id) => {
    selectedReviewId.value = id;
    isReviewLoading.value = true;
    reviewError.value = '';
    expandedId.value = null; // Tutup accordion jika review terbuka

    try {
        const res = await axios.get(`/guru/review/${id}?tahap=${activeTahap.value}`, {
            headers: {
                Accept: 'application/json',
            },
        });
        reviewData.value = res.data;
        reviewForm.value.catatan = reviewData.value.catatan_sebelumnya || '';
        reviewForm.value.id_guru = reviewData.value.assigned_id_guru || props.default_guru_id || '';
        activeFileIdx.value = 0;
    } catch (err) {
        console.error(err);
        reviewError.value = 'Gagal memuat data review. Silakan coba lagi.';
        selectedReviewId.value = null;
    } finally {
        isReviewLoading.value = false;
    }
};

const closeReview = () => {
    selectedReviewId.value = null;
    reviewData.value = null;
    reviewError.value = '';
    reviewForm.value.keputusan = '';
    reviewForm.value.catatan = '';
    reviewForm.value.id_guru = props.default_guru_id || '';
};

const submitReview = async (keputusan) => {
    reviewError.value = '';
    if (keputusan === 'rejected' && !reviewForm.value.catatan.trim()) {
        reviewError.value = 'Mohon isi catatan penolakan terlebih dahulu.';
        return;
    }

    if (activeTahap.value === 2 && keputusan === 'approved' && !reviewForm.value.id_guru) {
        reviewError.value = 'Pilih Guru Pembimbing Sekolah terlebih dahulu sebelum menyetujui Tahap 2.';
        return;
    }

    isSubmittingReview.value = true;

    try {
        await axios.post('/guru/keputusan', {
            id: [selectedReviewId.value],
            tahap: activeTahap.value,
            keputusan: keputusan,
            catatan: reviewForm.value.catatan,
            id_guru: activeTahap.value === 2 && keputusan === 'approved'
                ? Number(reviewForm.value.id_guru)
                : null,
        });

        closeReview();
        applyFilters(); // Refresh antrean
    } catch (err) {
        console.error(err);
        const firstErr = err.response?.data?.errors
            ? Object.values(err.response.data.errors).flat()[0]
            : null;
        reviewError.value = firstErr || err.response?.data?.message || 'Gagal menyimpan keputusan. Silakan coba lagi.';
    } finally {
        isSubmittingReview.value = false;
    }
};
</script>

<template>
    <GuruLayout
        title="Verifikasi Pra-PKL"
        description="Periksa berkas persyaratan awal, pengajuan perusahaan, dan tetapkan guru pembimbing sekolah."
        breadcrumb="Verifikasi Pra-PKL"
        active-nav="pra-pkl"
    >
    <div class="bg-white rounded-[12px] border border-[#E0E7ED] font-sans text-gray-900 flex flex-col lg:flex-row overflow-hidden">

        <!-- BAGIAN KIRI: DAFTAR ANTREAN (Full width jika review tutup, menyusut jika buka) -->
        <div
            class="flex-1 transition-all duration-300 p-4 sm:p-6 overflow-y-auto"
            :class="selectedReviewId ? 'hidden lg:block lg:w-1/3' : 'w-full'"
        >
            <div
                v-if="reviewError"
                class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex items-center justify-between gap-3"
            >
                <span>{{ reviewError }}</span>
                <button
                    type="button"
                    @click="reviewError = ''"
                    class="text-xs font-semibold text-red-600 hover:underline shrink-0"
                >
                    Tutup
                </button>
            </div>
            <!-- TOP FILTER BAR -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6 flex transition-all duration-300"
                 :class="selectedReviewId ? 'flex-col gap-6' : 'flex-wrap gap-4 items-end justify-between'">

                <div class="flex" :class="selectedReviewId ? 'flex-col gap-6 w-full' : 'flex-wrap gap-4 items-center flex-1'">

                    <!-- Search -->
                    <div :class="selectedReviewId ? 'w-full' : 'relative flex-1 min-w-[200px] max-w-xs'">
                        <label class="block font-bold text-gray-900 mb-2 text-sm">Nama Siswa</label>
                        <div class="relative">
                            <Icon name="stepper/action_search" class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
                            <input type="text" v-model="searchQuery" placeholder="Masukkan nama siswa" class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-gray-300 text-sm focus:ring-primary focus:border-primary">
                        </div>
                    </div>

                    <!-- Dropdown Status -->
                    <div :class="selectedReviewId ? 'w-full' : 'min-w-[150px]'">
                        <label class="block font-bold text-gray-900 mb-2 text-sm">Status File</label>
                        <select v-model="filterStatus" class="w-full py-2.5 px-3 rounded-lg border border-gray-300 text-sm text-gray-700 bg-white focus:ring-primary focus:border-primary">
                            <option value="">Pilih Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </div>

                    <!-- Dropdown Kelas -->
                    <div :class="selectedReviewId ? 'w-full' : 'min-w-[150px]'">
                        <label class="block font-bold text-gray-900 mb-2 text-sm">Kelas</label>
                        <select v-model="filterKelas" class="w-full py-2.5 px-3 rounded-lg border border-gray-300 text-sm text-gray-700 bg-white focus:ring-primary focus:border-primary">
                            <option value="">Pilih Kelas</option>
                            <option v-for="kelas in props.filters.kelas_options" :key="kelas" :value="kelas">
                                {{ kelas }}
                            </option>
                        </select>
                    </div>

                    <!-- Dropdown Angkatan -->
                    <div :class="selectedReviewId ? 'w-full' : 'min-w-[150px]'">
                        <label class="block font-bold text-gray-900 mb-2 text-sm">Angkatan</label>
                        <select v-model="filterAngkatan" class="w-full py-2.5 px-3 rounded-lg border border-gray-300 text-sm text-gray-700 bg-white focus:ring-primary focus:border-primary">
                            <option value="">Pilih Angkatan</option>
                            <option v-for="angkatan in props.filters.angkatan_options" :key="angkatan" :value="angkatan">
                                {{ angkatan }}
                            </option>
                        </select>
                    </div>
                </div>

                <button
                    @click="handleDownload"
                    :disabled="!isDownloadActive"
                    :class="[
                        selectedReviewId ? 'w-full py-3' : 'px-6 py-2.5 h-[42px] mt-7',
                        isDownloadActive ? 'bg-[#0EA5E9] hover:bg-blue-500 text-white' : 'bg-gray-300 text-gray-500 cursor-not-allowed'
                    ]"
                    class="rounded-lg text-sm font-semibold transition-colors shrink-0">
                    Unduh File
                </button>
            </div>
            <!-- ANTREAN CONTAINER -->
            <div class="bg-[#EFF4FC] rounded-xl border border-[#D9E2F2] overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between p-5 border-b border-[#D9E2F2]">
                    <div class="flex items-center gap-4">
                        <input type="checkbox" class="w-5 h-5 rounded border-gray-300 text-primary">
                        <h2 class="text-lg font-bold text-gray-900">Antrean ({{ props.daftar_antrean.total }})</h2>
                    </div>
                </div>

                <!-- Tabs Tahap -->
                <div class="px-5 py-3 border-b border-[#D9E2F2] flex gap-4 bg-white">
                    <button
                        @click="activeTahap = 1"
                        class="px-8 py-1.5 rounded-full text-sm font-semibold border transition-colors"
                        :class="activeTahap === 1 ? 'border-primary text-primary' : 'border-gray-300 text-gray-600'"
                    >Tahap 1</button>
                    <button
                        @click="activeTahap = 2"
                        class="px-8 py-1.5 rounded-full text-sm font-semibold border transition-colors"
                        :class="activeTahap === 2 ? 'border-primary text-primary' : 'border-gray-300 text-gray-600'"
                    >Tahap 2</button>
                </div>

                <!-- LIST ANTREAN -->
                <div class="divide-y divide-[#D9E2F2] bg-white">
                    <div v-for="item in props.daftar_antrean.data" :key="item.id" class="flex flex-col">
                        <!-- Row Utama -->
                        <div class="flex flex-wrap sm:flex-nowrap items-center hover:bg-gray-50 transition-all duration-300 cursor-pointer group"
                             :class="selectedReviewId ? 'p-3 gap-3' : 'p-4 sm:p-5 gap-3 sm:gap-6'">
                            <input type="checkbox" class="rounded border-gray-300 text-primary transition-all duration-300 shrink-0"
                                   :class="selectedReviewId ? 'w-4 h-4' : 'w-4 h-4 sm:w-5 sm:h-5'">

                            <!-- Profile -->
                            <div class="bg-blue-100 text-primary rounded-lg flex items-center justify-center shrink-0 transition-all duration-300"
                                 :class="selectedReviewId ? 'w-9 h-9' : 'w-10 h-10 sm:w-12 sm:h-12'">
                                <svg fill="currentColor" viewBox="0 0 20 20" class="transition-all duration-300" :class="selectedReviewId ? 'w-5 h-5' : 'w-5 h-5 sm:w-6 sm:h-6'"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                            </div>

                            <!-- Text Info -->
                            <div class="flex-1 min-w-[140px]">
                                <h4 class="font-bold text-gray-900 truncate transition-all duration-300"
                                    :class="selectedReviewId ? 'text-sm' : 'text-base'">{{ item.profil_siswa.nama_lengkap }}</h4>
                                <p class="text-gray-600 truncate transition-all duration-300"
                                   :class="selectedReviewId ? 'text-[11px]' : 'text-sm'">{{ item.profil_siswa.jurusan }}</p>
                                <div class="flex items-center text-gray-400 mt-1 transition-all duration-300"
                                     :class="selectedReviewId ? 'gap-1 text-[10px]' : 'gap-1.5 text-xs'">
                                    <Icon name="stepper/info_clock" class="transition-all duration-300 shrink-0" :class="selectedReviewId ? 'w-3 h-3' : 'w-3.5 h-3.5'" />
                                    <span class="truncate">{{ item.waktu_submit }}</span>
                                </div>
                            </div>

                            <!-- Actions & Status -->
                            <div class="flex items-center justify-end w-full sm:w-auto shrink-0 transition-all duration-300"
                                 :class="selectedReviewId ? 'gap-2' : 'gap-3 sm:gap-6'">

                                <div class="transform transition-transform duration-300" :class="selectedReviewId ? 'scale-[0.80] origin-right' : ''">
                                    <StatusBadge :status="item.status_approval" />
                                </div>

                                <button type="button" @click="openReview(item.id)" class="text-gray-600 hover:text-primary transition-colors" :class="selectedReviewId ? 'p-1' : 'p-2'" title="Periksa Berkas" aria-label="Periksa Berkas">
                                    <Icon name="stepper/action_eye" class="transition-all duration-300" :class="selectedReviewId ? 'w-5 h-5' : 'w-6 h-6'" />
                                </button>

                                <button type="button" v-if="!selectedReviewId" @click="toggleAccordion(item.id)" class="p-2 text-gray-600 hover:text-primary transition-transform duration-200" :class="expandedId === item.id ? 'rotate-90' : ''" title="Lihat Rincian Berkas" aria-label="Lihat Rincian Berkas">
                                    <Icon name="stepper/action_arrow_right" class="w-5 h-5" />
                                </button>
                            </div>
                        </div>

                        <!-- Accordion Detail File -->
                        <div v-if="expandedId === item.id" class="bg-gray-50 p-6 border-t border-gray-100">
                            <div v-if="isLoadingFiles" class="text-center py-4 text-gray-500">Memuat berkas...</div>
                            <div v-else class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-x-auto">
                                <table class="w-full min-w-[560px] text-left text-sm">
                                    <thead class="bg-[#115E7C] text-white">
                                        <tr>
                                            <th class="px-6 py-4 font-semibold rounded-tl-xl">Nama File</th>
                                            <th class="px-6 py-4 font-semibold text-center">Tanggal Unggah</th>
                                            <th class="px-6 py-4 font-semibold text-center">Nama Tahap</th>
                                            <th class="px-6 py-4 font-semibold text-center rounded-tr-xl">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr v-for="file in fileDetails" :key="file.id_file">
                                            <td class="px-6 py-4 flex items-center gap-3">
                                                <div class="w-8 h-8 bg-red-50 text-red-500 rounded flex items-center justify-center">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                </div>
                                                <span class="font-bold text-gray-900">{{ file.nama_dokumen }}</span>
                                            </td>
                                            <td class="px-6 py-4 text-center font-bold text-gray-800">{{ file.tanggal_upload }}</td>
                                            <td class="px-6 py-4 text-center font-bold text-gray-800">{{ file.tahap }}</td>
                                            <td class="px-6 py-4 text-center">
                                                <span class="px-4 py-1.5 bg-[#D4F7DF] text-[#28A745] font-bold rounded-full text-xs">
                                                    {{ file.status }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr v-if="fileDetails.length === 0">
                                            <td colspan="4" class="px-6 py-6 text-center text-gray-500">Tidak ada berkas.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div v-if="props.daftar_antrean.data.length === 0" class="p-10 text-center text-gray-500">
                        Tidak ada antrean saat ini.
                    </div>
                </div>

                <!-- Footer -->
                <div v-if="props.daftar_antrean.total > 10" class="bg-[#EFF4FC] p-4 text-center border-t border-[#D9E2F2]">
                    <button @click="togglePagination" :disabled="isLoading" class="text-[#3A5B8B] font-bold text-sm flex items-center gap-2 mx-auto hover:text-blue-800 disabled:opacity-50 transition-colors">
                        {{ isAllLoaded ? 'Lihat Lebih Sedikit' : 'Lihat Semuanya' }}
                        <Icon name="stepper/action_arrow_right" class="w-5 h-5 transition-transform duration-300" :class="isAllLoaded ? '-rotate-90' : 'rotate-90'" />
                    </button>
                </div>
            </div>
        </div>

        <!-- BAGIAN KANAN: SPLIT SCREEN REVIEW -->
        <div
            v-if="selectedReviewId"
            class="w-full lg:w-2/3 min-h-[600px] lg:max-h-[calc(100vh-140px)] bg-gray-50 shadow-xl border-t lg:border-t-0 lg:border-l border-gray-200 flex flex-col transform transition-transform duration-300 translate-x-0"
        >
            <div v-if="isReviewLoading" class="flex-1 flex items-center justify-center">
                <div class="w-10 h-10 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
            </div>
            <div v-else-if="reviewData" class="flex-1 flex flex-col overflow-hidden">

                <!-- HEADER DOCUMENT INFO (FULL WIDTH MEMOTONG CATATAN) -->
                <div class="bg-white border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm z-20 shrink-0">
                    <div class="flex items-center gap-4">
                        <button @click="closeReview" class="p-2 text-gray-400 hover:text-gray-700 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </button>
                        <div class="pl-4 border-l border-gray-300">
                            <h3 class="font-bold text-gray-900 leading-tight">{{ reviewData.profil_siswa.nama_lengkap }}</h3>
                            <p class="text-xs text-gray-500">{{ reviewData.profil_siswa.jurusan }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- File Tabs -->
                        <div class="flex items-center gap-2 px-4 border-r border-gray-200">
                            <button v-for="(file, idx) in reviewData.berkas" :key="file.id_file" @click="activeFileIdx = idx" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors" :class="idx === activeFileIdx ? 'text-[#0EA5E9] bg-blue-50' : 'text-gray-600 hover:bg-gray-100'">
                                <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                {{ file.nama_dokumen }}
                            </button>
                        </div>
                        <div class="pl-2">
                            <span class="px-3 py-1 border border-[#B1E1FE] text-[#0EA5E9] bg-white rounded-full text-xs font-semibold flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0EA5E9]"></span>
                                Sedang Diperiksa
                            </span>
                        </div>
                    </div>
                </div>

                <!-- SPLIT SCREEN CONTENT -->
                <div class="flex-1 flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">
                    <!-- KOLOM TENGAH: VIEWER -->
                    <div class="flex-1 flex flex-col bg-[#F3F4F6]">
                        <!-- Viewer Area -->
                        <div class="flex-1 p-4 sm:p-8 overflow-y-auto flex items-start justify-center">
                            <div v-if="reviewData.berkas.length > 0" class="w-full h-full max-w-4xl flex justify-center">
                                <iframe v-if="reviewData.berkas[activeFileIdx].format.toLowerCase() === 'pdf'" :src="reviewData.berkas[activeFileIdx].url_file" class="w-full h-full min-h-[55vh] lg:min-h-[75vh] border-0 rounded shadow-lg bg-white"></iframe>
                                <img v-else :src="reviewData.berkas[activeFileIdx].url_file" class="max-w-full object-contain rounded shadow-lg bg-white" alt="Preview Dokumen">
                            </div>
                            <div v-else class="text-center text-gray-500 mt-20">
                                Tidak ada dokumen yang dilampirkan.
                            </div>
                        </div>
                    </div>

                    <!-- KOLOM KANAN: FORM CATATAN & KEPUTUSAN -->
                    <div class="w-full lg:w-80 bg-white border-t lg:border-t-0 lg:border-l border-gray-200 flex flex-col z-10 shadow-lg relative shrink-0">
                    <div class="p-6 border-b border-gray-100">
                        <h4 class="font-bold text-gray-900 text-lg">Catatan Review Guru</h4>
                        <p class="text-sm text-gray-500">Berikan Masukan untuk Siswa Magang</p>
                    </div>

                    <div class="p-6 flex-1 space-y-4">
                        <div v-if="activeTahap === 2">
                            <label class="block text-sm font-bold text-gray-700 mb-1.5">
                                Guru Pembimbing Sekolah <span class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="reviewForm.id_guru"
                                class="w-full border border-gray-300 rounded-lg p-2.5 text-sm bg-white focus:ring-primary focus:border-primary"
                            >
                                <option value="">Pilih guru pembimbing aktif</option>
                                <option
                                    v-for="guru in props.guru_options"
                                    :key="guru.id_guru"
                                    :value="guru.id_guru"
                                >
                                    {{ guru.nama_guru }} ({{ guru.jurusan }})
                                </option>
                            </select>
                            <p class="mt-1.5 text-xs text-gray-500">
                                Penempatan PKL aktif otomatis dibuat atas nama guru pembimbing ini setelah disetujui.
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Berikan Catatan</label>
                            <textarea
                                v-model="reviewForm.catatan"
                                rows="5"
                                placeholder="Berikan umpan balik kepada siswa..."
                                class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-primary focus:border-primary resize-none"
                            ></textarea>
                        </div>
                    </div>

                    <div class="p-6 border-t border-gray-200 bg-gray-50 flex flex-col gap-3 pb-8">
                        <template v-if="reviewData && reviewData.berkas && activeFileIdx < reviewData.berkas.length - 1">
                            <button
                                @click="activeFileIdx++"
                                class="w-full py-3 bg-[#0EA5E9] hover:bg-blue-600 text-white font-bold rounded-lg transition-colors"
                            >
                                Selanjutnya
                            </button>
                        </template>
                        <template v-else>
                            <button
                                @click="submitReview('approved')"
                                :disabled="isSubmittingReview"
                                class="w-full py-3 bg-[#A8A8A8] hover:bg-success text-white font-bold rounded-lg transition-colors"
                            >
                                Disetujui
                            </button>
                            <button
                                @click="submitReview('rejected')"
                                :disabled="isSubmittingReview"
                                class="w-full py-3 bg-white border-2 border-danger text-danger hover:bg-red-50 font-bold rounded-lg transition-colors"
                            >
                                Tidak Disetujui
                            </button>
                        </template>
                    </div>
                </div>
                <!-- End KOLOM KANAN -->
                </div>
                <!-- End SPLIT SCREEN CONTENT -->
            </div>
        </div>

    </div>
    </GuruLayout>
</template>
