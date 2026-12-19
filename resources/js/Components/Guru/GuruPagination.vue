<script setup>
import { computed } from "vue";

const props = defineProps({
    currentPage: {
        type: Number,
        required: true,
    },
    totalItems: {
        type: Number,
        required: true,
    },
    perPage: {
        type: Number,
        default: 6,
    },
    itemLabel: {
        type: String,
        default: "data",
    },
});

const emit = defineEmits(["update:currentPage"]);

const totalPages = computed(() =>
    Math.max(1, Math.ceil(props.totalItems / props.perPage)),
);

const startItem = computed(() => {
    if (props.totalItems === 0) return 0;
    return (props.currentPage - 1) * props.perPage + 1;
});

const endItem = computed(() =>
    Math.min(props.totalItems, props.currentPage * props.perPage),
);

const pages = computed(() =>
    Array.from({ length: totalPages.value }, (_, i) => i + 1),
);

const goTo = (page) => {
    if (page >= 1 && page <= totalPages.value && page !== props.currentPage) {
        emit("update:currentPage", page);
    }
};
</script>

<template>
    <div
        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2"
    >
        <p class="text-[11px] text-[#607D8B]">
            <template v-if="totalItems === 0">
                Menampilkan 0 {{ itemLabel }}
            </template>
            <template v-else-if="totalItems <= perPage && currentPage === 1">
                Menampilkan {{ startItem }}–{{ endItem }} dari
                {{ totalItems }} {{ itemLabel }}
            </template>
            <template v-else>
                Menampilkan {{ startItem }}–{{ endItem }} dari
                {{ totalItems }} {{ itemLabel }}
            </template>
        </p>

        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="goTo(currentPage - 1)"
                :disabled="currentPage <= 1"
                class="min-w-[36px] h-[36px] px-3 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] transition flex items-center justify-center"
                :class="
                    currentPage <= 1
                        ? 'opacity-35 cursor-not-allowed'
                        : 'hover:bg-[#E1F5FE]'
                "
                aria-label="Halaman sebelumnya"
            >
                ‹
            </button>

            <button
                v-for="p in pages"
                :key="p"
                type="button"
                @click="goTo(p)"
                class="min-w-[36px] h-[36px] px-3 rounded-[7px] text-[12px] font-medium transition flex items-center justify-center"
                :class="
                    p === currentPage
                        ? 'bg-[#039BE5] text-white border border-[#039BE5]'
                        : 'bg-white text-[#0277BD] border border-[#E0E7ED] hover:bg-[#E1F5FE]'
                "
            >
                {{ p }}
            </button>

            <button
                type="button"
                @click="goTo(currentPage + 1)"
                :disabled="currentPage >= totalPages"
                class="min-w-[36px] h-[36px] px-3 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] transition flex items-center justify-center"
                :class="
                    currentPage >= totalPages
                        ? 'opacity-35 cursor-not-allowed'
                        : 'hover:bg-[#E1F5FE]'
                "
                aria-label="Halaman berikutnya"
            >
                ›
            </button>
        </div>
    </div>
</template>
