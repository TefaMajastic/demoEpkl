<script setup>
import { computed } from "vue";

const props = defineProps({
    name: {
        type: String,
        default: "Guru",
    },
    src: {
        type: String,
        default: null,
    },
    sizeClass: {
        type: String,
        default: "w-9 h-9 text-xs",
    },
});

const initials = computed(() => {
    const cleaned = String(props.name || "G")
        .replace(/,\s*(S\.Pd\.|S\.Kom\.|M\.Pd\.|M\.Kom\.|S\.T\.)/gi, "")
        .trim();
    const parts = cleaned.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});
</script>

<template>
    <div
        class="rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-[#E1F5FE] text-[#0277BD] font-semibold border border-[#E0E7ED] select-none"
        :class="sizeClass"
    >
        <img
            v-if="src"
            :src="src"
            :alt="name"
            class="w-full h-full object-cover"
        />
        <span v-else>{{ initials }}</span>
    </div>
</template>
