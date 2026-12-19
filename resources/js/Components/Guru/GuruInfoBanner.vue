<script setup>
import GuruIcon from "./GuruIcon.vue";

defineProps({
    text: {
        type: String,
        default: "",
    },
});
</script>

<template>
    <div
        class="flex items-start gap-2.5 w-full rounded-[8px] bg-[#E1F5FE] px-3.5 py-3.5 text-[#0277BD]"
    >
        <GuruIcon name="info" :size="16" class="mt-0.5 shrink-0 text-[#0277BD]" />
        <div class="text-[11px] sm:text-[12px] leading-[1.55] font-normal">
            <slot>{{ text }}</slot>
        </div>
    </div>
</template>
