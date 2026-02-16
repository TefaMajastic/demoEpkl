<script setup>
import { ref, nextTick, watch } from "vue";

const props = defineProps({
    show: Boolean,
    mode: String,
});

const emit = defineEmits(["close", "success"]);

// ===== canvas =====
const canvasSiswa = ref(null);
const canvasPembimbing = ref(null);

let ctxSiswa = null;
let ctxPembimbing = null;

let drawing = false;
let targetCtx = null;

const initCanvas = () => {
    if (!canvasSiswa.value) return;

    ctxSiswa = canvasSiswa.value.getContext("2d");
    ctxPembimbing = canvasPembimbing.value.getContext("2d");

    [ctxSiswa, ctxPembimbing].forEach((c) => {
        c.lineWidth = 2;
        c.lineCap = "round";
    });
};

// ketika modal muncul
watch(
    () => props.show,
    async (v) => {
        if (v) {
            await nextTick();
            initCanvas();
        }
    },
);

const start = (e, who) => {
    drawing = true;
    targetCtx = who === "siswa" ? ctxSiswa : ctxPembimbing;

    const rect =
        who === "siswa"
            ? canvasSiswa.value.getBoundingClientRect()
            : canvasPembimbing.value.getBoundingClientRect();

    targetCtx.beginPath();
    targetCtx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
};

const draw = (e, who) => {
    if (!drawing) return;

    const rect =
        who === "siswa"
            ? canvasSiswa.value.getBoundingClientRect()
            : canvasPembimbing.value.getBoundingClientRect();

    targetCtx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
    targetCtx.stroke();
};

const stop = () => (drawing = false);

const clearSiswa = () =>
    ctxSiswa.clearRect(0, 0, canvasSiswa.value.width, canvasSiswa.value.height);

const clearPembimbing = () =>
    ctxPembimbing.clearRect(
        0,
        0,
        canvasPembimbing.value.width,
        canvasPembimbing.value.height,
    );

const isSigned = () => {
    const blank = document.createElement("canvas");
    blank.width = canvasSiswa.value.width;
    blank.height = canvasSiswa.value.height;

    return (
        canvasSiswa.value.toDataURL() !== blank.toDataURL() &&
        canvasPembimbing.value.toDataURL() !== blank.toDataURL()
    );
};

const submit = () => {
    if (!isSigned()) return;
    emit("success");
    emit("close");
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-[99999] flex items-center justify-center"
    >
        <!-- background -->
        <div
            class="absolute inset-0 bg-black/50 backdrop-blur-sm"
            @click="$emit('close')"
        ></div>

        <!-- modal -->
        <div
            class="relative bg-white w-[500px] rounded-xl p-6 space-y-5 shadow-2xl"
        >
            <h2 class="font-bold text-lg text-center">
                {{ mode === "checkin" ? "Paraf Check In" : "Paraf Check Out" }}
            </h2>

            <div>
                <p class="font-semibold mb-2">Paraf Siswa</p>
                <canvas
                    ref="canvasSiswa"
                    width="450"
                    height="120"
                    class="border rounded-lg w-full"
                    @mousedown="(e) => start(e, 'siswa')"
                    @mousemove="(e) => draw(e, 'siswa')"
                    @mouseup="stop"
                    @mouseleave="stop"
                />
                <button @click="clearSiswa" class="text-sm text-red-500 mt-1">
                    Hapus
                </button>
            </div>

            <div>
                <p class="font-semibold mb-2">Paraf Pembimbing</p>
                <canvas
                    ref="canvasPembimbing"
                    width="450"
                    height="120"
                    class="border rounded-lg w-full"
                    @mousedown="(e) => start(e, 'pembimbing')"
                    @mousemove="(e) => draw(e, 'pembimbing')"
                    @mouseup="stop"
                    @mouseleave="stop"
                />
                <button
                    @click="clearPembimbing"
                    class="text-sm text-red-500 mt-1"
                >
                    Hapus
                </button>
            </div>

            <button
                @click="submit"
                :disabled="!isSigned()"
                class="w-full py-2 rounded-lg font-bold text-white"
                :class="isSigned() ? 'bg-blue-500' : 'bg-gray-300'"
            >
                Konfirmasi
            </button>

            <button
                @click="$emit('close')"
                class="w-full text-sm text-gray-500"
            >
                Batal
            </button>
        </div>
    </div>
</template>
