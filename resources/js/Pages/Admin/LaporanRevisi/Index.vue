<script setup>
import { computed, ref, watch } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import LaporanDetailModal from "./Partials/LaporanDetailModal.vue";

const props = defineProps({
    uploadedCount: { type: Number, default: 0 },
    totalCount: { type: Number, default: 0 },
    items: { type: Array, default: () => [] },
    guruOptions: { type: Array, default: () => [] },
});

const searchQuery = ref("");
const statusFilter = ref("");
const guruFilter = ref("");
const currentPage = ref(1);
const perPage = 6;
const detailItem = ref(null);

const filteredItems = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.items.filter((i) => {
        const matchQ =
            !q ||
            i.nama_siswa.toLowerCase().includes(q) ||
            String(i.file_name || "").toLowerCase().includes(q) ||
            i.perusahaan.toLowerCase().includes(q);
        const matchStatus = !statusFilter.value || i.status_berkas_code === statusFilter.value;
        const matchGuru = !guruFilter.value || String(i.id_guru) === String(guruFilter.value);
        return matchQ && matchStatus && matchGuru;
    });
});

watch([searchQuery, statusFilter, guruFilter], () => {
    currentPage.value = 1;
});

const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredItems.value.slice(start, start + perPage);
});
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        title="Pemantauan Laporan PKL"
        description="Pantau status unggahan berkas PDF laporan PKL siswa secara baca-saja (read-only)."
        breadcrumb="Laporan PKL"
        active-nav="catatan-revisi"
    >
        <GuruInfoBanner>
            <p class="font-semibold">Revisi laporan berlangsung langsung via WhatsApp (kesepakatan sistem).</p>
            <p class="mt-0.5">
                Halaman ini hanya menampilkan status unggahan PDF dan pengesahan kelulusan secara read-only agar tidak menimpa catatan rapat/yudisium Guru &amp; Kaprodi.
            </p>
        </GuruInfoBanner>

        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Daftar Laporan PKL</h2>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    {{ uploadedCount }} dari {{ totalCount }} siswa telah mengunggah berkas PDF laporan
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative min-w-[240px] flex-1 sm:flex-initial">
                    <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama siswa, perusahaan, atau nama file..."
                        class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="">Semua Berkas</option>
                    <option value="terunggah">Terunggah</option>
                    <option value="belum_diunggah">Belum Diunggah</option>
                </select>
                <select
                    v-model="guruFilter"
                    class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
                >
                    <option value="">Semua pembimbing</option>
                    <option v-for="g in guruOptions" :key="g.id_guru" :value="g.id_guru">
                        {{ g.nama_guru }}
                    </option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full table-fixed text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-4 py-3 w-[16%]">Nama Siswa</th>
                            <th class="px-4 py-3 w-[17%]">Perusahaan</th>
                            <th class="px-4 py-3 w-[23%]">Berkas PDF Aktif</th>
                            <th class="px-4 py-3 w-[16%]">Guru Pembimbing</th>
                            <th class="px-4 py-3 w-[11%]">Berkas</th>
                            <th class="px-4 py-3 w-[11%]">Kelulusan</th>
                            <th class="px-4 py-3 w-[6%] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr v-if="filteredItems.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-[#607D8B]">
                                Tidak ada laporan yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                        <tr
                            v-for="row in pagedItems"
                            :key="row.id_pkl"
                            class="hover:bg-[#F8FAFC] transition align-top"
                        >
                            <td class="px-4 py-3.5 font-semibold text-[#263238] break-words">
                                {{ row.nama_siswa }}
                                <p class="text-[10px] font-normal text-[#607D8B] mt-0.5">{{ row.kelas }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-[#607D8B] break-words">{{ row.perusahaan }}</td>
                            <td class="px-4 py-3.5 min-w-0">
                                <p
                                    v-if="row.has_pdf"
                                    class="font-medium text-[#263238] break-all leading-snug"
                                >
                                    {{ row.file_name }}
                                </p>
                                <p v-else class="text-[#90A4AE]">Belum diunggah</p>
                                <p v-if="row.uploaded_at" class="text-[10px] text-[#607D8B] mt-0.5">
                                    {{ row.uploaded_at }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-[#607D8B] break-words">{{ row.guru_pembimbing }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <GuruBadge :status="row.status_berkas_label" />
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <GuruBadge
                                    :status="row.status_kelulusan"
                                    :tone="row.status_kelulusan === 'Belum Disahkan' ? 'slate' : ''"
                                />
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="detailItem = row"
                                    class="p-1.5 rounded-[7px] border border-[#E0E7ED] bg-white text-[#263238] hover:bg-[#E1F5FE] hover:text-[#0277BD] transition"
                                    title="Lihat detail laporan"
                                >
                                    <GuruIcon name="eye" :size="15" />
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
                item-label="laporan"
            />
        </section>

        <LaporanDetailModal
            :show="Boolean(detailItem)"
            :item="detailItem"
            @close="detailItem = null"
        />
    </AdminLayout>
</template>
