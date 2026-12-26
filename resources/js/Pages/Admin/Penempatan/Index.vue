<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import PenempatanDetailModal from "./Partials/PenempatanDetailModal.vue";
import ConfirmKembalikanModal from "./Partials/ConfirmKembalikanModal.vue";
import UbahStatusPenempatanModal from "./Partials/UbahStatusPenempatanModal.vue";
import CatatPembatalanModal from "./Partials/CatatPembatalanModal.vue";

const props = defineProps({
    stats: { type: Object, required: true },
    items: { type: Array, default: () => [] },
    approvedPlacements: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    activeGurus: { type: Array, default: () => [] },
});

const searchQuery = ref("");
const statusFilter = ref("");
const currentPage = ref(1);
const perPage = 5;

const detailItem = ref(null);
const returnItem = ref(null);
const statusItem = ref(null);
const cancelModalOpen = ref(false);
const processing = ref(false);
const errorMessage = ref("");

const filteredItems = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.items.filter((i) => {
        const matchQ =
            !q ||
            i.nama_siswa.toLowerCase().includes(q) ||
            String(i.nis).toLowerCase().includes(q) ||
            i.perusahaan_sebelumnya.toLowerCase().includes(q);
        const matchStatus = !statusFilter.value || i.status_code === statusFilter.value;
        return matchQ && matchStatus;
    });
});

watch([searchQuery, statusFilter], () => {
    currentPage.value = 1;
});

const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredItems.value.slice(start, start + perPage);
});

const confirmReturn = () => {
    if (!returnItem.value) return;
    router.post(
        `/admin/penempatan-siswa/${returnItem.value.id_pengajuan}/kembalikan`,
        {},
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => {
                processing.value = false;
                returnItem.value = null;
            },
        },
    );
};

const confirmStatusUpdate = (payload) => {
    if (!statusItem.value) return;
    errorMessage.value = "";
    router.patch(
        `/admin/penempatan-siswa/${statusItem.value.id_pengajuan}/status`,
        payload,
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
            onSuccess: () => { statusItem.value = null; },
            onError: (errors) => {
                errorMessage.value = Object.values(errors)[0] || "Gagal memperbarui status penempatan.";
            },
        },
    );
};

const openStatusFromDetail = (item) => {
    detailItem.value = null;
    errorMessage.value = "";
    statusItem.value = item;
};

const confirmCancellation = (payload) => {
    errorMessage.value = "";
    router.post("/admin/penempatan-siswa/pembatalan", payload, {
        preserveScroll: true,
        onStart: () => { processing.value = true; },
        onFinish: () => { processing.value = false; },
        onSuccess: () => { cancelModalOpen.value = false; },
        onError: (errors) => {
            errorMessage.value = Object.values(errors)[0] || "Gagal mencatat pembatalan perusahaan.";
        },
    });
};
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        title="Penempatan Siswa"
        description="Tindak lanjuti pembatalan penerimaan dan bantu siswa mendapatkan tempat PKL baru."
        breadcrumb="Penempatan"
        active-nav="penempatan-siswa"
    >
        <!-- 3 KPI Cards -->
        <div v-if="approvedPlacements.length > 0" class="flex justify-end -mt-2">
            <button
                type="button"
                @click="errorMessage = ''; cancelModalOpen = true"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] border border-[#F5C6C6] bg-white text-[12px] font-medium text-[#C62828] hover:bg-[#FDEEEE] transition"
            >
                <GuruIcon name="plus" :size="14" />
                <span>Catat Pembatalan Perusahaan</span>
            </button>
        </div>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Perlu Penempatan Ulang</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.perluUlang }}</span>
                    <span class="text-[11px] text-[#607D8B]">siswa</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Menunggu Pemilihan Perusahaan</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#0277BD]">{{ stats.menungguPemilihan }}</span>
                    <span class="text-[11px] text-[#607D8B]">siswa</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Penempatan Diperbarui</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#2E7D32]">{{ stats.diperbarui }}</span>
                    <span class="text-[11px] text-[#607D8B]">siswa</span>
                </p>
            </div>
        </section>

        <!-- Table -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[16px] font-semibold text-[#263238]">Siswa Terdampak Pembatalan</h2>
                <p class="text-[11px] text-[#607D8B]">{{ items.length }} siswa tercatat</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative min-w-[240px] flex-1 sm:flex-initial">
                    <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari siswa atau perusahaan sebelumnya..."
                        class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="">Semua Status</option>
                    <option value="perlu_penempatan_ulang">Perlu Penempatan Ulang</option>
                    <option value="menunggu_pemilihan">Menunggu Pemilihan Perusahaan</option>
                    <option value="penempatan_diperbarui">Penempatan Diperbarui</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="px-4 py-3">Perusahaan Sebelumnya</th>
                            <th class="px-4 py-3 whitespace-nowrap">Tanggal Pembatalan</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status Penempatan</th>
                            <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="filteredItems.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-[#607D8B]">
                                Tidak ada siswa terdampak pembatalan perusahaan saat ini.
                            </td>
                        </tr>
                        <tr
                            v-for="row in pagedItems"
                            :key="row.id_pengajuan"
                            class="hover:bg-[#F8FAFC] transition"
                        >
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-[#263238]">{{ row.nama_siswa }}</p>
                                <p class="text-[10px] text-[#607D8B] mt-0.5">NIS {{ row.nis }} • {{ row.kelas }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-[#0277BD]">{{ row.perusahaan_sebelumnya }}</p>
                                <Link
                                    :href="`/admin/perusahaan/${row.id_perusahaan_lama}`"
                                    class="text-[10px] text-[#607D8B] hover:text-[#0277BD] hover:underline"
                                >
                                    Lihat perusahaan
                                </Link>
                            </td>
                            <td class="px-4 py-3.5 text-[#607D8B] whitespace-nowrap">{{ row.tanggal_pembatalan }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <GuruBadge :status="row.status_label" />
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1 text-[11px] font-medium">
                                    <button
                                        type="button"
                                        @click="detailItem = row"
                                        class="text-[#0277BD] hover:underline"
                                    >
                                        Detail siswa
                                    </button>
                                    <button
                                        v-if="row.status_code === 'perlu_penempatan_ulang'"
                                        type="button"
                                        @click="returnItem = row"
                                        class="text-[#039BE5] hover:underline"
                                    >
                                        Kembalikan ke pemilihan
                                    </button>
                                    <button
                                        v-else-if="row.status_code === 'menunggu_pemilihan'"
                                        type="button"
                                        @click="errorMessage = ''; statusItem = row"
                                        class="text-[#039BE5] hover:underline"
                                    >
                                        Ubah status
                                    </button>
                                    <Link
                                        v-else-if="row.id_perusahaan_baru"
                                        :href="`/admin/perusahaan/${row.id_perusahaan_baru}`"
                                        class="text-[#2E7D32] hover:underline"
                                    >
                                        Lihat penempatan
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredItems.length"
                :per-page="perPage"
                item-label="siswa"
            />
        </section>

        <!-- Bottom Guide Card -->
        <section class="rounded-[12px] bg-[#E1F5FE] px-5 py-4 text-[#0277BD]">
            <p class="text-[12px] font-semibold">Alur Penempatan Ulang</p>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px]">
                <p>1. Periksa detail siswa</p>
                <p>2. Kembalikan ke pemilihan</p>
                <p>3. Pantau penempatan baru</p>
            </div>
        </section>

        <PenempatanDetailModal
            :show="Boolean(detailItem)"
            :item="detailItem"
            @close="detailItem = null"
            @open-status="openStatusFromDetail"
        />

        <ConfirmKembalikanModal
            :show="Boolean(returnItem)"
            :item="returnItem"
            :processing="processing"
            @close="returnItem = null"
            @confirm="confirmReturn"
        />

        <UbahStatusPenempatanModal
            :show="Boolean(statusItem)"
            :item="statusItem"
            :companies="companies"
            :active-gurus="activeGurus"
            :processing="processing"
            :error-message="errorMessage"
            @close="statusItem = null"
            @confirm="confirmStatusUpdate"
        />

        <CatatPembatalanModal
            :show="cancelModalOpen"
            :approved-placements="approvedPlacements"
            :processing="processing"
            :error-message="errorMessage"
            @close="cancelModalOpen = false"
            @confirm="confirmCancellation"
        />
    </AdminLayout>
</template>
