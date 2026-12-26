<script setup>
import { computed, reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { isWorkHoursOrderValid, parseLatLngPaste } from "@/Utils/inputSanitizers";

const props = defineProps({
    jadwalKerja: { type: Object, required: true },
    koordinatUsulan: { type: Object, required: true },
    namaPerusahaan: { type: String, default: "Perusahaan Mitra" },
});

const dayChoices = [
    { id: 1, short: "Sen", label: "Senin" },
    { id: 2, short: "Sel", label: "Selasa" },
    { id: 3, short: "Rab", label: "Rabu" },
    { id: 4, short: "Kam", label: "Kamis" },
    { id: 5, short: "Jum", label: "Jumat" },
    { id: 6, short: "Sab", label: "Sabtu" },
    { id: 7, short: "Min", label: "Minggu" },
];

const selectedDays = ref([...(props.jadwalKerja?.hari_kerja || [1, 2, 3, 4, 5])]);
const jamMasuk = ref(props.jadwalKerja?.jam_masuk || "08:00");
const jamPulang = ref(props.jadwalKerja?.jam_pulang || "17:00");
const savingSchedule = ref(false);
const scheduleError = ref("");
const confirmScheduleOpen = ref(false);

const dayNameSummary = computed(() =>
    selectedDays.value
        .map((id) => dayChoices.find((d) => d.id === id)?.label)
        .filter(Boolean)
        .join(", "),
);

const gpsForm = reactive({
    latitude: props.koordinatUsulan?.latitude ?? "",
    longitude: props.koordinatUsulan?.longitude ?? "",
});
const locatingGps = ref(false);
const savingGps = ref(false);
const gpsError = ref("");

const needsSchedule = computed(() => !props.jadwalKerja?.is_configured);
const needsGps = computed(() => !props.koordinatUsulan?.has_confirmed_coords);

const toggleDay = (id) => {
    if (selectedDays.value.includes(id)) {
        if (selectedDays.value.length <= 1) return;
        selectedDays.value = selectedDays.value.filter((d) => d !== id);
    } else {
        selectedDays.value = [...selectedDays.value, id].sort((a, b) => a - b);
    }
};

const applyPreset = (days) => {
    selectedDays.value = [...days];
};

const requestSubmitSchedule = () => {
    scheduleError.value = "";
    if (!isWorkHoursOrderValid(jamMasuk.value, jamPulang.value)) {
        scheduleError.value = "Jam pulang harus lebih akhir daripada jam masuk.";
        return;
    }
    confirmScheduleOpen.value = true;
};

const submitSchedule = () => {
    scheduleError.value = "";
    router.post(
        "/setup-pkl/jadwal-kerja",
        {
            hari_kerja: selectedDays.value,
            jam_masuk: jamMasuk.value || null,
            jam_pulang: jamPulang.value || null,
        },
        {
            preserveScroll: true,
            onStart: () => { savingSchedule.value = true; },
            onFinish: () => { savingSchedule.value = false; },
            onSuccess: () => { confirmScheduleOpen.value = false; },
            onError: (errors) => {
                confirmScheduleOpen.value = false;
                scheduleError.value = Object.values(errors)[0] || "Gagal menyimpan jadwal hari kerja.";
            },
        },
    );
};

const onLatPasteOrInput = (event) => {
    const raw = event.target.value;
    const parsed = parseLatLngPaste(raw);
    if (parsed) {
        gpsForm.latitude = parsed.lat;
        gpsForm.longitude = parsed.lng;
        gpsError.value = "";
        return;
    }
    gpsForm.latitude = raw;
};

const captureCurrentLocation = () => {
    gpsError.value = "";
    if (!navigator.geolocation) {
        gpsError.value = "Browser Anda tidak mendukung GPS otomatis. Silakan isi koordinat secara manual.";
        return;
    }
    locatingGps.value = true;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            gpsForm.latitude = Number(pos.coords.latitude.toFixed(6));
            gpsForm.longitude = Number(pos.coords.longitude.toFixed(6));
            locatingGps.value = false;
        },
        () => {
            locatingGps.value = false;
            gpsError.value = "Gagal membaca lokasi GPS. Izinkan akses lokasi di browser atau masukkan koordinat dari Google Maps.";
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
};

const submitGps = () => {
    gpsError.value = "";
    router.post(
        "/setup-pkl/koordinat",
        {
            latitude: gpsForm.latitude,
            longitude: gpsForm.longitude,
        },
        {
            preserveScroll: true,
            onStart: () => { savingGps.value = true; },
            onFinish: () => { savingGps.value = false; },
            onError: (errors) => {
                gpsError.value = Object.values(errors)[0] || "Gagal mengirim usulan koordinat.";
            },
        },
    );
};
</script>

<template>
    <div v-if="needsSchedule || needsGps" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Kartu 1: Pengaturan Jadwal Hari Kerja (1x di awal PKL) -->
        <section
            v-if="needsSchedule"
            class="bg-white rounded-[20px] shadow-sm border-2 border-[#039BE5]/30 p-5 sm:p-6 flex flex-col gap-4"
        >
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-sky-100 text-[#0277BD] text-[11px] font-bold mb-2">
                    Pengaturan Awal PKL (1× Isi)
                </span>
                <h3 class="text-lg font-bold text-gray-900">Atur Hari Kerja PKL Anda</h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                    Pilih hari masuk kerja sesuai jadwal di <strong>{{ namaPerusahaan }}</strong>. Setelah disimpan, pengaturan akan terkunci otomatis agar sinkron dengan presensi dan cetak logbook.
                </p>
            </div>

            <div v-if="scheduleError" class="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
                {{ scheduleError }}
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="applyPreset([1, 2, 3, 4, 5])"
                    class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition"
                    :class="selectedDays.join(',') === '1,2,3,4,5' ? 'bg-[#039BE5] text-white border-[#039BE5]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                >
                    Senin – Jumat
                </button>
                <button
                    type="button"
                    @click="applyPreset([1, 2, 3, 4, 5, 6])"
                    class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition"
                    :class="selectedDays.join(',') === '1,2,3,4,5,6' ? 'bg-[#039BE5] text-white border-[#039BE5]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                >
                    Senin – Sabtu
                </button>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
                <button
                    v-for="d in dayChoices"
                    :key="d.id"
                    type="button"
                    @click="toggleDay(d.id)"
                    class="py-2 rounded-lg text-xs font-bold border transition"
                    :class="
                        selectedDays.includes(d.id)
                            ? 'bg-sky-600 text-white border-sky-600'
                            : 'bg-white text-gray-500 border-gray-200 hover:bg-gray-50'
                    "
                    :title="d.label"
                >
                    {{ d.short }}
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jam Masuk (Opsional)</label>
                    <input v-model="jamMasuk" type="time" class="w-full h-9 px-3 rounded-lg border border-gray-300 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jam Pulang (Opsional)</label>
                    <input v-model="jamPulang" type="time" class="w-full h-9 px-3 rounded-lg border border-gray-300 text-xs" />
                </div>
            </div>

            <button
                type="button"
                :disabled="savingSchedule"
                @click="requestSubmitSchedule"
                class="w-full py-2.5 rounded-xl bg-[#039BE5] hover:bg-[#0288D1] text-white text-sm font-bold transition disabled:opacity-50"
            >
                {{ savingSchedule ? "Menyimpan..." : "Simpan & Kunci Jadwal Kerja" }}
            </button>

            <div
                v-if="confirmScheduleOpen"
                class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs text-sky-900 flex flex-col gap-2.5"
            >
                <p>
                    Pastikan jadwal sudah sesuai sebelum dikunci:
                    <strong>{{ dayNameSummary }}</strong>
                    <template v-if="jamMasuk && jamPulang"> ({{ jamMasuk }}–{{ jamPulang }})</template>.
                </p>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="confirmScheduleOpen = false" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white font-semibold text-gray-700">
                        Periksa Lagi
                    </button>
                    <button type="button" :disabled="savingSchedule" @click="submitSchedule" class="px-3.5 py-1.5 rounded-lg bg-[#039BE5] text-white font-bold">
                        Ya, Kunci Sekarang
                    </button>
                </div>
            </div>
        </section>

        <!-- Kartu 2: Pengajuan Titik GPS Awal Perusahaan -->
        <section
            v-if="needsGps"
            class="bg-white rounded-[20px] shadow-sm border-2 border-amber-300/70 p-5 sm:p-6 flex flex-col gap-4"
        >
            <div>
                <span
                    class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold mb-2"
                    :class="
                        koordinatUsulan.status === 'pending'
                            ? 'bg-amber-100 text-amber-800'
                            : koordinatUsulan.status === 'rejected'
                              ? 'bg-red-100 text-red-700'
                              : 'bg-emerald-100 text-emerald-800'
                    "
                >
                    {{
                        koordinatUsulan.status === "pending"
                            ? "Menunggu Konfirmasi Pembimbing"
                            : koordinatUsulan.status === "rejected"
                              ? "Usulan Lokasi Ditolak — Ajukan Ulang"
                              : "Titik GPS Perusahaan Belum Diatur"
                    }}
                </span>
                <h3 class="text-lg font-bold text-gray-900">Ajukan Lokasi GPS {{ namaPerusahaan }}</h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                    Saat berada di kantor PKL, tekan tombol di bawah untuk mengambil koordinat lokasi lalu kirim ke Guru Pembimbing untuk dikonfirmasi.
                </p>
                <p
                    v-if="koordinatUsulan.status === 'rejected' && koordinatUsulan.catatan"
                    class="mt-2 rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700"
                >
                    Catatan Pembimbing: {{ koordinatUsulan.catatan }}
                </p>
            </div>

            <div v-if="gpsError" class="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
                {{ gpsError }}
            </div>

            <button
                type="button"
                :disabled="locatingGps"
                @click="captureCurrentLocation"
                class="w-full py-2.5 rounded-xl border border-[#039BE5] bg-sky-50 hover:bg-sky-100 text-[#0277BD] text-xs font-bold transition disabled:opacity-50"
            >
                {{ locatingGps ? "Mendeteksi GPS..." : "Ambil Lokasi Saya Sekarang (GPS)" }}
            </button>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Latitude</label>
                    <input :value="gpsForm.latitude" @input="onLatPasteOrInput" type="text" placeholder="-6.836400 atau lat, lng" class="w-full h-9 px-3 rounded-lg border border-gray-300 text-xs font-mono" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Longitude</label>
                    <input v-model="gpsForm.longitude" type="text" placeholder="108.227800" class="w-full h-9 px-3 rounded-lg border border-gray-300 text-xs font-mono" />
                </div>
            </div>

            <button
                type="button"
                :disabled="savingGps || !gpsForm.latitude || !gpsForm.longitude"
                @click="submitGps"
                class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition disabled:opacity-50"
            >
                {{ savingGps ? "Mengirim..." : "Kirim Titik Lokasi ke Pembimbing" }}
            </button>
        </section>
    </div>
</template>
