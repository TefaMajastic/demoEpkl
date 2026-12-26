<script setup>
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DudiAccessLinkCard from "@/Components/Dudi/DudiAccessLinkCard.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    lastSyncLabel: { type: String, default: "-" },
    perusahaan: { type: Object, required: true },
    stats: { type: Object, required: true },
    mentorOptions: { type: Array, default: () => [] },
    guruOptions: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    dudiAccess: { type: Object, default: null },
});

const searchQuery = ref("");
const mentorFilter = ref("");
const guruFilter = ref("");

const filteredGroups = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.groups
        .filter((g) => {
            const matchMentor = !mentorFilter.value || g.pembimbing_nama === mentorFilter.value;
            const matchGuru = !guruFilter.value || g.guru_nama === guruFilter.value;
            return matchMentor && matchGuru;
        })
        .map((g) => ({
            ...g,
            students: g.students.filter(
                (s) =>
                    !q ||
                    s.nama_siswa.toLowerCase().includes(q) ||
                    String(s.nis).toLowerCase().includes(q),
            ),
        }))
        .filter((g) => g.students.length > 0);
});
</script>

<template>
    <AdminLayout
        v-model:search-query="searchQuery"
        :title="perusahaan.nama_perusahaan"
        :breadcrumb="`Perusahaan / ${perusahaan.nama_perusahaan}`"
        active-nav="perusahaan"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 -mt-2">
            <Link
                href="/admin/perusahaan"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#263238] hover:bg-[#F5F8FA] transition"
            >
                <GuruIcon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </Link>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#E1F5FE] text-[#0277BD] text-[11px] font-medium">
                <GuruIcon name="upload-cloud" :size="14" />
                <span>Data Bulk: {{ lastSyncLabel }}</span>
            </span>
        </div>

        <!-- Company Header Card -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-[20px] font-semibold text-[#263238]">{{ perusahaan.nama_perusahaan }}</h2>
                <GuruBadge :status="perusahaan.is_active ? 'Mitra Aktif' : 'Nonaktif'" />
            </div>
            <p class="text-[12px] text-[#607D8B] mt-1.5">
                {{ perusahaan.bidang_usaha }} • {{ perusahaan.alamat }}{{ perusahaan.kota ? `, ${perusahaan.kota}` : "" }}
                <template v-if="perusahaan.pic"> • PIC: {{ perusahaan.pic }}</template>
            </p>
        </section>

        <DudiAccessLinkCard
            v-if="dudiAccess"
            :company-name="perusahaan.nama_perusahaan"
            :dudi-access="dudiAccess"
            :issue-endpoint="`/admin/perusahaan/${perusahaan.id_perusahaan}/dudi-link`"
            :revoke-endpoint="`/admin/perusahaan/${perusahaan.id_perusahaan}/dudi-link`"
            :reset-pin-endpoint="`/admin/perusahaan/${perusahaan.id_perusahaan}/dudi-pin-reset`"
        />

        <!-- 3 KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Total Siswa</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#0277BD]">{{ stats.totalSiswa }}</span>
                    <span class="text-[11px] text-[#607D8B]">Siswa</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Pembimbing Perusahaan</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#263238]">{{ stats.totalMentor }}</span>
                    <span class="text-[11px] text-[#607D8B]">Mentor</span>
                </p>
            </div>
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5">
                <p class="text-[12px] font-medium text-[#607D8B]">Pembimbing Sekolah</p>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-[28px] font-semibold text-[#2E7D32]">{{ stats.totalGuru }}</span>
                    <span class="text-[11px] text-[#607D8B]">Guru</span>
                </p>
            </div>
        </section>

        <!-- Filter bar -->
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative min-w-[240px] flex-1 sm:flex-initial">
                <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nama siswa atau NIS..."
                    class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:ring-0"
                />
            </div>
            <select
                v-model="mentorFilter"
                class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
            >
                <option value="">Semua Pembimbing Perusahaan</option>
                <option v-for="m in mentorOptions" :key="m" :value="m">{{ m }}</option>
            </select>
            <select
                v-model="guruFilter"
                class="h-9 rounded-[8px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 focus:border-[#039BE5] focus:ring-0"
            >
                <option value="">Semua Pembimbing Sekolah</option>
                <option v-for="g in guruOptions" :key="g" :value="g">{{ g }}</option>
            </select>
        </div>

        <!-- Empty State -->
        <div
            v-if="filteredGroups.length === 0"
            class="rounded-[12px] bg-white border border-[#E0E7ED] px-6 py-12 text-center text-[12px] text-[#607D8B]"
        >
            Belum ada kelompok siswa PKL yang sesuai di perusahaan ini.
        </div>

        <!-- Grouped Student Cards -->
        <section
            v-for="group in filteredGroups"
            :key="group.group_key"
            class="rounded-[12px] bg-white border border-[#E0E7ED] overflow-hidden"
        >
            <div class="px-5 py-4 bg-[#F8FAFC] border-b border-[#E0E7ED] flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-6">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-[8px] bg-[#E1F5FE] text-[#0277BD] flex items-center justify-center shrink-0">
                            <GuruIcon name="briefcase" :size="15" />
                        </div>
                        <div>
                            <p class="text-[10px] text-[#607D8B]">Pembimbing Perusahaan</p>
                            <p class="text-[12px] font-semibold text-[#263238]">
                                {{ group.pembimbing_nama }} • {{ group.pembimbing_jabatan }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-[8px] bg-[#EDF7EE] text-[#2E7D32] flex items-center justify-center shrink-0">
                            <GuruIcon name="grad" :size="15" />
                        </div>
                        <div>
                            <p class="text-[10px] text-[#607D8B]">Pembimbing Sekolah</p>
                            <p class="text-[12px] font-semibold text-[#263238]">
                                {{ group.guru_nama }} • {{ group.guru_jurusan }}
                            </p>
                        </div>
                    </div>
                </div>

                <span class="px-3 py-1 rounded-full bg-[#E1F5FE] text-[#0277BD] text-[11px] font-medium">
                    {{ group.students.length }} siswa bimbingan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-[#005272] text-white text-[11px] font-medium">
                        <tr>
                            <th class="px-5 py-2.5 w-28">NIS</th>
                            <th class="px-5 py-2.5">Nama Siswa</th>
                            <th class="px-5 py-2.5">Kelas & Jurusan</th>
                            <th class="px-5 py-2.5">Program / Divisi</th>
                            <th class="px-5 py-2.5 w-32">Status PKL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5] text-[12px]">
                        <tr
                            v-for="s in group.students"
                            :key="s.id_pkl"
                            class="hover:bg-[#F8FAFC] transition"
                        >
                            <td class="px-5 py-3 text-[#607D8B] whitespace-nowrap">{{ s.nis }}</td>
                            <td class="px-5 py-3 font-semibold text-[#263238]">{{ s.nama_siswa }}</td>
                            <td class="px-5 py-3 text-[#607D8B]">{{ s.kelas_jurusan }}</td>
                            <td class="px-5 py-3 text-[#607D8B]">{{ s.divisi }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <GuruBadge :status="s.status_label" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
