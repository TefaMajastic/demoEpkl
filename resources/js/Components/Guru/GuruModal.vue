<script setup>
import { onMounted, onUnmounted } from "vue";
import GuruIcon from "./GuruIcon.vue";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: "",
    },
    subtitle: {
        type: String,
        default: "",
    },
    maxWidthClass: {
        type: String,
        default: "max-w-lg",
    },
    hideOnPrint: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["close"]);

const handleKeydown = (e) => {
    if (e.key === "Escape" && props.show) {
        emit("close");
    }
};

onMounted(() => window.addEventListener("keydown", handleKeydown));
onUnmounted(() => window.removeEventListener("keydown", handleKeydown));
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#263238]/40 backdrop-blur-[1px]"
            :class="hideOnPrint ? 'print:hidden' : ''"
            @click.self="emit('close')"
        >
            <div
                class="w-full rounded-[14px] bg-white border border-[#E0E7ED] shadow-xl overflow-hidden"
                :class="maxWidthClass"
                role="dialog"
                aria-modal="true"
            >
                <div
                    class="flex items-start justify-between gap-4 px-6 py-4 border-b border-[#E0E7ED]"
                >
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#263238]">
                            {{ title }}
                        </h3>
                        <p
                            v-if="subtitle"
                            class="text-[12px] text-[#607D8B] mt-0.5"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="emit('close')"
                        class="p-1.5 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238] transition"
                        aria-label="Tutup dialog"
                    >
                        <GuruIcon name="x" :size="18" />
                    </button>
                </div>

                <div class="px-6 py-5 max-h-[75vh] overflow-y-auto">
                    <slot />
                </div>

                <div
                    v-if="$slots.footer"
                    class="px-6 py-4 bg-[#F5F8FA] border-t border-[#E0E7ED] flex flex-wrap items-center justify-end gap-2.5"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
