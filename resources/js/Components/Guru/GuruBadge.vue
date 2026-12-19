<script setup>
import { computed } from "vue";

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
    tone: {
        type: String,
        default: "", // optional override: green | blue | amber | red | slate
    },
});

const STATUS_TONE_MAP = {
    // Green (#EDF7EE / #2E7D32)
    selesai: "green",
    "sedang pkl": "green",
    approved: "green",
    disetujui: "green",
    masuk: "green",
    lulus: "green",
    terverifikasi: "green",
    "sudah diparaf": "green",
    tersimpan: "green",
    lengkap: "green",
    terunggah: "green",

    // Blue (#E1F5FE / #0277BD)
    "under review": "blue",
    "telah diedit": "blue",
    "siap yudisium": "blue",
    "menunggu pengesahan kaprodi": "blue",
    izin: "blue",
    sakit: "blue",
    "menunggu approval": "blue",
    revisi: "blue",
    "perlu perbaikan": "blue",

    // Amber (#FFF7E1 / #886400)
    pending: "amber",
    "menunggu paraf": "amber",
    "pra-pkl": "amber",
    "telat masuk": "amber",
    "belum diedit": "amber",
    "belum lengkap": "amber",
    remedial: "amber",
    "akun aktif": "amber",
    "belum dinilai": "amber",

    // Red (#FDEEEE / #D32F2F)
    rejected: "red",
    ditolak: "red",
    alpa: "red",
    "tidak lulus": "red",
    "belum diunggah": "slate",
    "belum ditetapkan": "slate",
};

const resolvedTone = computed(() => {
    if (props.tone) return props.tone;
    const key = String(props.status || "").trim().toLowerCase();
    return STATUS_TONE_MAP[key] ?? "slate";
});

const toneClasses = computed(() => {
    switch (resolvedTone.value) {
        case "green":
            return "bg-[#EDF7EE] text-[#2E7D32]";
        case "blue":
            return "bg-[#E1F5FE] text-[#0277BD]";
        case "amber":
            return "bg-[#FFF7E1] text-[#886400]";
        case "red":
            return "bg-[#FDEEEE] text-[#D32F2F]";
        default:
            return "bg-[#EEF2F5] text-[#607D8B]";
    }
});
</script>

<template>
    <span
        class="inline-flex items-center px-[9px] py-[4px] rounded-[5px] text-[10px] font-medium leading-[1.55] whitespace-nowrap"
        :class="toneClasses"
    >
        {{ status }}
    </span>
</template>
