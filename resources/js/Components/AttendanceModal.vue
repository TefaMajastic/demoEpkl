<script setup>
import { computed, nextTick, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import AttendanceOptionStep from "@/Components/Attendance/AttendanceOptionStep.vue";
import { useAttendanceCapture } from "@/composables/useAttendanceCapture";

const props = defineProps({
    show: Boolean,
    mode: String, // 'checkin' | 'checkout'
    presensiToday: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["close", "success"]);

const currentStep = ref(0);
const attendanceType = ref("masuk");
const submitting = ref(false);
const serverError = ref("");

const {
    capturedPreviewUrl,
    capturedFile,
    currentTimeText,
    gpsLoading,
    gpsError,
    coords,
    videoRef,
    cameraError,
    maxRadiusMeters,
    distanceMeters,
    isOutOfRadius,
    updateDateTime,
    getLocation,
    startCamera,
    stopCamera,
    clearCapturedPhoto,
    takePhoto,
    retakePhoto,
} = useAttendanceCapture(
    () => props.presensiToday?.perusahaan || null,
    () => props.mode,
);

const canConfirm = computed(
    () =>
        Boolean(capturedFile.value) &&
        coords.value.latitude !== null &&
        coords.value.longitude !== null &&
        !isOutOfRadius.value &&
        !submitting.value,
);

const selectAttendance = (type) => {
    if (type === "masuk") {
        attendanceType.value = type;
        currentStep.value = 1;
        updateDateTime();
        getLocation();
        nextTick(startCamera);
    } else if (type === "izin") {
        emit("close");
        router.get(route("kehadiran.izin"));
    } else if (type === "sakit") {
        emit("close");
        router.get(route("kehadiran.sakit"));
    }
};

const handleConfirm = () => {
    if (!canConfirm.value) return;

    serverError.value = "";
    submitting.value = true;

    const targetUrl =
        props.mode === "checkout" ? route("kehadiran.check-out") : route("kehadiran.check-in");

    router.post(
        targetUrl,
        {
            latitude: coords.value.latitude,
            longitude: coords.value.longitude,
            foto: capturedFile.value,
        },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearCapturedPhoto();
                emit("success", { type: attendanceType.value });
                emit("close");
            },
            onError: (errors) => {
                serverError.value =
                    errors.gps ||
                    errors.absensi ||
                    errors.foto ||
                    errors.error ||
                    Object.values(errors)[0] ||
                    "Gagal mengirim presensi ke server.";
            },
            onFinish: () => {
                submitting.value = false;
            },
        },
    );
};

watch(
    () => props.show,
    (newVal) => {
        if (newVal) {
            serverError.value = "";
            gpsError.value = "";
            cameraError.value = "";
            coords.value = { latitude: null, longitude: null };
            clearCapturedPhoto();
            currentStep.value = props.mode === "checkin" ? 0 : 1;
            if (props.mode === "checkout") {
                updateDateTime();
                getLocation();
                nextTick(startCamera);
            }
        } else {
            stopCamera();
            clearCapturedPhoto();
        }
    },
);
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[99999] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="$emit('close')"></div>

        <div class="relative bg-white w-full max-w-md rounded-[28px] p-6 sm:p-8 shadow-2xl overflow-y-auto max-h-[92vh] transition-all duration-300">
            <AttendanceOptionStep
                v-if="currentStep === 0"
                @select="selectAttendance"
                @close="$emit('close')"
            />

            <div v-if="currentStep === 1" class="space-y-4 animate-fade-in">
                <div class="text-center">
                    <h2 class="font-bold text-2xl text-black">
                        {{ mode === "checkout" ? "Presensi Pulang" : "Presensi Masuk" }}
                    </h2>
                    <p class="text-sm text-gray-500 font-medium mt-1">
                        {{
                            mode === "checkout"
                                ? "Ambil foto bukti selesai kerja & cek GPS pulang"
                                : "Lakukan verifikasi wajah & cek lokasi kantor"
                        }}
                    </p>
                </div>

                <!-- Status GPS & Geofencing -->
                <div
                    class="rounded-xl border p-3 text-xs space-y-1.5"
                    :class="
                        gpsError || isOutOfRadius
                            ? 'border-red-200 bg-red-50 text-red-700'
                            : coords.latitude !== null
                              ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                              : 'border-sky-200 bg-sky-50 text-sky-800'
                    "
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold">
                            <template v-if="gpsLoading">Mendeteksi koordinat GPS perangkat...</template>
                            <template v-else-if="gpsError">GPS Belum Siap</template>
                            <template v-else-if="isOutOfRadius">
                                Anda berada di luar area kantor mitra ({{ distanceMeters }} m &gt; {{ maxRadiusMeters }} m)
                            </template>
                            <template v-else-if="distanceMeters !== null">
                                Dalam radius kantor ({{ distanceMeters }} m / maks {{ maxRadiusMeters }} m)
                            </template>
                            <template v-else-if="coords.latitude !== null">
                                GPS terdeteksi (koordinat perusahaan belum diatur admin)
                            </template>
                        </span>
                        <button type="button" @click="getLocation" class="underline font-semibold shrink-0">
                            Muat ulang GPS
                        </button>
                    </div>
                    <p v-if="gpsError">{{ gpsError }}</p>
                    <p v-else-if="coords.latitude !== null" class="font-mono text-[11px] opacity-80">
                        GPS: {{ coords.latitude }}, {{ coords.longitude }} • Waktu lokal {{ currentTimeText }} (dicatat via jam server)
                    </p>
                </div>

                <div
                    v-if="cameraError || serverError"
                    class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                >
                    {{ serverError || cameraError }}
                </div>

                <div class="relative w-full aspect-[4/3] bg-gray-50 rounded-2xl border border-gray-200 overflow-hidden group">
                    <video
                        v-if="!capturedPreviewUrl"
                        ref="videoRef"
                        autoplay
                        playsinline
                        muted
                        class="w-full h-full object-cover scale-x-[-1]"
                    ></video>
                    <img
                        v-else
                        :src="capturedPreviewUrl"
                        alt="Pratinjau foto presensi WebP"
                        class="w-full h-full object-cover scale-x-[-1]"
                    />

                    <div v-if="!capturedPreviewUrl" class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <div class="w-24 h-24 opacity-10">
                            <Icon name="info/kamera" class="w-full h-full text-black" />
                        </div>
                    </div>
                </div>

                <div class="text-center space-y-2">
                    <button
                        type="button"
                        @click="capturedPreviewUrl ? retakePhoto() : takePhoto()"
                        class="w-full bg-[#039BE5] hover:bg-[#0288d1] text-white py-3.5 rounded-2xl font-bold text-base transition-all shadow-md active:scale-95"
                    >
                        {{ capturedPreviewUrl ? "Ulangi Foto" : "Ambil Foto (WebP)" }}
                    </button>
                    <p class="text-[11px] text-gray-400">
                        Pastikan wajah / area kerja terlihat jelas di kamera web
                    </p>
                </div>

                <div class="flex gap-2.5 pt-1">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="w-1/3 py-3.5 rounded-2xl border border-gray-200 font-bold text-gray-500 hover:bg-gray-50 text-sm"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="handleConfirm"
                        :disabled="!canConfirm"
                        class="w-2/3 py-3.5 rounded-2xl font-bold text-white transition-all text-base"
                        :class="
                            canConfirm
                                ? 'bg-[#039BE5] hover:bg-[#0288d1] shadow-lg'
                                : 'bg-gray-300 cursor-not-allowed shadow-none'
                        "
                    >
                        {{ submitting ? "Mengirim..." : "Konfirmasi Absensi" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.3s ease-out;
}
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
