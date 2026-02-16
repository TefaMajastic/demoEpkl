<script setup>
import { reactive, ref } from "vue";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue"; // Import Layout agar Sidebar muncul
import Icon from "@/Components/Icon.vue"; // Import Komponen Icon
import { Head } from "@inertiajs/vue3";

const rows = reactive(
    Array.from({ length: 15 }, () => ({
        tanggal: "",
        datang: "",
        parafDatang: null,
        pulang: "",
        parafPulang: null,
        parafPembimbing: null,
        keterangan: "",
    })),
);

const tips = [
    "Isi data peserta PKL di bagian atas form",
    "Pilih bulan periode kehadiran yang akan dicatat",
    "Isi tanggal, jam datang/pulang, dan paraf untuk setiap hari kehadiran",
    "Paraf pembimbing diisi oleh pembimbing PKL di tempat DU/DI",
    "Kolom keterangan dapat diisi untuk catatan khusus (izin, sakit, dll)",
];

const showModal = ref(false);
const activeRow = ref(null);
const activeField = ref("");
const canvasRef = ref(null);
let ctx = null;
let drawing = false;

const openSignature = (rowIndex, field) => {
    activeRow.value = rowIndex;
    activeField.value = field;
    showModal.value = true;
    setTimeout(() => {
        ctx = canvasRef.value.getContext("2d");
        ctx.lineWidth = 3;
        ctx.lineCap = "round";
        ctx.strokeStyle = "#1e293b";
    }, 100);
};

const startDraw = (e) => {
    drawing = true;
    ctx.beginPath();
    ctx.moveTo(e.offsetX, e.offsetY);
};
const draw = (e) => {
    if (!drawing) return;
    ctx.lineTo(e.offsetX, e.offsetY);
    ctx.stroke();
};
const stopDraw = () => (drawing = false);
const clearCanvas = () => ctx.clearRect(0, 0, 400, 200);
const saveSignature = () => {
    rows[activeRow.value][activeField.value] =
        canvasRef.value.toDataURL("image/png");
    showModal.value = false;
};
</script>

<template>
    <Head title="Sistem Kehadiran" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8">
            <div
                class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden pb-10"
            >
                <div class="text-center py-10 border-b border-gray-100 mb-8">
                    <h1 class="text-2xl font-bold text-black tracking-tight">
                        Sistem Kehadiran PKL
                    </h1>
                    <p class="text-lg font-semibold text-gray-800 mt-1">
                        Data Kehadiran Peserta PKL di Tempat PKL (DU/DI)
                    </p>
                </div>

                <div class="px-6 mb-6 overflow-x-auto">
                    <table
                        class="w-full border-collapse bg-white rounded-lg overflow-hidden shadow-sm"
                    >
                        <thead>
                            <tr class="bg-[#005B7F] text-white text-center">
                                <th
                                    rowspan="2"
                                    class="border border-gray-300 p-3 text-sm font-bold w-12"
                                >
                                    No
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-300 p-3 text-sm font-bold"
                                >
                                    Hari / Tanggal
                                </th>
                                <th
                                    colspan="2"
                                    class="border border-gray-300 p-2 text-sm font-bold uppercase tracking-wider"
                                >
                                    Datang
                                </th>
                                <th
                                    colspan="2"
                                    class="border border-gray-300 p-2 text-sm font-bold uppercase tracking-wider"
                                >
                                    Pulang
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-300 p-3 text-sm font-bold"
                                >
                                    Paraf Pembimbing
                                </th>
                                <th
                                    rowspan="2"
                                    class="border border-gray-300 p-3 text-sm font-bold"
                                >
                                    Ket.
                                </th>
                            </tr>
                            <tr class="bg-[#005B7F] text-white text-center">
                                <th
                                    class="border border-gray-300 p-2 text-[10px] uppercase"
                                >
                                    Jam
                                </th>
                                <th
                                    class="border border-gray-300 p-2 text-[10px] uppercase"
                                >
                                    Paraf Siswa
                                </th>
                                <th
                                    class="border border-gray-300 p-2 text-[10px] uppercase"
                                >
                                    Jam
                                </th>
                                <th
                                    class="border border-gray-300 p-2 text-[10px] uppercase"
                                >
                                    Paraf Siswa
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="(row, i) in rows"
                                :key="i"
                                class="text-center group hover:bg-gray-50 transition-colors"
                            >
                                <td
                                    class="border border-gray-300 p-2 text-sm text-gray-600 font-medium"
                                >
                                    {{ i + 1 }}
                                </td>
                                <td class="border border-gray-300 p-1">
                                    <input
                                        type="date"
                                        v-model="row.tanggal"
                                        class="w-full border-none focus:ring-0 text-xs text-center bg-transparent"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1 w-24">
                                    <input
                                        type="time"
                                        v-model="row.datang"
                                        class="w-full border-none focus:ring-0 text-xs text-center bg-transparent"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1 w-28">
                                    <button
                                        v-if="!row.parafDatang"
                                        @click="openSignature(i, 'parafDatang')"
                                        class="text-[10px] font-bold text-sky-600 hover:underline"
                                    >
                                        PARAF
                                    </button>
                                    <img
                                        v-else
                                        :src="row.parafDatang"
                                        class="h-8 mx-auto object-contain"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1 w-24">
                                    <input
                                        type="time"
                                        v-model="row.pulang"
                                        class="w-full border-none focus:ring-0 text-xs text-center bg-transparent"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1 w-28">
                                    <button
                                        v-if="!row.parafPulang"
                                        @click="openSignature(i, 'parafPulang')"
                                        class="text-[10px] font-bold text-sky-600 hover:underline"
                                    >
                                        PARAF
                                    </button>
                                    <img
                                        v-else
                                        :src="row.parafPulang"
                                        class="h-8 mx-auto object-contain"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1 w-32">
                                    <button
                                        v-if="!row.parafPembimbing"
                                        @click="
                                            openSignature(i, 'parafPembimbing')
                                        "
                                        class="text-[10px] font-bold text-gray-400 border border-dashed border-gray-300 px-2 py-1 rounded italic"
                                    >
                                        Belum Paraf
                                    </button>
                                    <img
                                        v-else
                                        :src="row.parafPembimbing"
                                        class="h-8 mx-auto object-contain"
                                    />
                                </td>
                                <td class="border border-gray-300 p-1">
                                    <input
                                        v-model="row.keterangan"
                                        class="w-full border-none focus:ring-0 text-xs bg-transparent"
                                        placeholder="..."
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end gap-4 px-6 mb-12 mt-4">
                    <button
                        class="flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-bold text-sm shadow-sm hover:bg-gray-50 transition-all"
                    >
                        <Icon name="action/cetak" class="h-5 w-5" />
                        Cetak
                    </button>
                    <button
                        class="flex items-center gap-2 bg-[#039BE5] text-white px-6 py-2.5 rounded-lg font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all"
                    >
                        <Icon name="action/simpan" class="h-5 w-5" />
                        Simpan
                    </button>
                </div>

                <div class="px-8 mt-10">
                    <div class="flex items-center gap-2 text-[#039BE5] mb-3">
                        <Icon name="info/jadwal" class="h-7 w-7" />
                        <h2 class="text-xl font-bold">Petunjuk Pengisian:</h2>
                    </div>
                    <ul class="space-y-2 ml-9">
                        <li
                            v-for="(tip, idx) in tips"
                            :key="idx"
                            class="text-[#039BE5] font-medium flex items-start gap-2"
                        >
                            <span
                                class="mt-1.5 w-1.5 h-1.5 bg-[#039BE5] rounded-full shrink-0"
                            ></span>
                            {{ tip }}
                        </li>
                    </ul>
                </div>
            </div>

            <div
                v-if="showModal"
                class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4"
            >
                <div
                    class="bg-white p-6 rounded-[20px] shadow-2xl w-full max-w-md"
                >
                    <h2 class="text-lg font-bold mb-4 text-gray-800">
                        Bubuhkan Tanda Tangan
                    </h2>
                    <div
                        class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl overflow-hidden mb-4"
                    >
                        <canvas
                            ref="canvasRef"
                            width="400"
                            height="200"
                            class="w-full cursor-crosshair"
                            @mousedown="startDraw"
                            @mousemove="draw"
                            @mouseup="stopDraw"
                            @mouseleave="stopDraw"
                        />
                    </div>
                    <div class="flex justify-between gap-3">
                        <button
                            @click="clearCanvas"
                            class="px-4 py-2 text-sm font-bold text-gray-500 hover:text-red-500"
                        >
                            Hapus
                        </button>
                        <div class="flex gap-2">
                            <button
                                @click="showModal = false"
                                class="px-4 py-2 text-sm font-bold text-gray-400"
                            >
                                Batal
                            </button>
                            <button
                                @click="saveSignature"
                                class="bg-[#039BE5] text-white px-6 py-2 rounded-lg font-bold text-sm"
                            >
                                Simpan TTD
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Menghilangkan border default input saat fokus */
input:focus {
    outline: none;
    box-shadow: none;
}

/* Scrollbar halus untuk tabel di mobile */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}
.overflow-x-auto::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 10px;
}
</style>
