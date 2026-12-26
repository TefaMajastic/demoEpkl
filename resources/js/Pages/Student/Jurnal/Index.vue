<template>
    <Head title="Jurnal Harian" />

    <div class="min-h-screen">
        <!-- TITLE -->
        <div class="px-6 py-6 text-center">
            <h1 class="font-extrabold text-2xl">Jurnal Harian</h1>
            <p class="text-gray-600">Laporan kegiatan Praktik Kerja Lapangan</p>
        </div>

        <!-- FEEDBACK ALERTS -->
        <div class="px-6 mb-4 space-y-2">
            <div
                v-if="flashSuccess"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="form.errors.tanggal || form.errors.general"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ form.errors.tanggal || form.errors.general }}
            </div>

            <div
                v-if="!hasActivePkl"
                class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-700"
            >
                Data penempatan PKL aktif belum tersedia. Silakan hubungi pembimbing atau kaprodi.
            </div>
        </div>

        <!-- WEEK CARD -->
        <div class="px-6">
            <div
                class="rounded-xl px-6 py-5 text-white flex flex-col md:flex-row md:items-center md:justify-between gap-4 shadow-md bg-gradient-to-r from-sky-600 to-sky-500"
            >
                <!-- LEFT -->
                <div>
                    <!-- Title -->
                    <div class="flex items-center gap-3 text-xl font-extrabold">
                        <Icon name="info/Calendarputih" class="w-9 h-9" />
                        <span>Minggu ke {{ selectedMinggu }} :</span>
                    </div>

                    <!-- Dropdown -->
                    <div class="mt-3 flex items-center gap-3">
                        <span class="text-sm font-medium">Pilih Minggu:</span>

                        <div class="relative">
                            <select
                                v-model="selectedMinggu"
                                @change="gantiMinggu"
                                :disabled="daftarMinggu.length === 0"
                                class="appearance-none bg-sky-700 hover:bg-sky-800 text-white font-semibold px-4 pr-10 py-2 rounded-lg shadow outline-none cursor-pointer disabled:opacity-60"
                            >
                                <option
                                    v-for="item in daftarMinggu"
                                    :key="item.minggu"
                                    :value="item.minggu"
                                >
                                    {{ item.label }}
                                </option>
                            </select>

                            <!-- Arrow -->
                            <div
                                class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-white"
                            >
                                ▾
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT BUTTON -->
                <div class="flex flex-col items-start md:items-end gap-1">
                    <button
                        type="button"
                        @click="bukaInputHariIni"
                        :disabled="sudahIsiHariIni || !hasActivePkl"
                        class="font-semibold px-5 py-2 rounded-lg shadow transition print:hidden"
                        :class="
                            sudahIsiHariIni || !hasActivePkl
                                ? 'bg-white/60 text-sky-900 cursor-not-allowed'
                                : 'bg-white text-sky-600 hover:scale-105'
                        "
                    >
                        {{ sudahIsiHariIni ? "Jurnal Hari Ini Terisi" : "Tambah Data" }}
                    </button>
                    <span v-if="sudahIsiHariIni" class="text-xs text-sky-100">
                        Anda sudah mengisi jurnal untuk {{ today.label }}.
                    </span>
                </div>
            </div>
        </div>

        <!-- TABLE -->
        <div class="px-6 mt-4 overflow-x-auto">
            <table
                class="w-full text-sm shadow-md border-collapse rounded-md overflow-hidden bg-white"
            >
                <thead class="bg-sky-900 h-9 text-white">
                    <tr>
                        <th class="p-2 w-12">No</th>
                        <th class="p-2 w-60">Hari / Tanggal Pelaksanaan</th>
                        <th class="p-2">Uraian Kegiatan</th>
                        <th class="p-2 w-44">Status Verifikasi</th>
                        <th class="p-2 w-24 text-center print:hidden">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <!-- DATA TERSIMPAN DARI DATABASE -->
                    <tr
                        v-for="(row, index) in jurnal"
                        :key="row.id_jurnal"
                        class="border-t align-top"
                    >
                        <td class="text-center font-bold p-3 pt-4">
                            {{ index + 1 }}
                        </td>

                        <td class="p-2 text-center pb-4 pt-4">
                            <input
                                type="date"
                                :value="row.tanggal"
                                disabled
                                readonly
                                class="border border-gray-300 bg-gray-100 text-gray-700 rounded-lg p-1 px-4 cursor-not-allowed"
                            />
                            <div class="text-xs text-gray-500 mt-1">
                                {{ row.tanggal_label }}
                            </div>
                        </td>

                        <td class="p-3 pb-4 pt-4">
                            <p class="text-gray-800 whitespace-pre-line leading-relaxed">
                                {{ row.kegiatan }}
                            </p>
                            <p
                                v-if="row.catatan"
                                class="mt-2 text-xs text-gray-500 border-t pt-1.5"
                            >
                                <span class="font-semibold">Keterangan:</span>
                                {{ row.catatan }}
                            </p>
                            <span
                                v-if="row.is_edited"
                                class="inline-block mt-2 rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700"
                            >
                                Telah Diedit
                            </span>
                        </td>

                        <td class="text-center p-3 pt-4">
                            <StatusBadge v-bind="getBadgeProps(row)" />
                        </td>

                        <td class="text-center p-3 pt-4 print:hidden">
                            <button
                                v-if="canEdit(row)"
                                type="button"
                                @click="openEdit(row)"
                                class="inline-flex items-center gap-2 rounded-lg bg-sky-100 px-3 py-2 font-semibold text-sky-700 hover:bg-sky-200 transition"
                            >
                                <Icon name="action/edithitam" class="h-4 w-4" />
                                Edit
                            </button>
                            <span v-else class="text-xs text-gray-400">—</span>
                        </td>
                    </tr>

                    <!-- BARIS INPUT HARI INI (TERKUNCI KE TANGGAL SERVER) -->
                    <tr
                        v-if="showInputRow && !sudahIsiHariIni && hasActivePkl"
                        class="border-t bg-sky-50/40 align-top"
                    >
                        <td class="text-center font-bold p-3 pt-4">
                            {{ jurnal.length + 1 }}
                        </td>

                        <td class="p-2 text-center pb-4 pt-4">
                            <input
                                type="date"
                                :value="today.iso"
                                disabled
                                readonly
                                aria-label="Tanggal Pelaksanaan (Terkunci)"
                                class="border border-sky-300 bg-gray-100 text-gray-700 rounded-lg p-1 px-4 cursor-not-allowed"
                            />
                            <div class="text-xs text-sky-700 font-medium mt-1">
                                {{ today.label }}
                            </div>
                        </td>

                        <td class="p-2 pb-4 pt-4">
                            <textarea
                                ref="kegiatanInputRef"
                                v-model="form.kegiatan"
                                class="border border-gray-300 rounded-lg p-3 w-full min-w-[200px] min-h-[80px] text-sm resize-y focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition bg-white"
                                placeholder="Tuliskan uraian kegiatan hari ini..."
                                rows="3"
                            ></textarea>
                            <p
                                v-if="form.errors.kegiatan"
                                class="text-xs text-red-600 mt-1 font-medium"
                            >
                                {{ form.errors.kegiatan }}
                            </p>
                        </td>

                        <td class="text-center p-3 pt-4">
                            <StatusBadge v-bind="getBadgeProps({ status: 'pending' })" />
                        </td>
                        <td class="text-center p-3 pt-4 print:hidden">—</td>
                    </tr>

                    <!-- EMPTY STATE -->
                    <tr
                        v-if="jurnal.length === 0 && !showInputRow"
                        class="border-t"
                    >
                        <td colspan="5" class="p-6 text-center text-gray-500">
                            Belum ada catatan jurnal pada minggu ini.
                        </td>
                    </tr>
                </tbody>
            </table>

            <button
                v-if="!sudahIsiHariIni && !showInputRow && hasActivePkl"
                type="button"
                @click="bukaInputHariIni"
                class="w-full bg-sky-500 hover:bg-sky-600 text-white font-extrabold py-3 mt-3 rounded-lg shadow transition print:hidden"
            >
                + Tambah Baris
            </button>
        </div>

        <!-- KETERANGAN -->
        <div class="px-6 mt-7 mb-4">
            <h2 class="font-bold mb-2 flex items-center gap-2">
                <Icon name="info/Note" class="w-7 h-7" />
                Keterangan
            </h2>

            <textarea
                v-model="form.catatan"
                :disabled="!showInputRow || sudahIsiHariIni || !hasActivePkl"
                rows="4"
                class="w-full border border-gray-300 rounded p-2 disabled:bg-gray-100 disabled:text-gray-500"
                placeholder="Tambahkan keterangan atau catatan tambahan jika diperlukan (opsional)"
            ></textarea>
            <p
                v-if="form.errors.catatan"
                class="text-xs text-red-600 mt-1 font-medium"
            >
                {{ form.errors.catatan }}
            </p>
        </div>

        <!-- ACTION -->
        <div class="px-6 py-4 space-y-3 print:hidden">
            <button
                type="button"
                @click="simpan"
                :disabled="
                    form.processing ||
                    !showInputRow ||
                    sudahIsiHariIni ||
                    !hasActivePkl
                "
                class="w-full text-white py-3 rounded-lg font-semibold flex items-center justify-center gap-2 transition"
                :class="
                    form.processing ||
                    !showInputRow ||
                    sudahIsiHariIni ||
                    !hasActivePkl
                        ? 'bg-gray-400 cursor-not-allowed'
                        : 'bg-sky-600 hover:bg-sky-700 shadow'
                "
            >
                <Icon name="action/simpan" class="w-6 h-6" />
                {{ form.processing ? "Menyimpan..." : "Simpan Jurnal" }}
            </button>

            <button
                type="button"
                @click="cetak"
                class="w-full bg-sky-500 hover:bg-sky-600 text-white py-3 rounded-lg font-semibold flex items-center justify-center gap-2 shadow"
            >
                <Icon name="action/cetakputih" class="w-6 h-6" />
                Cetak Dokumen
            </button>
        </div>

        <!-- EDIT MODAL -->
        <div
            v-if="showEdit"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4 print:hidden"
        >
            <div class="bg-white w-full max-w-[620px] rounded-lg shadow-lg px-6 py-5">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-lg">Koreksi Jurnal Harian</h2>
                    <button type="button" @click="closeEdit" class="text-gray-500 text-xl leading-none" aria-label="Tutup">&times;</button>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal</label>
                    <input
                        type="date"
                        :value="editJurnal?.tanggal"
                        disabled
                        readonly
                        class="w-full border border-gray-300 bg-gray-100 text-gray-600 rounded-lg p-2 cursor-not-allowed"
                    />
                    <p class="mt-1 text-xs text-gray-500">Tanggal jurnal terkunci.</p>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Uraian Kegiatan</label>
                    <textarea
                        v-model="editForm.kegiatan"
                        rows="4"
                        class="w-full border border-gray-300 rounded-lg p-3 outline-none focus:ring-2 focus:ring-sky-500"
                    ></textarea>
                    <p v-if="editForm.errors.kegiatan" class="text-xs text-red-600 mt-1">
                        {{ editForm.errors.kegiatan }}
                    </p>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Catatan</label>
                    <textarea
                        v-model="editForm.catatan"
                        rows="3"
                        class="w-full border border-gray-300 rounded-lg p-3 outline-none focus:ring-2 focus:ring-sky-500"
                    ></textarea>
                    <p v-if="editForm.errors.catatan" class="text-xs text-red-600 mt-1">
                        {{ editForm.errors.catatan }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="closeEdit" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-700 font-medium">Batal</button>
                    <button
                        type="button"
                        @click="saveEdit"
                        :disabled="editForm.processing"
                        class="px-4 py-2 rounded-lg bg-sky-600 text-white font-semibold disabled:bg-gray-400"
                    >
                        {{ editForm.processing ? "Menyimpan..." : "Simpan Koreksi" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import Icon from "@/Components/Icon.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { getBadgeProps } from "@/Utils/jurnalBadge.js";

defineOptions({ layout: AppLayout });

const props = defineProps({
    today: { type: Object, required: true },
    sudahIsiHariIni: { type: Boolean, default: false },
    mingguAktif: { type: Number, default: 1 },
    daftarMinggu: { type: Array, default: () => [] },
    jurnal: { type: Array, default: () => [] },
    hasActivePkl: { type: Boolean, default: true },
    flash_success: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => props.flash_success || page.props.flash?.success || null);

const selectedMinggu = ref(props.mingguAktif);
const showInputRow = ref(false);
const kegiatanInputRef = ref(null);
const showEdit = ref(false);
const editJurnal = ref(null);
const form = useForm({
    kegiatan: "",
    catatan: "",
});
const editForm = useForm({
    kegiatan: "",
    catatan: "",
});

watch(
    () => props.mingguAktif,
    (newVal) => {
        selectedMinggu.value = newVal;
    },
);

watch(
    () => props.sudahIsiHariIni,
    (sudah) => {
        if (sudah) showInputRow.value = false;
    },
);

const gantiMinggu = () => {
    router.get(
        route("journal.index"),
        { minggu: selectedMinggu.value },
        { preserveState: true, preserveScroll: true },
    );
};

const bukaInputHariIni = async () => {
    if (props.sudahIsiHariIni || !props.hasActivePkl) return;
    showInputRow.value = true;
    await nextTick();
    kegiatanInputRef.value?.focus();
};

const simpan = () => {
    if (props.sudahIsiHariIni || !showInputRow.value || !props.hasActivePkl) return;

    form.post(route("journal.store"), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showInputRow.value = false;
        },
    });
};

const cetak = () => {
    router.visit(route("journal.print", { minggu: selectedMinggu.value }));
};

const canEdit = (row) => {
    const status = String(row.status ?? "")
        .trim()
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[_-]+/g, " ");

    return ["pending", "rejected", "ditolak", "perlu revisi", "revisi"].includes(status);
};

const openEdit = (row) => {
    if (canEdit(row)) {
        editJurnal.value = row;
        editForm.kegiatan = row.kegiatan;
        editForm.catatan = row.catatan;
        showEdit.value = true;
    }
};

const closeEdit = () => {
    showEdit.value = false;
    editForm.reset();
};

const saveEdit = () => {
    editForm.put(route("journal.update", editJurnal.value.id_jurnal), {
        preserveScroll: true,
        onSuccess: () => {
            closeEdit();
        },
    });
};
</script>
