<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import GuruDetailModal from "./Partials/GuruDetailModal.vue";
import DeactivateGuruModal from "./Partials/DeactivateGuruModal.vue";
import DeleteGuruModal from "./Partials/DeleteGuruModal.vue";

const props = defineProps({
    filters: {
        type: Object,
        default: () => ({ search: "", status: "" }),
    },
    stats: {
        type: Object,
        required: true,
    },
    gurus: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref(props.filters.search || "");
const statusFilter = ref(props.filters.status || "");
const currentPage = ref(1);
const perPage = 6;

const detailGuru = ref(null);
const deactivateTarget = ref(null);
const deleteTarget = ref(null);
const processing = ref(false);
const actionError = ref("");

const quickResetGuruPassword = (guru) => {
    if (!guru.id_user) return;
    if (!confirm(`Reset password '${guru.nama_guru}' (${guru.username}) kembali ke password bawaan 'smkn1pkl'?`)) return;
    router.post(
        `/admin/master-data/accounts/${guru.id_user}/reset-password`,
        { password: null },
        { preserveScroll: true },
    );
};

const filteredGurus = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const st = statusFilter.value.toLowerCase();

    return props.gurus.filter((g) => {
        const matchQ =
            !q ||
            g.nama_guru.toLowerCase().includes(q) ||
            String(g.nip).toLowerCase().includes(q) ||
            String(g.username).toLowerCase().includes(q);
        const matchStatus =
            !st ||
            (st === "aktif" && g.is_active) ||
            (st === "tidak_aktif" && !g.is_active);
        return matchQ && matchStatus;
    });
});

watch([searchQuery, statusFilter], () => {
    currentPage.value = 1;
});

const pagedGurus = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredGurus.value.slice(start, start + perPage);
});

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (searchQuery.value.trim()) params.set("search", searchQuery.value.trim());
    if (statusFilter.value) params.set("status", statusFilter.value);
    const qs = params.toString();
    return qs ? `/admin/guru/export?${qs}` : "/admin/guru/export";
});

const resetFilters = () => {
    searchQuery.value = "";
    statusFilter.value = "";
};

const confirmDeactivate = (alasan) => {
    if (!deactivateTarget.value) return;
    actionError.value = "";
    router.post(
        `/admin/guru/${deactivateTarget.value.id_guru}/deactivate`,
        { alasan },
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
            onSuccess: () => { deactivateTarget.value = null; },
            onError: (errors) => {
                actionError.value = Object.values(errors)[0] || "Gagal menonaktifkan guru.";
            },
        },
    );
};

const confirmActivate = (guru) => {
    actionError.value = "";
    router.post(
        `/admin/guru/${guru.id_guru}/activate`,
        {},
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
            onSuccess: () => { detailGuru.value = null; },
        },
    );
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    actionError.value = "";
    router.delete(`/admin/guru/${deleteTarget.value.id_guru}`, {
        preserveScroll: true,
        onStart: () => { processing.value = true; },
        onFinish: () => { processing.value = false; },
        onSuccess: () => { deleteTarget.value = null; },
        onError: (errors) => {
            actionError.value = Object.values(errors)[0] || "Gagal menghapus data guru.";
        },
    });
};
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        title="Manajemen Guru"
        description="Kelola data, status, dan penugasan Guru Pembimbing PKL."
        breadcrumb="Guru"
        active-nav="manajemen-guru"
    >
        <div class="flex justify-end -mt-2">
            <a
                :href="exportUrl"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] hover:border-[#039BE5] transition"
            >
                <GuruIcon name="download" :size="15" />
                <span>Ekspor data</span>
            </a>
        </div>

        <!-- 3 KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Total Guru</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.totalGuru }}</span>
                    <span class="text-[11px] text-[#607D8B]">guru terdaftar</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Guru Aktif</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#2E7D32]">{{ stats.guruAktif }}</span>
                    <span class="text-[11px] text-[#607D8B]">siap menerima penugasan</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Guru Tidak Aktif</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.guruTidakAktif }}</span>
                    <span class="text-[11px] text-[#607D8B]">perlu pemantauan bimbingan</span>
                </p>
            </div>
        </section>

        <!-- Daftar Guru Card -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <h2 class="text-[16px] font-semibold text-[#263238]">Daftar Guru Pembimbing</h2>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="relative min-w-[230px] flex-1 sm:flex-initial">
                        <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama guru atau NIP..."
                            class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                        />
                    </div>
                    <select
                        v-model="statusFilter"
                        class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="tidak_aktif">Tidak Aktif</option>
                    </select>
                </div>

                <p class="text-[11px] text-[#607D8B]">{{ filteredGurus.length }} guru ditemukan</p>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3 w-12">No.</th>
                            <th class="px-4 py-3">Nama Guru</th>
                            <th class="px-4 py-3 whitespace-nowrap">NIP</th>
                            <th class="px-4 py-3">Username / Kontak</th>
                            <th class="px-4 py-3 whitespace-nowrap">Siswa Bimbingan</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="filteredGurus.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center">
                                <p class="text-[13px] font-semibold text-[#263238]">Tidak ada guru yang ditemukan</p>
                                <p class="text-[11px] text-[#607D8B] mt-1">
                                    Coba gunakan nama atau NIP lain, atau hapus filter yang sedang digunakan.
                                </p>
                                <button
                                    type="button"
                                    @click="resetFilters"
                                    class="mt-3 px-4 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                                >
                                    Reset Pencarian
                                </button>
                            </td>
                        </tr>
                        <tr
                            v-for="(guru, idx) in pagedGurus"
                            :key="guru.id_guru"
                            class="transition"
                            :class="guru.needs_reassignment ? 'bg-[#FFFBEF]' : 'hover:bg-[#F8FAFC]'"
                        >
                            <td class="px-4 py-3.5 text-[#607D8B]">
                                {{ String((currentPage - 1) * perPage + idx + 1).padStart(2, "0") }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-[#263238]">
                                {{ guru.nama_guru }}
                                <p class="text-[10px] font-normal text-[#607D8B] mt-0.5">{{ guru.jurusan }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-[#607D8B] whitespace-nowrap">{{ guru.nip }}</td>
                            <td class="px-4 py-3.5 text-[#607D8B]">
                                <p class="text-[#263238]">{{ guru.username }}</p>
                                <p v-if="guru.nomor_telepon && guru.nomor_telepon !== '-'" class="text-[10px]">
                                    {{ guru.nomor_telepon }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="font-medium text-[#263238]">{{ guru.siswa_count }} siswa</span>
                                <p v-if="guru.needs_reassignment" class="text-[10px] font-medium text-[#886400]">
                                    Perlu pengalihan
                                </p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <GuruBadge :status="guru.status_label" />
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1 text-[11px] font-medium">
                                    <button
                                        type="button"
                                        @click="detailGuru = guru"
                                        class="text-[#0277BD] hover:underline"
                                    >
                                        Detail
                                    </button>
                                    <button
                                        v-if="guru.id_user"
                                        type="button"
                                        @click="quickResetGuruPassword(guru)"
                                        class="text-[#8D6E00] hover:underline"
                                    >
                                        Reset password
                                    </button>
                                    <button
                                        v-if="guru.is_active"
                                        type="button"
                                        @click="actionError = ''; deactivateTarget = guru"
                                        class="text-[#C62828] hover:underline"
                                    >
                                        Nonaktifkan
                                    </button>
                                    <Link
                                        v-else-if="guru.needs_reassignment"
                                        :href="`/admin/pengalihan-pembimbing?guru=${guru.id_guru}`"
                                        class="text-[#0277BD] hover:underline"
                                    >
                                        Alihkan siswa
                                    </Link>
                                    <button
                                        v-else-if="guru.can_delete"
                                        type="button"
                                        @click="actionError = ''; deleteTarget = guru"
                                        class="text-[#C62828] hover:underline"
                                    >
                                        Hapus data
                                    </button>
                                    <span v-else class="text-[#90A4AE] font-normal">Riwayat terkunci</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredGurus.length"
                :per-page="perPage"
                item-label="guru"
            />
        </section>

        <GuruInfoBanner>
            <p class="font-semibold">Perhatikan sebelum mengubah data guru</p>
            <p class="mt-0.5">
                Guru yang resign dapat dinonaktifkan. Siswa bimbingannya harus dialihkan. Penghapusan hanya tersedia jika tidak ada siswa aktif atau data terkait.
            </p>
        </GuruInfoBanner>

        <GuruDetailModal
            :show="Boolean(detailGuru)"
            :guru="detailGuru"
            :activating="processing"
            @close="detailGuru = null"
            @activate="confirmActivate"
        />

        <DeactivateGuruModal
            :show="Boolean(deactivateTarget)"
            :guru="deactivateTarget"
            :processing="processing"
            :error-message="actionError"
            @close="deactivateTarget = null"
            @confirm="confirmDeactivate"
        />

        <DeleteGuruModal
            :show="Boolean(deleteTarget)"
            :guru="deleteTarget"
            :processing="processing"
            :error-message="actionError"
            @close="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
