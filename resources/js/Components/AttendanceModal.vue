<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from "vue";
import Icon from "@/Components/Icon.vue";
import { router } from "@inertiajs/vue3";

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
const capturedPreviewUrl = ref(null);
const capturedFile = ref(null);
const currentTimeText = ref("");

// GPS & Geofencing state
const gpsLoading = ref(false);
const gpsError = ref("");
const coords = ref({ latitude: null, longitude: null });

// Camera state
const videoRef = ref(null);
const stream = ref(null);
const cameraError = ref("");

// Submit state
const submitting = ref(false);
const serverError = ref("");

const perusahaanInfo = computed(() => props.presensiToday?.perusahaan || null);
const maxRadiusMeters = computed(
    () => Number(perusahaanInfo.value?.radius_absensi) || 100,
);
const hasCompanyCoords = computed(
    () =>
        perusahaanInfo.value?.latitude !== null &&
        perusahaanInfo.value?.latitude !== undefined &&
        perusahaanInfo.value?.longitude !== null &&
        perusahaanInfo.value?.longitude !== undefined,
);

const calculateHaversineMeters = (lat1, lon1, lat2, lon2) => {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) *
            Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) ** 2;
    const c = 2 * Math.asin(Math.min(1, Math.sqrt(a)));
    return R * c;
};

const distanceMeters = computed(() => {
    if (
        !hasCompanyCoords.value ||
        coords.value.latitude === null ||
        coords.value.longitude === null
    ) {
        return null;
    }
    return Math.round(
        calculateHaversineMeters(
            coords.value.latitude,
            coords.value.longitude,
            Number(perusahaanInfo.value.latitude),
            Number(perusahaanInfo.value.longitude),
        ),
    );
});

const isOutOfRadius = computed(() => {
    if (!hasCompanyCoords.value || distanceMeters.value === null) return false;
    return distanceMeters.value > maxRadiusMeters.value;
});

const canConfirm = computed(
    () =>
        Boolean(capturedFile.value) &&
        coords.value.latitude !== null &&
        coords.value.longitude !== null &&
        !isOutOfRadius.value &&
        !submitting.value,
);

const updateDateTime = () => {
    currentTimeText.value = new Date().toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
    });
};

const getLocation = () => {
    gpsError.value = "";
    if (typeof navigator === "undefined" || !navigator.geolocation) {
        gpsError.value =
            "Browser tidak mendukung layanan GPS. Gunakan browser modern.";
        return;
    }

    gpsLoading.value = true;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            coords.value = {
                latitude: Number(pos.coords.latitude.toFixed(7)),
                longitude: Number(pos.coords.longitude.toFixed(7)),
            };
            gpsLoading.value = false;
        },
        (err) => {
            gpsLoading.value = false;
            if (err.code === 1) {
                gpsError.value =
                    "Izin lokasi (GPS) ditolak. Aktifkan izin lokasi di browser lalu tekan Muat Ulang GPS.";
            } else {
                gpsError.value =
                    "Gagal mendeteksi koordinat GPS saat ini. Pastikan GPS aktif dan coba lagi.";
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 12000,
            maximumAge: 0,
        },
    );
};

const startCamera = async () => {
    cameraError.value = "";
    if (
        typeof navigator === "undefined" ||
        !navigator.mediaDevices?.getUserMedia
    ) {
        cameraError.value =
            "Kamera web tidak tersedia pada browser ini. Pastikan akses melalui localhost atau HTTPS.";
        return;
    }

    try {
        stream.value = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: "user" },
            audio: false,
        });
        if (videoRef.value) {
            videoRef.value.srcObject = stream.value;
        }
    } catch (err) {
        cameraError.value =
            "Gagal mengakses kamera. Pastikan izin kamera diberikan pada browser.";
    }
};

const stopCamera = () => {
    if (stream.value) {
        stream.value.getTracks().forEach((track) => track.stop());
        stream.value = null;
    }
};

const clearCapturedPhoto = () => {
    if (capturedPreviewUrl.value && capturedPreviewUrl.value.startsWith("blob:")) {
        URL.revokeObjectURL(capturedPreviewUrl.value);
    }
    capturedPreviewUrl.value = null;
    capturedFile.value = null;
};

const takePhoto = () => {
    if (!videoRef.value || !videoRef.value.videoWidth) return;

    const maxW = 800;
    const rawW = videoRef.value.videoWidth;
    const rawH = videoRef.value.videoHeight;
    const scale = rawW > maxW ? maxW / rawW : 1;

    const canvas = document.createElement("canvas");
    canvas.width = Math.round(rawW * scale);
    canvas.height = Math.round(rawH * scale);
    canvas.getContext("2d").drawImage(videoRef.value, 0, 0, canvas.width, canvas.height);

    canvas.toBlob(
        (blob) => {
            if (!blob) return;
            clearCapturedPhoto();
            const ext = blob.type === "image/webp" ? "webp" : "png";
            const fileName = `presensi_${props.mode || "masuk"}_${Date.now()}.${ext}`;
            capturedFile.value = new File([blob], fileName, {
                type: blob.type || "image/webp",
            });
            capturedPreviewUrl.value = URL.createObjectURL(blob);
            stopCamera();
        },
        "image/webp",
        0.82,
    );
};

const retakePhoto = () => {
    clearCapturedPhoto();
    nextTick(startCamera);
};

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
        props.mode === "checkout"
            ? route("kehadiran.check-out")
            : route("kehadiran.check-in");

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

onUnmounted(() => {
    stopCamera();
    clearCapturedPhoto();
});
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
    >
        <div
            class="absolute inset-0 bg-black/50 backdrop-blur-sm"
            @click="$emit('close')"
        ></div>

        <div
            class="relative bg-white w-full max-w-md rounded-[28px] p-6 sm:p-8 shadow-2xl overflow-y-auto max-h-[92vh] transition-all duration-300"
        >
            <div v-if="currentStep === 0" class="space-y-6">
                <div class="text-center">
                    <h2 class="font-bold text-2xl text-black">
                        Opsi Kehadiran
                    </h2>
                    <p class="text-sm text-gray-500 mt-2">
                        Pilih opsi kehadiran Anda untuk hari ini.
                    </p>
                </div>
                <div class="space-y-4">
                    <button
                        type="button"
                        @click="selectAttendance('masuk')"
                        class="w-full flex items-center gap-4 p-5 rounded-2xl border border-gray-100 hover:border-[#039BE5] hover:bg-sky-50 transition-all text-left group"
                    >
                        <div
                            class="w-14 h-14 bg-sky-100 rounded-xl flex items-center justify-center flex-shrink-0"
                        >
                            <Icon
                                name="info/kamera"
                                class="h-7 w-7 text-[#039BE5]"
                            />
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900 text-lg">
                                Masuk
                            </h3>
                            <p class="text-xs text-gray-400">
                                Ambil foto wajah (WebP) dan verifikasi lokasi GPS
                            </p>
                        </div>
                        <Icon name="info/chevron-right" class="h-2 w-2" />
                    </button>

                    <button
                        type="button"
                        @click="selectAttendance('izin')"
                        class="w-full flex items-center gap-4 p-5 rounded-2xl border border-gray-100 hover:border-orange-400 hover:bg-orange-50 transition-all text-left group"
                    >
                        <div
                            class="w-14 h-14 bg-orange-100 rounded-xl flex items-center justify-center flex-shrink-0"
                        >
                            <Icon
                                name="info/izin"
                                class="h-7 w-7 text-orange-500"
                            />
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900 text-lg">
                                Izin
                            </h3>
                            <p class="text-xs text-gray-400">
                                Masukkan dokumen untuk keperluan izin
                            </p>
                        </div>
                        <Icon name="info/chevron-right" class="h-2 w-2" />
                    </button>

                    <button
                        type="button"
                        @click="selectAttendance('sakit')"
                        class="w-full flex items-center gap-4 p-5 rounded-2xl border border-gray-100 hover:border-red-400 hover:bg-red-50 transition-all text-left group"
                    >
                        <div
                            class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center flex-shrink-0"
                        >
                            <Icon
                                name="info/sakit"
                                class="h-7 w-7 text-red-500"
                            />
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900 text-lg">
                                Sakit
                            </h3>
                            <p class="text-xs text-gray-400">
                                Laporkan perizinan sakit dan bukti surat dokter
                            </p>
                        </div>
                        <Icon name="info/chevron-right" class="h-2 w-2" />
                    </button>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="w-full py-3.5 rounded-2xl border border-gray-100 font-bold text-gray-400 hover:bg-gray-50 transition text-base mt-2"
                >
                    Batal
                </button>
            </div>

            <div v-if="currentStep === 1" class="space-y-4 animate-fade-in">
                <div class="text-center">
                    <h2 class="font-bold text-2xl text-black">
                        {{
                            mode === "checkout"
                                ? "Presensi Pulang"
                                : "Presensi Masuk"
                        }}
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
                            <template v-if="gpsLoading">
                                Mendeteksi koordinat GPS perangkat...
                            </template>
                            <template v-else-if="gpsError">
                                GPS Belum Siap
                            </template>
                            <template v-else-if="isOutOfRadius">
                                Anda berada di luar area kantor mitra ({{
                                    distanceMeters
                                }} m &gt; {{ maxRadiusMeters }} m)
                            </template>
                            <template v-else-if="distanceMeters !== null">
                                Dalam radius kantor ({{ distanceMeters }} m /
                                maks {{ maxRadiusMeters }} m)
                            </template>
                            <template v-else-if="coords.latitude !== null">
                                GPS terdeteksi (koordinat perusahaan belum
                                diatur admin)
                            </template>
                        </span>
                        <button
                            type="button"
                            @click="getLocation"
                            class="underline font-semibold shrink-0"
                        >
                            Muat ulang GPS
                        </button>
                    </div>
                    <p v-if="gpsError">{{ gpsError }}</p>
                    <p v-else-if="coords.latitude !== null" class="font-mono text-[11px] opacity-80">
                        GPS: {{ coords.latitude }}, {{ coords.longitude }} • Waktu lokal {{ currentTimeText }} (dicatat via jam server)
                    </p>
                </div>

                <!-- Error Kamera / Server -->
                <div
                    v-if="cameraError || serverError"
                    class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                >
                    {{ serverError || cameraError }}
                </div>

                <div
                    class="relative w-full aspect-[4/3] bg-gray-50 rounded-2xl border border-gray-200 overflow-hidden group"
                >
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

                    <div
                        v-if="!capturedPreviewUrl"
                        class="absolute inset-0 flex items-center justify-center pointer-events-none"
                    >
                        <div class="w-24 h-24 opacity-10">
                            <Icon
                                name="info/kamera"
                                class="w-full h-full text-black"
                            />
                        </div>
                    </div>
                </div>

                <div class="text-center space-y-2">
                    <button
                        type="button"
                        @click="
                            capturedPreviewUrl ? retakePhoto() : takePhoto()
                        "
                        class="w-full bg-[#039BE5] hover:bg-[#0288d1] text-white py-3.5 rounded-2xl font-bold text-base transition-all shadow-md active:scale-95"
                    >
                        {{
                            capturedPreviewUrl
                                ? "Ulangi Foto"
                                : "Ambil Foto (WebP)"
                        }}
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
                        {{
                            submitting
                                ? "Mengirim..."
                                : "Konfirmasi Absensi"
                        }}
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
