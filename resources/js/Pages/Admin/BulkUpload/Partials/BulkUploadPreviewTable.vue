<script setup>
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

defineProps({
    previewFilename: {
        type: String,
        default: "",
    },
    previewMode: {
        type: String,
        default: "update",
    },
    summary: {
        type: Object,
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
    totalRows: {
        type: Number,
        default: 0,
    },
    processingPreview: {
        type: Boolean,
        default: false,
    },
    committing: {
        type: Boolean,
        default: false,
    },
    canDownloadAccounts: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["commit", "editRow", "applySuggestion"]);

const statusBadgeClass = (code) => {
    if (code === "empty") return "bg-[#FEF3C7] text-[#92400E]";
    if (code === "skipped") return "bg-[#F1F5F9] text-[#475569]";
    return "bg-[#DCFCE7] text-[#166534]";
};
</script>

<template>
    <section class="bg-white rounded-[12px] border border-[#E0E7ED] p-5 sm:p-7 flex flex-col gap-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-[15px] font-semibold text-[#263238]">
                    Pratinjau Hasil Validasi Upload Terakhir
                </h2>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    <template v-if="previewFilename">
                        File: <span class="font-medium text-[#263238]">{{ previewFilename }}</span>
                        • Aksi: <span class="font-medium capitalize text-[#263238]">{{ previewMode }}</span>
                    </template>
                    <template v-else-if="processingPreview">
                        Sedang membaca dan memvalidasi isi file...
                    </template>
                    <template v-else>
                        Pilih atau seret file Excel (.xlsx/.xls/.csv) di atas agar pratinjau validasi langsung terbaca otomatis.
                    </template>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-3 py-1 rounded-[6px] bg-[#DCFCE7] text-[#166534] text-[11px] font-semibold">
                    {{ summary.ready }} Berhasil
                </span>
                <span class="px-3 py-1 rounded-[6px] bg-[#FEF3C7] text-[#92400E] text-[11px] font-semibold">
                    {{ summary.empty }} Dropdown Dikosongkan
                </span>
                <span
                    v-if="summary.skipped > 0"
                    class="px-3 py-1 rounded-[6px] bg-[#F1F5F9] text-[#475569] text-[11px] font-semibold"
                >
                    {{ summary.skipped }} Skip
                </span>
            </div>
        </div>

        <div
            v-if="processingPreview"
            class="rounded-[10px] border border-[#E0E7ED] bg-[#FAFCFE] px-6 py-14 flex flex-col items-center justify-center gap-3 text-center"
        >
            <svg
                class="w-8 h-8 animate-spin text-[#0277BD]"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>
            <div>
                <p class="text-[13px] font-semibold text-[#263238]">Memproses &amp; Memvalidasi File...</p>
                <p class="text-[11px] text-[#607D8B] mt-0.5">
                    Membaca sheet Data_Pembimbing, memeriksa sel ter-merge, serta mencocokkan master data.
                </p>
            </div>
        </div>

        <div v-else class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
            <table class="w-full min-w-[1060px] text-left border-collapse">
                <thead>
                    <tr class="bg-[#005A8D] text-white text-[11px] font-semibold">
                        <th class="px-3.5 py-3">No Perusahaan</th>
                        <th class="px-3.5 py-3">Perusahaan</th>
                        <th class="px-3.5 py-3">Alamat</th>
                        <th class="px-3.5 py-3">Kota</th>
                        <th class="px-3.5 py-3">NIS</th>
                        <th class="px-3.5 py-3">Nama Siswa</th>
                        <th class="px-3.5 py-3">Kelas</th>
                        <th class="px-3.5 py-3 text-center">Jumlah Anak</th>
                        <th class="px-3.5 py-3">Pembimbing</th>
                        <th class="px-3.5 py-3 text-center">Status</th>
                        <th class="px-3.5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#E0E7ED] text-[12px] text-[#263238]">
                    <tr v-if="rows.length === 0">
                        <td colspan="11" class="px-6 py-10 text-center text-[#607D8B]">
                            {{
                                totalRows === 0
                                    ? "Belum ada data pratinjau. Pilih atau seret file Excel (.xlsx/.xls/.csv) di atas untuk langsung membacanya."
                                    : "Tidak ada baris yang cocok dengan kata kunci pencarian."
                            }}
                        </td>
                    </tr>

                    <tr
                        v-for="row in rows"
                        :key="row.row_index"
                        class="hover:bg-[#F8FAFC] transition align-top"
                    >
                        <td class="px-3.5 py-3 font-medium text-[#455A64]">{{ row.no_perusahaan }}</td>

                        <td class="px-3.5 py-3 font-medium">
                            <span v-if="row.perusahaan" class="text-[#263238]">{{ row.perusahaan }}</span>
                            <span v-else class="text-[#94A3B8] italic">(Kosong)</span>
                            <div v-if="row.company_suggestion?.match" class="mt-1">
                                <button
                                    type="button"
                                    @click="emit('applySuggestion', { row, field: 'perusahaan', value: row.company_suggestion.match })"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#FEF3C7] text-[#92400E] hover:bg-[#FDE68A] text-[10px] font-semibold text-left"
                                >
                                    <span>Mirip master: Pakai "{{ row.company_suggestion.match }}"</span>
                                </button>
                            </div>
                        </td>

                        <td class="px-3.5 py-3 text-[#455A64] max-w-[210px]">{{ row.alamat || "-" }}</td>
                        <td class="px-3.5 py-3 text-[#455A64]">{{ row.kota || "-" }}</td>

                        <td class="px-3.5 py-3 font-mono text-[11px] text-[#263238]">
                            <span v-if="row.nis">{{ row.nis }}</span>
                            <span v-else class="text-[#94A3B8] italic">(Kosong)</span>
                        </td>

                        <td class="px-3.5 py-3 font-semibold text-[#263238]">
                            <span v-if="row.nama_siswa">{{ row.nama_siswa }}</span>
                            <span v-else class="text-[#94A3B8] italic font-normal">(Kosong)</span>
                        </td>

                        <td class="px-3.5 py-3 text-[#455A64] whitespace-nowrap">
                            <span v-if="row.kelas">{{ row.kelas }}</span>
                            <span v-else class="text-[#94A3B8] italic">(Kosong)</span>
                        </td>

                        <td class="px-3.5 py-3 text-center text-[#263238]">{{ row.jumlah_anak || "1" }}</td>

                        <td class="px-3.5 py-3">
                            <span v-if="row.pembimbing" class="text-[#263238]">{{ row.pembimbing }}</span>
                            <span v-else class="text-[#94A3B8] italic">(Kosong)</span>
                            <div v-if="row.guru_suggestion?.match" class="mt-1">
                                <button
                                    type="button"
                                    @click="emit('applySuggestion', { row, field: 'pembimbing', value: row.guru_suggestion.match })"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#FEF3C7] text-[#92400E] hover:bg-[#FDE68A] text-[10px] font-semibold text-left"
                                >
                                    <span>Mirip master: Pakai "{{ row.guru_suggestion.match }}"</span>
                                </button>
                            </div>
                        </td>

                        <td class="px-3.5 py-3 text-center">
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-[10px] font-semibold whitespace-nowrap"
                                :class="statusBadgeClass(row.status_code)"
                                :title="row.issues?.join(' | ') || ''"
                            >
                                {{ row.status_label }}
                            </span>
                            <p
                                v-if="row.issues?.length"
                                class="mt-1 text-[10px] text-[#B45309] leading-snug max-w-[160px] mx-auto"
                            >
                                {{ row.issues[0] }}
                            </p>
                        </td>

                        <td class="px-3.5 py-3 text-center">
                            <button
                                type="button"
                                @click="emit('editRow', row)"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] border border-[#BDE0FE] bg-[#F4FBFF] hover:bg-[#E1F5FE] text-[#0277BD] text-[11px] font-semibold transition"
                            >
                                <GuruIcon name="edit" :size="12" />
                                <span>Edit</span>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Bar Aksi Simpan di Bawah Tabel Pratinjau -->
        <div
            v-if="!processingPreview && (totalRows > 0 || canDownloadAccounts)"
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-[#EEF2F5]"
        >
            <p class="text-[11px] text-[#607D8B]">
                <template v-if="totalRows > 0">
                    <strong class="text-[#166534]">{{ summary.ready }}</strong> baris valid siap dikirim ke database<span v-if="summary.empty > 0">, <strong class="text-[#92400E]">{{ summary.empty }}</strong> bermasalah akan dilewati</span><span v-if="summary.skipped > 0">, <strong class="text-[#475569]">{{ summary.skipped }}</strong> skip</span>.
                </template>
                <template v-else>
                    Daftar akun baru dari unggahan terakhir masih tersedia untuk diunduh.
                </template>
            </p>

            <div class="flex flex-wrap items-center justify-end gap-2.5">
                <a
                    v-if="canDownloadAccounts"
                    href="/admin/bulk-upload/accounts-csv"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] border border-[#16A34A] bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#166534] text-[12px] font-semibold transition"
                >
                    <GuruIcon name="download" :size="15" />
                    <span>Unduh Akun Baru (.csv)</span>
                </a>

                <button
                    v-if="totalRows > 0"
                    type="button"
                    :disabled="committing || summary.ready === 0"
                    @click="emit('commit')"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[8px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[12px] font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed shadow-2xs"
                >
                    <svg
                        v-if="committing"
                        class="w-4 h-4 animate-spin text-white"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    <GuruIcon v-else name="check-circle" :size="15" />
                    <span>{{ committing ? "Menyimpan ke Database..." : `Simpan ${summary.ready} Data Valid` }}</span>
                </button>
            </div>
        </div>
    </section>
</template>
