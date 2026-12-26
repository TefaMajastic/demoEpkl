<script setup>
import { onMounted, ref } from "vue";

const props = defineProps({
    height: { type: Number, default: 140 },
    hint: { type: String, default: "Tanda tangan / paraf di area putih di bawah menggunakan jari atau mouse" },
});

const emit = defineEmits(["update:modelValue"]);

const canvasRef = ref(null);
const hasDrawn = ref(false);
let ctx = null;
let drawing = false;

onMounted(() => {
    const canvas = canvasRef.value;
    if (!canvas) return;
    ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.lineWidth = 2.5;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.strokeStyle = "#0F172A";
});

const getPoint = (e) => {
    const canvas = canvasRef.value;
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / (rect.width || 1);
    const scaleY = canvas.height / (rect.height || 1);
    return {
        x: (e.clientX - rect.left) * scaleX,
        y: (e.clientY - rect.top) * scaleY,
    };
};

const startDraw = (e) => {
    if (!ctx) return;
    drawing = true;
    const pt = getPoint(e);
    ctx.beginPath();
    ctx.moveTo(pt.x, pt.y);
};

const moveDraw = (e) => {
    if (!drawing || !ctx) return;
    const pt = getPoint(e);
    ctx.lineTo(pt.x, pt.y);
    ctx.stroke();
    hasDrawn.value = true;
};

const endDraw = () => {
    if (!drawing) return;
    drawing = false;
    if (hasDrawn.value && canvasRef.value) {
        emit("update:modelValue", canvasRef.value.toDataURL("image/png"));
    }
};

const clear = () => {
    const canvas = canvasRef.value;
    if (!canvas || !ctx) return;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    hasDrawn.value = false;
    emit("update:modelValue", "");
};

defineExpose({ clear, hasDrawn });
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] text-[#607D8B]">{{ hint }}</p>
            <button
                type="button"
                @click="clear"
                class="text-[11px] font-semibold text-[#C62828] hover:underline shrink-0"
            >
                Bersihkan
            </button>
        </div>
        <canvas
            ref="canvasRef"
            width="520"
            :height="height"
            class="w-full rounded-[10px] border-2 border-dashed border-[#B0BEC5] bg-white touch-none cursor-crosshair"
            @pointerdown.prevent="startDraw"
            @pointermove.prevent="moveDraw"
            @pointerup="endDraw"
            @pointerleave="endDraw"
            @pointercancel="endDraw"
        />
    </div>
</template>
