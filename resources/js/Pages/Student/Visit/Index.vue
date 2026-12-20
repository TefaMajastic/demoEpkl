<script setup>
import { ref, computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

defineOptions({ layout: AppLayout });

const props = defineProps({
    riwayatVisit: {
        type: Array,
        default: () => [],
    },
    perusahaan: {
        type: Object,
        default: null,
    },
    siswa: {
        type: Object,
        default: null,
    },
});

const searchQuery = ref("");

const filteredVisit = computed(() => {
    if (!searchQuery.value.trim()) return props.riwayatVisit;
    const q = searchQuery.value.toLowerCase();
    return props.riwayatVisit.filter(
        (item) =>
            (item.guru?.nama_guru &&
                item.guru.nama_guru.toLowerCase().includes(q)) ||
            (item.catatan && item.catatan.toLowerCase().includes(q)) ||
            (item.tanggal_visit && item.tanggal_visit.includes(q)),
    );
});

const formatDate = (dateStr) => {
    if (!dateStr) return "-";
    try {
        const date = new Date(dateStr);
        return date.toLocaleDateString("id-ID", {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric",
        });
    } catch {
        return dateStr;
    }
};
</script>

<template>
    <Head title="Catatan Kunjungan Guru (Visit)" />

    <div class="max-w-7xl mx-auto">
        <!-- HEADER -->
        <div
            class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4"
        >
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#005B7F]">
                    Catatan Kunjungan Guru
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Riwayat catatan monitoring dan evaluasi kunjungan tatap muka
                    Guru Pembimbing Sekolah ke tempat PKL Anda.
                </p>
            </div>

            <!-- INFO PERUSAHAAN -->
            <div
                v-if="props.perusahaan"
                class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm w-full md:w-auto md:min-w-[260px]"
            >
                <p
                    class="text-[11px] font-bold text-gray-400 uppercase tracking-wider"
                >
                    Tempat PKL Aktif
                </p>
                <p class="text-sm font-bold text-gray-900 truncate">
                    {{ props.perusahaan.nama_perusahaan }}
                </p>
                <p class="text-xs text-gray-500 truncate">
                    {{ props.perusahaan.alamat_perusahaan || "-" }}
                </p>
            </div>
        </div>

        <!-- SEARCH & INFO BAR -->
        <div
            class="bg-white rounded-xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
        >
            <div class="relative flex-1 max-w-md">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <circle cx="11" cy="11" r="8" stroke-width="2" />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-4.35-4.35"
                    />
                </svg>
                <input
                    type="text"
                    v-model="searchQuery"
                    placeholder="Cari nama guru atau catatan visit..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-[#005B7F] focus:border-[#005B7F] transition"
                />
            </div>

            <div class="text-xs text-gray-500 font-medium">
                Total Kunjungan Tercatat:
                <span class="font-bold text-gray-800"
                    >{{ props.riwayatVisit.length }} Data</span
                >
            </div>
        </div>

        <!-- TABEL RIWAYAT VISIT (READ-ONLY) -->
        <div
            class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-[#005B7F] text-white text-xs uppercase tracking-wider font-semibold"
                        >
                            <th class="py-3.5 px-4 text-center w-14">No</th>
                            <th class="py-3.5 px-4 min-w-[180px]">
                                Tanggal Kunjungan
                            </th>
                            <th class="py-3.5 px-4 min-w-[220px]">
                                Guru Pembimbing
                            </th>
                            <th class="py-3.5 px-4 min-w-[280px]">
                                Catatan Evaluasi Lapangan
                            </th>
                            <th class="py-3.5 px-4 text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        <tr
                            v-for="(item, index) in filteredVisit"
                            :key="item.id_visit"
                            class="hover:bg-sky-50/40 transition-colors"
                        >
                            <td
                                class="py-4 px-4 text-center font-medium text-gray-500"
                            >
                                {{ index + 1 }}
                            </td>
                            <td
                                class="py-4 px-4 font-semibold text-gray-900 whitespace-nowrap"
                            >
                                {{ formatDate(item.tanggal_visit) }}
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-bold text-gray-800 leading-snug">
                                    {{
                                        item.guru?.nama_guru ||
                                        "Guru Pembimbing Sekolah"
                                    }}
                                </p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    NIP:
                                    {{
                                        item.guru?.nomor_induk_kepegawaian ||
                                        "-"
                                    }}
                                </p>
                            </td>
                            <td class="py-4 px-4">
                                <p
                                    class="text-gray-600 line-clamp-2 text-xs sm:text-sm"
                                >
                                    {{
                                        item.catatan ||
                                        "Tidak ada catatan tambahan."
                                    }}
                                </p>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <Link
                                    :href="route('visit.show', item.id_visit)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#005B7F] hover:bg-[#004865] text-white text-xs font-semibold rounded-lg shadow-sm transition-all"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>

                        <!-- EMPTY STATE -->
                        <tr v-if="filteredVisit.length === 0">
                            <td colspan="5" class="py-12 px-4 text-center">
                                <div
                                    class="max-w-xs mx-auto flex flex-col items-center"
                                >
                                    <p class="font-bold text-gray-700 text-base">
                                        Belum Ada Catatan Kunjungan
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Guru pembimbing sekolah belum
                                        mencatatkan laporan kunjungan fisik
                                        untuk tempat PKL Anda.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="mt-4 text-xs text-gray-500">
            Halaman ini bersifat <strong>Read-Only</strong> (hanya baca).
            Catatan kunjungan dicatat oleh Guru Pembimbing saat visit lapangan.
        </p>
    </div>
</template>

