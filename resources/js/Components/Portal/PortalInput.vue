<script setup>
defineProps({
    label: {
        type: String,
        default: "",
    },
    modelValue: {
        type: [String, Number],
        default: "",
    },
    type: {
        type: String,
        default: "text",
    },
    placeholder: {
        type: String,
        default: "",
    },
    list: {
        type: String,
        default: undefined,
    },
});

const emit = defineEmits(["update:modelValue", "change"]);
</script>

<template>
    <div>
        <label v-if="label" class="block text-[11px] font-semibold text-[#263238] mb-1">
            {{ label }}
        </label>
        <input
            :value="modelValue"
            :type="type"
            :list="list"
            :placeholder="placeholder"
            @input="emit('update:modelValue', $event.target.value)"
            @change="emit('change', $event)"
            class="w-full rounded-[8px] border border-[#CFD8DC] px-3 py-2 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
        />
        <slot />
    </div>
</template>
