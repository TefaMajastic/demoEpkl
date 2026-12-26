<script setup>
import { computed, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import ConfirmPengalihanModal from "./Partials/ConfirmPengalihanModal.vue";

const props = defineProps({
    pendingCount: { type: Number, default: 0 },
    completedCount: { type: Number, default: 0 },
    inactiveGuruAlerts: { type: Array, default: () => [] },
    items: { type: Array, default: () => [] },
    assignablePkls: { type: Array, default: () => [] },
    activeGurus: { type: Array, default: () => [] },
});

const searchQuery = ref("");
const statusFilter = ref("");
const currentPage = ref(1);
const perPage = 4;

const selectedStudent = ref(
    props.items.find((i) => i.is_pending) || props.assignablePkls[0] || null,
);
const selectedGuruBaruId = ref("");
const formError = ref("");
const confirmOpen = ref(false);
const processing = ref(false);

const filteredItems = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.items.filter((i) => {
        const matchQ =
            !q ||
            i.nama_siswa.toLowerCase().includes(q) ||
            String(i.nis).toLowerCase().includes(q) ||
            i.pembimbing_lama.toLowerCase().includes(q);
        const matchStatus =
            !statusFilter.value ||
            (statusFilter.value === "pending" && i.is_pending) ||
            (statusFilter.value === "done" && !i.is_pending);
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

const candidateGurus = computed(() => {
    const oldId = selectedStudent.value?.id_guru_lama;
    return props.activeGurus.filter((g) => g.id_guru !== oldId);
});

const selectedNewGuruObj = computed(() =>
    candidateGurus.value.find((g) => String(g.id_guru) === String(selectedGuruBaruId.value)) || null,
);

const selectRow = (row) => {
    selectedStudent.value = row;
    selectedGuruBaruId.value = "";
    formError.value = "";
};

const selectManualPkl = (event) => {
    const id = Number(event.target.value);
    const found = props.assignablePkls.find((p) => p.id_pkl === id);
    if (found) {
        selectRow(found);
    }
};

const openConfirm = () => {
    formError.value = "";
    if (!selectedStudent.value) {
        formError.value = "Pilih siswa terlebih dahulu.";
        return;
    }
    if (!selectedGuruBaruId.value) {
        formError.value = "Pilih Guru Pembimbing yang aktif untuk melanjutkan.";
        return;
    }
    confirmOpen.value = true;
};

const submitReassign = () => {
    router.post(
        "/admin/pengalihan-pembimbing",
        {
            id_pkl: selectedStudent.value.id_pkl,
            id_guru_baru: Number(selectedGuruBaruId.value),
        },
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => {
                processing.value = false;
                confirmOpen.value = false;
            },
            onSuccess: () => {
                selectedGuruBaruId.value = "";
                formError.value = "";
            },
            onError: (errors) => {
                formError.value = Object.values(errors)[0] || "Gagal menyimpan pengalihan.";
            },
        },
    );
};
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        title="Pengalihan Pembimbing"
        description="Pastikan setiap siswa tetap mendapatkan pendampingan selama PKL."
        breadcrumb="Pengalihan"
        active-nav="pengalihan-pembimbing"
    >
        <!-- Alert banner guru nonaktif -->
        <div
            v-for="alert in inactiveGuruAlerts"
            :key="alert.id_guru"
            class="rounded-[12px] bg-[#FFF7E1] border border-[#F2DF9F] px-5 py-4 text-[#5D4600]"
        >
            <p class="text-[13px] font-semibold">
                {{ alert.count }} siswa perlu dialihkan dari {{ alert.nama_guru }}
            </p>
            <p class="text-[11px] mt-0.5">
                Guru berstatus tidak aktif{{ alert.alasan ? ` karena ${alert.alasan}` : "" }}. Pilih guru aktif dan periksa jumlah siswa bimbingannya.
            </p>
        </div>

        <!-- Daftar Pengalihan -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <h2 class="text-[16px] font-semibold text-[#263238]">Daftar Pengalihan</h2>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="relative min-w-[230px] flex-1 sm:flex-initial">
                        <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama siswa atau NIS..."
                            class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                        />
                    </div>
                    <select
                        v-model="statusFilter"
                        class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending">Perlu Dialihkan</option>
                        <option value="done">Selesai</option>
                    </select>
                </div>

                <p class="text-[11px] text-[#607D8B]">
                    {{ pendingCount }} perlu dialihkan • {{ completedCount }} selesai
                </p>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="px-4 py-3 whitespace-nowrap">NIS</th>
                            <th class="px-4 py-3">Perusahaan PKL</th>
                            <th class="px-4 py-3">Pembimbing Lama</th>
                            <th class="px-4 py-3">Pembimbing Baru</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="filteredItems.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-[#607D8B]">
                                Tidak ada antrean pengalihan wajib saat ini. Anda tetap dapat mengalihkan pembimbing secara manual pada panel di bawah.
                            </td>
                        </tr>
                        <tr
                            v-for="row in pagedItems"
                            :key="row.row_key"
                            class="transition"
                            :class="selectedStudent?.id_pkl === row.id_pkl ? 'bg-[#E1F5FE]/40' : 'hover:bg-[#F8FAFC]'"
                        >
                            <td class="px-4 py-3.5 font-semibold text-[#263238]">{{ row.nama_siswa }}</td>
                            <td class="px-4 py-3.5 text-[#607D8B] whitespace-nowrap">{{ row.nis }}</td>
                            <td class="px-4 py-3.5 text-[#263238]">{{ row.perusahaan }}</td>
                            <td class="px-4 py-3.5 text-[#607D8B]">{{ row.pembimbing_lama }}</td>
                            <td class="px-4 py-3.5" :class="row.pembimbing_baru ? 'text-[#263238]' : 'text-[#90A4AE]'">
                                {{ row.pembimbing_baru || "Belum dipilih" }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <GuruBadge :status="row.status" />
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="selectRow(row)"
                                    class="text-[11px] font-semibold transition"
                                    :class="selectedStudent?.id_pkl === row.id_pkl ? 'text-[#0277BD]' : 'text-[#039BE5] hover:underline'"
                                >
                                    {{ selectedStudent?.id_pkl === row.id_pkl ? "Dipilih" : "Pilih" }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-model:current-page="currentPage"
                :total-items="filteredItems.length"
                :per-page="perPage"
                item-label="pengalihan"
            />
        </section>

        <!-- Form Alihkan Guru Pembimbing -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-[16px] font-semibold text-[#263238]">Alihkan Guru Pembimbing</h2>
                <select
                    v-if="assignablePkls.length > 0"
                    :value="selectedStudent?.id_pkl || ''"
                    @change="selectManualPkl"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] px-3 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="" disabled>Pilih siswa aktif...</option>
                    <option v-for="p in assignablePkls" :key="p.id_pkl" :value="p.id_pkl">
                        {{ p.nama_siswa }} ({{ p.nis }}) — {{ p.pembimbing_lama }}
                    </option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col gap-4">
                    <div>
                        <p class="text-[11px] text-[#607D8B]">Siswa terpilih</p>
                        <p v-if="selectedStudent" class="text-[14px] font-semibold text-[#263238] mt-1">
                            {{ selectedStudent.nama_siswa }} • NIS {{ selectedStudent.nis }}
                        </p>
                        <p v-if="selectedStudent" class="text-[11px] text-[#607D8B] mt-0.5">
                            {{ selectedStudent.kelas }} • {{ selectedStudent.perusahaan }}
                        </p>
                        <p v-else class="text-[12px] text-[#90A4AE] mt-1">Belum ada siswa dipilih.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-[#607D8B] mb-1.5">Guru Pembimbing lama</label>
                        <input
                            type="text"
                            readonly
                            :value="selectedStudent ? `${selectedStudent.pembimbing_lama} — ${selectedStudent.pembimbing_lama_status}` : '-'"
                            class="w-full rounded-[8px] border border-[#E0E7ED] bg-[#F5F8FA] px-3 py-2.5 text-[12px] text-[#607D8B]"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#263238] mb-1.5">
                            Guru Pembimbing baru <span class="text-[#D32F2F]">*</span>
                        </label>
                        <select
                            v-model="selectedGuruBaruId"
                            class="w-full rounded-[8px] border bg-white px-3 py-2.5 text-[12px] text-[#263238] focus:ring-0"
                            :class="formError ? 'border-[#D32F2F]' : 'border-[#E0E7ED] focus:border-[#039BE5]'"
                        >
                            <option value="">Pilih Guru Pembimbing baru</option>
                            <option
                                v-for="g in candidateGurus"
                                :key="g.id_guru"
                                :value="g.id_guru"
                            >
                                {{ g.nama_guru }} ({{ g.siswa_count }} siswa bimbingan)
                            </option>
                        </select>

                        <p v-if="formError" class="text-[11px] text-[#D32F2F] mt-1">{{ formError }}</p>
                        <p v-else-if="selectedNewGuruObj" class="text-[11px] text-[#0277BD] mt-1">
                            {{ selectedNewGuruObj.siswa_count }} siswa bimbingan saat ini › menjadi
                            {{ selectedNewGuruObj.siswa_count + 1 }} siswa setelah pengalihan
                        </p>
                    </div>

                    <div class="rounded-[10px] bg-[#E1F5FE] p-3.5 text-[#0277BD] text-[11px]">
                        <p class="font-semibold">Hanya guru aktif yang dapat dipilih.</p>
                        <p class="mt-0.5">Penugasan siswa diperbarui setelah Anda mengonfirmasi.</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-[#EEF2F5]">
                <p class="text-[11px] text-[#607D8B]">
                    * Wajib diisi. Periksa kembali data sebelum menyimpan.
                </p>
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="selectedGuruBaruId = ''; formError = ''"
                        class="px-4 py-2 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] hover:bg-[#F5F8FA] transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="processing || !selectedStudent"
                        @click="openConfirm"
                        class="px-5 py-2 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-50 transition"
                    >
                        Simpan Pengalihan
                    </button>
                </div>
            </div>
        </section>

        <ConfirmPengalihanModal
            :show="confirmOpen"
            :student="selectedStudent"
            :new-guru="selectedNewGuruObj"
            :processing="processing"
            @close="confirmOpen = false"
            @confirm="submitReassign"
        />
    </AdminLayout>
</template>
