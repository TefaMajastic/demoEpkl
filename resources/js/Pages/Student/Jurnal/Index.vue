<template>
    <div class="min-h-screen">
        <!-- TITLE -->
        <div class="px-6 py-6 text-center">
            <h1 class="font-extrabold text-2xl">Jurnal Harian</h1>
            <p class="text-gray-600">Laporan kegiatan Praktik Kerja Lapangan</p>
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
                        <span>Minggu ke {{ minggu }} :</span>
                    </div>

                    <!-- Dropdown -->
                    <div class="mt-3 flex items-center gap-3">
                        <span class="text-sm font-medium">Pilih Minggu:</span>

                        <div class="relative">
                            <select
                                v-model="minggu"
                                class="appearance-none bg-sky-700 hover:bg-sky-800 text-white font-semibold px-4 pr-10 py-2 rounded-lg shadow outline-none cursor-pointer"
                            >
                                <option value="1">Minggu 1</option>
                                <option value="2">Minggu 2</option>
                                <option value="3">Minggu 3</option>
                                <option value="4">Minggu 4</option>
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
                <button
                    @click="tambahBaris"
                    class="bg-white text-sky-600 font-semibold px-5 py-2 rounded-lg shadow hover:scale-105 transition"
                >
                    Tambah
                </button>
            </div>
        </div>

        <!-- TABLE -->
        <div class="px-6 mt-4 overflow-x-auto">
            <table
                class="w-full text-sm shadow-md border-collapse rounded-md overflow-hidden"
            >
                <thead class="bg-sky-900 h-9 text-white">
                    <tr>
                        <th class="p-2">No</th>
                        <th class="p-2">Hari / Tanggal Pelaksanaan</th>
                        <th class="p-2">Uraian Kegiatan</th>
                        <th class="p-2">Paraf Pembimbing</th>
                        <th class="p-2"></th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="(row, index) in jurnal"
                        :key="row.id"
                        class="border-t"
                    >
                        <td class="text-center font-bold">{{ index + 1 }}</td>

                        <td class="p-2 text-center pb-4 pt-4">
                            <input
                                type="date"
                                class="border border-gray-300 rounded-lg p-1 px-4"
                                v-model="row.tanggal"
                            />
                        </td>

                        <td class="p-2 pb-4 pt-4">
                            <input
                                type="text"
                                class="border border-gray-300 rounded-lg p-4 w-full"
                                placeholder="Deskripsi kegiatan yang dilakukan"
                                v-model="row.kegiatan"
                            />
                        </td>

                        <!-- PARAF -->
                        <td class="text-center">
                            <button
                                @click="openParaf(index)"
                                class="bg-sky-500 hover:bg-sky-600 text-white font-semibold px-6 py-2 rounded-lg shadow transition"
                            >
                                Paraf
                            </button>
                        </td>

                        <td class="text-center">
                            <button
                                @click="hapusBaris(index)"
                                class="text-red-500 hover:scale-110 transition"
                            >
                                <Icon name="action/Trash" class="w-5 h-5" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <button
                @click="tambahBaris"
                class="w-full bg-sky-500 hover:bg-sky-600 text-white font-extrabold py-3 mt-3 rounded-lg shadow transition"
            >
                + Tambah Baris
            </button>
        </div>

        <!-- KETERANGAN -->
        <div class="px-6 mt-7 mb-4">
            <h1 class="font-bold mb-2 flex items-center gap-2">
                <Icon name="info/Note" class="w-7 h-7" />
                Keterangan
            </h1>

            <textarea
                v-model="keterangan"
                rows="4"
                class="w-full border border-gray-300 rounded p-2"
                placeholder="Tambahkan keterangan jika diperlukan"
            ></textarea>
        </div>

        <!-- ACTION -->
        <div class="px-6 py-4 space-y-3">
            <button
                @click="simpan"
                class="w-full bg-gray-400 text-white py-3 rounded-lg font-semibold flex items-center justify-center gap-2"
            >
                <Icon name="action/simpan" class="w-6 h-6" />
                Simpan Data
            </button>

            <button
                @click="cetak"
                class="w-full bg-sky-500 hover:bg-sky-600 text-white py-3 rounded-lg font-semibold flex items-center justify-center gap-2 shadow"
            >
                <Icon name="action/cetakputih" class="w-6 h-6" />
                Cetak Dokumen
            </button>
        </div>

        <!-- ================= POPUP PARAF ================= -->
        <div
            v-if="showParaf"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50"
        >
            <div class="bg-white w-[550px] rounded-lg shadow-lg px-6 py-4">
                <div class="flex justify-between items-center mb-3">
                    <h2 class="font-semibold text-base">Paraf Pembimbing</h2>
                    <button
                        @click="showParaf = false"
                        class="text-gray-500 text-xl"
                    >
                        &times;
                    </button>
                </div>

                <div class="border rounded-lg p-4">
                    <canvas
                        ref="parafCanvas"
                        width="480"
                        height="200"
                        class="w-full bg-white rounded cursor-crosshair"
                        @mousedown="startParaf"
                        @mousemove="drawParaf"
                        @mouseup="stopParaf"
                        @mouseleave="stopParaf"
                    ></canvas>
                </div>

                <div class="flex justify-end gap-3 mt-4">
                    <p class="text-xs">
                        Tanda tangan dapat dibuat menggunakan mouse, pena, atau
                        ujung jari pada perangkat layar sentuh.
                    </p>
                    <button
                        @click="clearParaf"
                        class="px-4 py-1 bg-sky-100 rounded text-blue-500"
                    >
                        Hapus
                    </button>
                    <button
                        @click="saveParaf"
                        class="px-4 py-1 bg-blue-700 text-white rounded"
                    >
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, nextTick } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AppLayout });

const minggu = ref("1");
const keterangan = ref("");

const jurnal = ref([
    {
        id: Date.now(),
        tanggal: "",
        kegiatan: "",
        ctx: null,
        drawing: false,
        paraf: "",
    },
]);

// ========= PARAF =========
const showParaf = ref(false);
const activeIndex = ref(null);
const isDrawing = ref(false);
const parafCanvas = ref(null);
let parafCtx = null;

const openParaf = async (index) => {
    activeIndex.value = index;
    showParaf.value = true;
    await nextTick();

    parafCtx = parafCanvas.value.getContext("2d");
    parafCtx.lineWidth = 2;
    parafCtx.lineCap = "round";

    if (jurnal.value[index].paraf) {
        const img = new Image();
        img.src = jurnal.value[index].paraf;
        img.onload = () => parafCtx.drawImage(img, 0, 0);
    }
};

const startParaf = (e) => {
    isDrawing.value = true;
    const rect = parafCanvas.value.getBoundingClientRect();
    parafCtx.beginPath();
    parafCtx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
};

const drawParaf = (e) => {
    if (!isDrawing.value) return;
    const rect = parafCanvas.value.getBoundingClientRect();
    parafCtx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
    parafCtx.stroke();
};

const stopParaf = () => (isDrawing.value = false);

const clearParaf = () => {
    parafCtx.clearRect(0, 0, parafCanvas.value.width, parafCanvas.value.height);
};

const saveParaf = () => {
    jurnal.value[activeIndex.value].paraf =
        parafCanvas.value.toDataURL("image/png");
    showParaf.value = false;
};

// ========= LAINNYA =========
const tambahBaris = async () => {
    jurnal.value.push({
        id: Date.now() + Math.random(),
        tanggal: "",
        kegiatan: "",
        ctx: null,
        drawing: false,
        paraf: "",
    });
    await nextTick();
};

const hapusBaris = (i) => jurnal.value.splice(i, 1);

const resetJurnal = () => {
    jurnal.value = [
        {
            id: Date.now(),
            tanggal: "",
            kegiatan: "",
            ctx: null,
            drawing: false,
            paraf: "",
        },
    ];
};

const simpan = () => {
    console.log({
        minggu: minggu.value,
        jurnal: jurnal.value,
        keterangan: keterangan.value,
    });
    alert("Data berhasil disimpan!");
};

const cetak = () => window.print();
</script>
