<script setup>
import Icon from "@/Components/Icon.vue";

const emit = defineEmits(["select", "close"]);

const options = [
    {
        type: "masuk",
        title: "Masuk",
        subtitle: "Ambil foto wajah (WebP) dan verifikasi lokasi GPS",
        icon: "info/kamera",
        iconBg: "bg-sky-100",
        iconColor: "text-[#039BE5]",
        hoverClass: "hover:border-[#039BE5] hover:bg-sky-50",
    },
    {
        type: "izin",
        title: "Izin",
        subtitle: "Masukkan dokumen untuk keperluan izin",
        icon: "info/izin",
        iconBg: "bg-orange-100",
        iconColor: "text-orange-500",
        hoverClass: "hover:border-orange-400 hover:bg-orange-50",
    },
    {
        type: "sakit",
        title: "Sakit",
        subtitle: "Laporkan perizinan sakit dan bukti surat dokter",
        icon: "info/sakit",
        iconBg: "bg-red-100",
        iconColor: "text-red-500",
        hoverClass: "hover:border-red-400 hover:bg-red-50",
    },
];
</script>

<template>
    <div class="space-y-6">
        <div class="text-center">
            <h2 class="font-bold text-2xl text-black">Opsi Kehadiran</h2>
            <p class="text-sm text-gray-500 mt-2">
                Pilih opsi kehadiran Anda untuk hari ini.
            </p>
        </div>
        <div class="space-y-4">
            <button
                v-for="opt in options"
                :key="opt.type"
                type="button"
                @click="emit('select', opt.type)"
                class="w-full flex items-center gap-4 p-5 rounded-2xl border border-gray-100 transition-all text-left group"
                :class="opt.hoverClass"
            >
                <div
                    class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0"
                    :class="opt.iconBg"
                >
                    <Icon :name="opt.icon" class="h-7 w-7" :class="opt.iconColor" />
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-gray-900 text-lg">{{ opt.title }}</h3>
                    <p class="text-xs text-gray-400">{{ opt.subtitle }}</p>
                </div>
                <Icon name="info/chevron-right" class="h-2 w-2" />
            </button>
        </div>
        <button
            type="button"
            @click="emit('close')"
            class="w-full py-3.5 rounded-2xl border border-gray-100 font-bold text-gray-400 hover:bg-gray-50 transition text-base mt-2"
        >
            Batal
        </button>
    </div>
</template>
