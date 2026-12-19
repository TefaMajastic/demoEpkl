<template>
    <div
        class="inline-flex items-center justify-center gap-2 px-4 py-1.5 rounded-lg text-sm font-semibold"
        :class="badgeClasses"
    >
        <span class="w-1.5 h-1.5 rounded-full" :class="dotClass"></span>
        {{ displayLabel }}
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true
    },
    // Optional label override
    label: {
        type: String,
        default: null
    }
});

const normalizeStatus = (status) => {
    if (!status) return 'default';
    const s = status.toLowerCase();
    if (s === 'pending' || s === 'menunggu' || s === 'diperiksa' || s === 'diverifikasi') return 'pending';
    if (s === 'approved' || s === 'disetujui' || s === 'terverifikasi' || s === 'verified') return 'approved';
    if (s === 'rejected' || s === 'ditolak') return 'rejected';
    return 'default';
};

const badgeClasses = computed(() => {
    const status = normalizeStatus(props.status);
    if (status === 'pending') return 'bg-orange-100 text-orange-500';
    if (status === 'approved') return 'bg-[#E9F9E9] text-success';
    if (status === 'rejected') return 'bg-red-100 text-danger';
    return 'bg-gray-100 text-gray-500';
});

const dotClass = computed(() => {
    const status = normalizeStatus(props.status);
    if (status === 'pending') return 'bg-orange-500';
    if (status === 'approved') return 'bg-success';
    if (status === 'rejected') return 'bg-danger';
    return 'bg-gray-500';
});

const displayLabel = computed(() => {
    if (props.label) return props.label;
    if (!props.status) return '-';

    const s = props.status.toLowerCase();
    if (s === 'pending' || s === 'diperiksa' || s === 'menunggu') return 'Menunggu';
    if (s === 'approved' || s === 'disetujui') return 'Disetujui';
    if (s === 'rejected' || s === 'ditolak') return 'Ditolak';
    return props.status;
});
</script>
