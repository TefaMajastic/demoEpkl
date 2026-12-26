import { computed, nextTick, onUnmounted, ref } from "vue";

/**
 * Composable kamera WebP, kompresi kanvas (maks 800px), serta perhitungan jarak GPS geofencing.
 */
export function useAttendanceCapture(getPerusahaanInfo, getMode) {
    const capturedPreviewUrl = ref(null);
    const capturedFile = ref(null);
    const currentTimeText = ref("");

    const gpsLoading = ref(false);
    const gpsError = ref("");
    const coords = ref({ latitude: null, longitude: null });

    const videoRef = ref(null);
    const stream = ref(null);
    const cameraError = ref("");

    const maxRadiusMeters = computed(() => Number(getPerusahaanInfo()?.radius_absensi) || 100);
    const hasCompanyCoords = computed(() => {
        const info = getPerusahaanInfo();
        return (
            info?.latitude !== null &&
            info?.latitude !== undefined &&
            info?.longitude !== null &&
            info?.longitude !== undefined
        );
    });

    const calculateHaversineMeters = (lat1, lon1, lat2, lon2) => {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371000;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * (2 * Math.asin(Math.min(1, Math.sqrt(a))));
    };

    const distanceMeters = computed(() => {
        const info = getPerusahaanInfo();
        if (!hasCompanyCoords.value || coords.value.latitude === null || coords.value.longitude === null) {
            return null;
        }
        return Math.round(
            calculateHaversineMeters(
                coords.value.latitude,
                coords.value.longitude,
                Number(info.latitude),
                Number(info.longitude),
            ),
        );
    });

    const isOutOfRadius = computed(() => {
        if (!hasCompanyCoords.value || distanceMeters.value === null) return false;
        return distanceMeters.value > maxRadiusMeters.value;
    });

    const updateDateTime = () => {
        currentTimeText.value = new Date().toLocaleTimeString("id-ID", {
            hour: "2-digit",
            minute: "2-digit",
        });
    };

    const getLocation = () => {
        gpsError.value = "";
        if (typeof navigator === "undefined" || !navigator.geolocation) {
            gpsError.value = "Browser tidak mendukung layanan GPS. Gunakan browser modern.";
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
                gpsError.value =
                    err.code === 1
                        ? "Izin lokasi (GPS) ditolak. Aktifkan izin lokasi di browser lalu tekan Muat Ulang GPS."
                        : "Gagal mendeteksi koordinat GPS saat ini. Pastikan GPS aktif dan coba lagi.";
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 },
        );
    };

    const startCamera = async () => {
        cameraError.value = "";
        if (typeof navigator === "undefined" || !navigator.mediaDevices?.getUserMedia) {
            cameraError.value = "Kamera web tidak tersedia pada browser ini. Pastikan akses melalui localhost atau HTTPS.";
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
        } catch {
            cameraError.value = "Gagal mengakses kamera. Pastikan izin kamera diberikan pada browser.";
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
                const fileName = `presensi_${getMode() || "masuk"}_${Date.now()}.${ext}`;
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

    onUnmounted(() => {
        stopCamera();
        clearCapturedPhoto();
    });

    return {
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
    };
}
