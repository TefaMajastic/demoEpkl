<script setup>
const props = defineProps({
    name: {
        type: String,
        required: true,
    },
});

// ambil semua svg dari semua subfolder icons
const icons = import.meta.glob("../icons/**/*.svg", {
    eager: true,
    import: "default",
});

// cari file berdasarkan name
const getIcon = () => {
    const path = `../icons/${props.name}.svg`;
    return icons[path] ?? null;
};
</script>

<template>
    <img v-if="getIcon()" :src="getIcon()" alt="icon" />

    <!-- fallback kalau tidak ketemu -->
    <span v-else class="text-red-500 text-xs"> icon not found </span>
</template>
