<script setup>
import { Head, Link, router } from "@inertiajs/vue3";

const props = defineProps({
    mingguAktif: { type: Number, default: 1 },
    weekMeta: { type: Object, required: true },
    daftarMinggu: { type: Array, default: () => [] },
    printedAt: { type: String, default: "" },
    meta: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
});

const triggerPrint = () => {
    window.print();
};

const changeWeek = (event) => {
    router.get("/journal/print", { minggu: Number(event.target.value) });
};
</script>

<template>
    <Head :title="`Cetak Logbook Jurnal — ${weekMeta.key}`" />

    <div class="min-h-screen bg-[#F5F8FA] py-6 px-4 print:bg-white print:p-0">
        <!-- Toolbar Cetak (tersembunyi saat dicetak) -->
        <div class="max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-white border border-[#E0E7ED] rounded-[12px] px-4 py-3 print:hidden">
            <div class="flex flex-wrap items-center gap-3">
                <Link
                    :href="`/journal?minggu=${mingguAktif}`"
                    class="px-3.5 py-2 rounded-[8px] border border-[#CFD8DC] bg-white hover:bg-[#F5F8FA] text-[12px] font-semibold text-[#263238]"
                >
                    ← Kembali ke Jurnal
                </Link>

                <select
                    :value="mingguAktif"
                    @change="changeWeek"
                    class="h-9 rounded-[8px] border border-[#CFD8DC] bg-white text-[12px] font-semibold text-[#0277BD] pl-3 pr-8"
                >
                    <option v-for="wk in daftarMinggu" :key="wk.minggu" :value="wk.minggu">
                        {{ wk.label }}
                    </option>
                </select>
            </div>

            <button
                type="button"
                @click="triggerPrint"
                class="px-5 py-2 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold shadow-xs transition"
            >
                Cetak / Simpan PDF
            </button>
        </div>

        <!-- Lembar Dokumen Cetak Resmi -->
        <article class="max-w-4xl mx-auto bg-white border border-[#E0E7ED] rounded-[12px] p-6 sm:p-10 print:border-0 print:rounded-none print:p-0 text-[#1E293B]">
            <header class="border-b-2 border-[#0F172A] pb-4 mb-5 text-center">
                <p class="text-[11px] font-semibold uppercase tracking-widest text-[#475569]">
                    SMK Negeri 1 Majalengka • Praktik Kerja Lapangan (E-PKL)
                </p>
                <h1 class="text-[20px] font-bold mt-1">
                    REKAPITULASI LOGBOOK JURNAL KEGIATAN HARIAN
                </h1>
                <p class="text-[12px] text-[#475569] mt-0.5">{{ weekMeta.label }}</p>
            </header>

            <section class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-1.5 text-[12px] mb-5">
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">Nama Siswa</span>
                    <span class="font-semibold">: {{ meta.nama_siswa }}</span>
                </div>
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">Perusahaan / DU/DI</span>
                    <span class="font-semibold">: {{ meta.perusahaan }}</span>
                </div>
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">NIS / Kelas</span>
                    <span>: {{ meta.nis }} • {{ meta.kelas }}</span>
                </div>
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">Pembimbing Sekolah</span>
                    <span>: {{ meta.guru_pembimbing }}</span>
                </div>
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">Program / Jurusan</span>
                    <span>: {{ meta.jurusan }}</span>
                </div>
                <div class="flex gap-2">
                    <span class="w-36 text-[#475569] shrink-0">Jadwal Hari Kerja</span>
                    <span class="font-semibold">: {{ meta.hari_kerja_label }}</span>
                </div>
            </section>

            <table class="w-full text-left border-collapse border border-[#334155] text-[12px]">
                <thead>
                    <tr class="bg-[#F1F5F9] text-[#0F172A]">
                        <th class="border border-[#334155] px-2.5 py-2 w-10 text-center">No</th>
                        <th class="border border-[#334155] px-3 py-2 w-44">Hari / Tanggal</th>
                        <th class="border border-[#334155] px-3 py-2">Uraian Kegiatan &amp; Catatan</th>
                        <th class="border border-[#334155] px-3 py-2 w-32 text-center">Status / Paraf</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="rows.length === 0">
                        <td colspan="4" class="border border-[#334155] px-4 py-8 text-center text-[#64748B] italic">
                            Belum ada hari kerja berjalan pada minggu ini.
                        </td>
                    </tr>
                    <tr
                        v-for="(row, idx) in rows"
                        :key="row.tanggal_iso"
                        :class="row.is_empty ? 'bg-[#FFFDF5]' : 'bg-white'"
                        class="align-top"
                    >
                        <td class="border border-[#334155] px-2.5 py-2.5 text-center">{{ idx + 1 }}</td>
                        <td class="border border-[#334155] px-3 py-2.5 font-medium whitespace-nowrap">
                            {{ row.tanggal_label }}
                        </td>
                        <td class="border border-[#334155] px-3 py-2.5">
                            <template v-if="row.is_empty">
                                <span class="italic text-[#64748B]">(Tidak ada catatan kegiatan — baris kosong)</span>
                            </template>
                            <template v-else>
                                <p class="whitespace-pre-line leading-relaxed">{{ row.kegiatan }}</p>
                                <p v-if="row.catatan" class="text-[11px] text-[#475569] mt-1">
                                    Catatan: {{ row.catatan }}
                                </p>
                                <p v-if="row.is_edited" class="text-[10px] text-[#B45309] mt-1 italic">
                                    * Telah dikoreksi
                                </p>
                            </template>
                        </td>
                        <td class="border border-[#334155] px-3 py-2.5 text-center text-[11px]">
                            {{ row.status_label }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="mt-3 text-[10px] text-[#64748B]">
                Dicetak melalui Sistem E-PKL SMKN 1 Majalengka pada {{ printedAt }}. Baris kosong menandakan hari kerja ({{ meta.hari_kerja_label }}) tanpa entri jurnal.
            </p>

            <!-- Kolom Tanda Tangan -->
            <footer class="mt-10 grid grid-cols-3 gap-6 text-center text-[12px]">
                <div>
                    <p class="text-[#475569]">Peserta PKL,</p>
                    <div class="h-16" />
                    <p class="font-semibold underline">{{ meta.nama_siswa }}</p>
                    <p class="text-[11px] text-[#475569]">NIS. {{ meta.nis }}</p>
                </div>
                <div>
                    <p class="text-[#475569]">Pembimbing Industri (DU/DI),</p>
                    <div class="h-16" />
                    <p class="font-semibold underline">{{ meta.pembimbing_dudi }}</p>
                    <p class="text-[11px] text-[#475569]">{{ meta.perusahaan }}</p>
                </div>
                <div>
                    <p class="text-[#475569]">Guru Pembimbing Sekolah,</p>
                    <div class="h-16" />
                    <p class="font-semibold underline">{{ meta.guru_pembimbing }}</p>
                    <p class="text-[11px] text-[#475569]">SMKN 1 Majalengka</p>
                </div>
            </footer>
        </article>
    </div>
</template>
