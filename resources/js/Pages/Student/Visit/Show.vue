<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

defineOptions({ layout: AppLayout });

const props = defineProps({
    visit: {
        type: Object,
        required: true,
    },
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
    <Head :title="`Detail Kunjungan Guru #${props.visit.id_visit}`" />

    <div class="max-w-5xl mx-auto">
        <!-- BACK BUTTON -->
        <div class="mb-6">
            <Link
                :href="route('visit.index')"
                class="inline-flex items-center gap-2 text-sm font-semibold text-[#005B7F] hover:text-[#004865] transition"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-4 h-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18"
                    />
                </svg>
                Kembali ke Daftar Catatan Kunjungan
            </Link>
        </div>

        <!-- DETAIL CARD (READ-ONLY) -->
        <div
            class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden"
        >
            <!-- CARD HEADER -->
            <div
                class="bg-[#005B7F] px-6 py-6 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div>
                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/15 text-sky-100 mb-2"
                    >
                        Visit #{{ props.visit.id_visit }} • Read-Only
                    </span>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight">
                        Detail Catatan Kunjungan Guru
                    </h1>
                    <p class="text-sky-100 text-xs sm:text-sm mt-0.5">
                        Hasil evaluasi monitoring tatap muka Guru Pembimbing
                        Sekolah.
                    </p>
                </div>

                <div
                    class="bg-white/10 px-4 py-2 rounded-xl border border-white/20 text-left sm:text-right"
                >
                    <p
                        class="text-[11px] text-sky-200 uppercase font-semibold"
                    >
                        Tanggal Visit
                    </p>
                    <p class="text-sm sm:text-base font-extrabold text-white">
                        {{ formatDate(props.visit.tanggal_visit) }}
                    </p>
                </div>
            </div>

            <!-- METADATA -->
            <div class="p-6 sm:p-8 border-b border-gray-100">
                <h2
                    class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4"
                >
                    Informasi Kunjungan
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div
                        class="bg-gray-50/70 p-4 rounded-xl border border-gray-100"
                    >
                        <p class="text-xs text-gray-500 font-medium">
                            Guru Pembimbing Sekolah
                        </p>
                        <p class="text-base font-bold text-gray-900 mt-1">
                            {{
                                props.visit.guru?.nama_guru ||
                                "Guru Pembimbing Sekolah"
                            }}
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            NIP:
                            {{
                                props.visit.guru?.nomor_induk_kepegawaian || "-"
                            }}
                            <span v-if="props.visit.guru?.jabatan">
                                • {{ props.visit.guru.jabatan }}
                            </span>
                        </p>
                    </div>

                    <div
                        class="bg-gray-50/70 p-4 rounded-xl border border-gray-100"
                    >
                        <p class="text-xs text-gray-500 font-medium">
                            Mitra Industri yang Dikunjungi
                        </p>
                        <p class="text-base font-bold text-gray-900 mt-1">
                            {{
                                props.visit.perusahaan?.nama_perusahaan ||
                                "Perusahaan Mitra"
                            }}
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{
                                props.visit.perusahaan?.alamat_perusahaan || "-"
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- CATATAN EVALUASI -->
            <div class="p-6 sm:p-8">
                <h2
                    class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3"
                >
                    Catatan Evaluasi Lapangan & Saran Guru
                </h2>

                <div
                    class="bg-[#F8FAFC] border border-gray-200 rounded-xl p-5 text-gray-800 leading-relaxed text-sm whitespace-pre-line"
                >
                    {{
                        props.visit.catatan ||
                        "Tidak ada catatan evaluasi khusus pada kunjungan ini."
                    }}
                </div>

                <div
                    class="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-gray-500"
                >
                    <span>
                        Waktu Pencatatan Sistem:
                        <strong>{{ props.visit.created_at || "-" }}</strong>
                    </span>
                    <span class="text-gray-400">
                        Arsip Permanen (Read-Only)
                    </span>
                </div>
            </div>

            <!-- FOOTER -->
            <div
                class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-end"
            >
                <Link
                    :href="route('visit.index')"
                    class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-semibold rounded-lg transition"
                >
                    Tutup & Kembali
                </Link>
            </div>
        </div>
    </div>
</template>

