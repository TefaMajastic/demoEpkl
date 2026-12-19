<script setup>
import GuruIcon from "./GuruIcon.vue";

defineProps({
    message: {
        type: String,
        default: "",
    },
    type: {
        type: String,
        default: "success", // success | error | info
    },
});

const emit = defineEmits(["close"]);
</script>

<template>
    <div
        v-if="message"
        class="flex items-center justify-between gap-3 w-full rounded-[8px] px-[18px] py-[14px] text-[12px] font-medium"
        :class="
            type === 'error'
                ? 'bg-[#FDEEEE] text-[#D32F2F]'
                : type === 'info'
                  ? 'bg-[#E1F5FE] text-[#0277BD]'
                  : 'bg-[#EDF7EE] text-[#18794E]'
        "
    >
        <div class="flex items-center gap-2.5">
            <GuruIcon
                :name="type === 'error' ? 'alert' : 'check-circle'"
                :size="16"
                class="shrink-0"
            />
            <span>{{ message }}</span>
        </div>
        <button
            type="button"
            @click="emit('close')"
            class="p-1 rounded hover:bg-black/5 transition"
            aria-label="Tutup notifikasi"
        >
            <GuruIcon name="x" :size="14" />
        </button>
    </div>
</template>
