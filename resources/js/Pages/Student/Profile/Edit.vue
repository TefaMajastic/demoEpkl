<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref } from "vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    siswa: { type: Object, default: () => ({}) },
    foto_profil: { type: String, default: null },
    bidang_usaha: { type: String, default: "" },
    locked_biodata: {
        type: Object,
        default: () => ({
            tempat_lahir_siswa: false,
            tanggal_lahir_siswa: false,
            jenis_kelamin: false,
            agama_siswa: false,
        }),
    },
});

const rawBirthDate = computed(() => {
    const tgl = props.siswa?.tanggal_lahir_siswa;
    if (!tgl) return "";
    return String(tgl).slice(0, 10);
});

const form = useForm({
    _method: "patch",
    nomor_telepon_siswa: props.siswa?.nomor_telepon_siswa ?? "",
    alamat_siswa: props.siswa?.alamat_siswa ?? "",
    tempat_lahir_siswa: props.siswa?.tempat_lahir_siswa ?? "",
    tanggal_lahir_siswa: rawBirthDate.value,
    jenis_kelamin: props.siswa?.jenis_kelamin ?? "",
    agama_siswa: props.siswa?.agama_siswa ?? "",
    foto_profil: null,
    hapus_foto: false,
});

const fileInputRef = ref(null);
const previewUrl = ref(null);
const clientPhotoError = ref("");

const activePhotoUrl = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    if (form.hapus_foto) return null;
    return props.foto_profil || null;
});

const revokePreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};

onBeforeUnmount(revokePreview);

const triggerPhotoPicker = () => {
    fileInputRef.value?.click();
};

const onPhotoSelected = (event) => {
    clientPhotoError.value = "";
    const file = event.target.files?.[0];
    if (!file) return;

    const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
    if (!allowedTypes.includes(file.type)) {
        clientPhotoError.value = "Format foto profil harus JPG, JPEG, PNG, atau WebP.";
        if (fileInputRef.value) fileInputRef.value.value = "";
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        clientPhotoError.value = "Ukuran foto profil maksimal 2 MB.";
        if (fileInputRef.value) fileInputRef.value.value = "";
        return;
    }

    revokePreview();
    form.foto_profil = file;
    form.hapus_foto = false;
    previewUrl.value = URL.createObjectURL(file);
};

const markRemovePhoto = () => {
    clientPhotoError.value = "";
    revokePreview();
    form.foto_profil = null;
    form.hapus_foto = true;
    if (fileInputRef.value) fileInputRef.value.value = "";
};

const cancelNewPhoto = () => {
    clientPhotoError.value = "";
    revokePreview();
    form.foto_profil = null;
    form.hapus_foto = false;
    if (fileInputRef.value) fileInputRef.value.value = "";
};

const namaDepan = computed(() => {
    const nama = (props.siswa?.nama_lengkap || "").trim();
    return nama.split(/\s+/)[0] || "-";
});

const namaBelakang = computed(() => {
    const parts = (props.siswa?.nama_lengkap || "").trim().split(/\s+/);
    return parts.length > 1 ? parts.slice(1).join(" ") : "-";
});

const tanggalLahirFormatted = computed(() => {
    const tanggal = props.siswa?.tanggal_lahir_siswa;
    if (!tanggal) return "-";

    return new Date(tanggal).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
});

const kelasJurusan = computed(() => {
    const parts = [props.siswa?.kelas_siswa, props.siswa?.jurusan?.nama_jurusan].filter(Boolean);
    return parts.length > 0 ? parts.join(" • ") : "-";
});

const agamaOptions = [
    "Islam",
    "Kristen",
    "Katolik",
    "Hindu",
    "Buddha",
    "Konghucu",
    "Kepercayaan",
];

const hasUnlockedBiodata = computed(() =>
    !props.locked_biodata.tempat_lahir_siswa
    || !props.locked_biodata.tanggal_lahir_siswa
    || !props.locked_biodata.jenis_kelamin
    || !props.locked_biodata.agama_siswa
);

const readonlyFields = computed(() => [
    { label: "Nama Depan", value: namaDepan.value },
    { label: "Nama Belakang", value: namaBelakang.value },
    { label: "NIS", value: props.siswa?.nis || "-" },
    { label: "Kelas", value: props.siswa?.kelas_siswa || "-", uppercase: true },
    { label: "Kompetensi Keahlian", value: props.siswa?.jurusan?.nama_jurusan || "-", uppercase: true },
    { label: "Bidang Usaha", value: props.bidang_usaha || "-", uppercase: true },
]);

const confirmLockModal = ref(false);

const submit = () => {
    clientPhotoError.value = "";
    const fillingLockableBiodata =
        (!props.locked_biodata.tempat_lahir_siswa && String(form.tempat_lahir_siswa || "").trim() !== "")
        || (!props.locked_biodata.tanggal_lahir_siswa && String(form.tanggal_lahir_siswa || "").trim() !== "")
        || (!props.locked_biodata.jenis_kelamin && String(form.jenis_kelamin || "").trim() !== "")
        || (!props.locked_biodata.agama_siswa && String(form.agama_siswa || "").trim() !== "");

    if (fillingLockableBiodata && !confirmLockModal.value) {
        confirmLockModal.value = true;
        return;
    }

    confirmLockModal.value = false;
    form.post(route("profile.update"), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokePreview();
            form.foto_profil = null;
            form.hapus_foto = false;
            if (fileInputRef.value) fileInputRef.value.value = "";
        },
    });
};
</script>

<template>
    <Head title="Edit Profil" />

    <div class="min-h-screen sm:p-2 md:p-4">
        <div class="max-w-7xl mx-auto flex items-center gap-4 mb-6">
            <div class="bg-black p-2 rounded-full">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-white"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                    />
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-black tracking-tight">
                Edit Profil
            </h1>
        </div>

        <form @submit.prevent="submit" class="max-w-7xl mx-auto">
            <div
                class="bg-white rounded-[25px] shadow-sm border border-gray-100 p-5 sm:p-8 md:p-12"
            >
                <div class="flex flex-col sm:flex-row items-center gap-5 sm:gap-7 md:gap-8 mb-8 text-center sm:text-left">
                    <div class="flex flex-col items-center gap-2 shrink-0">
                        <img
                            v-if="activePhotoUrl"
                            :src="activePhotoUrl"
                            alt="Foto Profil"
                            class="w-24 aspect-[3/4] sm:w-28 rounded-2xl object-cover border-4 border-white shadow-sm bg-gray-50"
                        />
                        <div
                            v-else
                            class="w-24 aspect-[3/4] sm:w-28 rounded-2xl bg-sky-100 text-[#039BE5] flex flex-col items-center justify-center border-4 border-white shadow-sm"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-10 w-10"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                            <span class="text-[10px] font-semibold mt-1 opacity-75">3 × 4</span>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="text-2xl md:text-3xl font-bold text-black tracking-tight break-words">
                            {{ siswa?.nama_lengkap || "Siswa" }}
                        </h2>
                        <p class="text-gray-400 font-medium text-base md:text-lg mt-0.5">
                            {{ kelasJurusan }}
                        </p>

                        <input
                            ref="fileInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="onPhotoSelected"
                        />

                        <div class="mt-4 flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
                            <button
                                type="button"
                                @click="triggerPhotoPicker"
                                class="inline-flex items-center px-4 py-2 rounded-xl bg-[#039BE5] hover:bg-[#0288d1] text-white text-xs font-bold transition shadow-sm"
                            >
                                {{ activePhotoUrl ? "Ganti Foto" : "Upload Foto" }}
                            </button>

                            <button
                                v-if="previewUrl || form.hapus_foto"
                                type="button"
                                @click="cancelNewPhoto"
                                class="inline-flex items-center px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold transition"
                            >
                                Batalkan
                            </button>

                            <button
                                v-else-if="props.foto_profil"
                                type="button"
                                @click="markRemovePhoto"
                                class="inline-flex items-center px-4 py-2 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition"
                            >
                                Hapus Foto
                            </button>
                        </div>

                        <p class="text-[11px] text-gray-500 mt-2">
                            Format JPG, PNG, atau WebP (maks. 2 MB). Disarankan pas foto formal rasio <strong>3×4</strong> untuk kebutuhan Sertifikat PKL.
                        </p>
                        <p v-if="form.hapus_foto" class="text-[11px] text-amber-600 font-semibold mt-1">
                            Foto akan dihapus saat Anda menekan "Konfirmasi Perubahan".
                        </p>
                        <InputError
                            class="mt-1.5"
                            :message="clientPhotoError || form.errors.foto_profil"
                        />
                    </div>
                </div>

                <hr class="border-gray-100 mb-8" />

                <div
                    v-if="hasUnlockedBiodata"
                    class="mb-6 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-900"
                >
                    Lengkapi biodata identitas yang masih kosong (untuk kebutuhan profil &amp; Sertifikat PKL). Data yang sudah tersimpan akan dikunci otomatis dan hanya dapat dikoreksi oleh Admin.
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                    <div v-for="field in readonlyFields" :key="field.label">
                        <label
                            class="text-gray-500 font-semibold text-xs mb-2 block uppercase tracking-wider"
                        >
                            {{ field.label }}
                        </label>
                        <input
                            type="text"
                            :value="field.value"
                            readonly
                            disabled
                            :class="[
                                'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed focus:outline-none',
                                field.uppercase && 'uppercase',
                            ]"
                        />
                    </div>

                    <!-- Tempat Lahir -->
                    <div>
                        <label
                            for="tempat_lahir_siswa"
                            class="text-xs mb-2 flex items-center justify-between uppercase tracking-wider"
                            :class="locked_biodata.tempat_lahir_siswa ? 'text-gray-500 font-semibold' : 'text-gray-700 font-bold'"
                        >
                            <span>Tempat Lahir</span>
                            <span v-if="!locked_biodata.tempat_lahir_siswa" class="text-[10px] font-semibold normal-case text-sky-600">
                                Isi sekali • dikunci setelah disimpan
                            </span>
                        </label>
                        <input
                            v-if="!locked_biodata.tempat_lahir_siswa"
                            id="tempat_lahir_siswa"
                            v-model="form.tempat_lahir_siswa"
                            type="text"
                            maxlength="100"
                            placeholder="Contoh: Majalengka"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition"
                        />
                        <input
                            v-else
                            type="text"
                            :value="siswa?.tempat_lahir_siswa || '-'"
                            readonly
                            disabled
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed focus:outline-none"
                        />
                        <InputError class="mt-1.5" :message="form.errors.tempat_lahir_siswa" />
                    </div>

                    <!-- Tanggal Lahir -->
                    <div>
                        <label
                            for="tanggal_lahir_siswa"
                            class="text-xs mb-2 flex items-center justify-between uppercase tracking-wider"
                            :class="locked_biodata.tanggal_lahir_siswa ? 'text-gray-500 font-semibold' : 'text-gray-700 font-bold'"
                        >
                            <span>Tanggal Lahir</span>
                            <span v-if="!locked_biodata.tanggal_lahir_siswa" class="text-[10px] font-semibold normal-case text-sky-600">
                                Isi sekali • dikunci setelah disimpan
                            </span>
                        </label>
                        <input
                            v-if="!locked_biodata.tanggal_lahir_siswa"
                            id="tanggal_lahir_siswa"
                            v-model="form.tanggal_lahir_siswa"
                            type="date"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition"
                        />
                        <input
                            v-else
                            type="text"
                            :value="tanggalLahirFormatted"
                            readonly
                            disabled
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed focus:outline-none"
                        />
                        <InputError class="mt-1.5" :message="form.errors.tanggal_lahir_siswa" />
                    </div>

                    <!-- Jenis Kelamin -->
                    <div>
                        <label
                            for="jenis_kelamin"
                            class="text-xs mb-2 flex items-center justify-between uppercase tracking-wider"
                            :class="locked_biodata.jenis_kelamin ? 'text-gray-500 font-semibold' : 'text-gray-700 font-bold'"
                        >
                            <span>Jenis Kelamin</span>
                            <span v-if="!locked_biodata.jenis_kelamin" class="text-[10px] font-semibold normal-case text-sky-600">
                                Isi sekali • dikunci setelah disimpan
                            </span>
                        </label>
                        <select
                            v-if="!locked_biodata.jenis_kelamin"
                            id="jenis_kelamin"
                            v-model="form.jenis_kelamin"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition"
                        >
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                        <input
                            v-else
                            type="text"
                            :value="siswa?.jenis_kelamin || '-'"
                            readonly
                            disabled
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed focus:outline-none"
                        />
                        <InputError class="mt-1.5" :message="form.errors.jenis_kelamin" />
                    </div>

                    <!-- Agama -->
                    <div>
                        <label
                            for="agama_siswa"
                            class="text-xs mb-2 flex items-center justify-between uppercase tracking-wider"
                            :class="locked_biodata.agama_siswa ? 'text-gray-500 font-semibold' : 'text-gray-700 font-bold'"
                        >
                            <span>Agama</span>
                            <span v-if="!locked_biodata.agama_siswa" class="text-[10px] font-semibold normal-case text-sky-600">
                                Isi sekali • dikunci setelah disimpan
                            </span>
                        </label>
                        <select
                            v-if="!locked_biodata.agama_siswa"
                            id="agama_siswa"
                            v-model="form.agama_siswa"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition"
                        >
                            <option value="">-- Pilih Agama --</option>
                            <option v-for="ag in agamaOptions" :key="ag" :value="ag">{{ ag }}</option>
                        </select>
                        <input
                            v-else
                            type="text"
                            :value="siswa?.agama_siswa || '-'"
                            readonly
                            disabled
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed focus:outline-none uppercase"
                        />
                        <InputError class="mt-1.5" :message="form.errors.agama_siswa" />
                    </div>

                    <div>
                        <label
                            for="nomor_telepon_siswa"
                            class="text-gray-700 font-bold text-xs mb-2 block uppercase tracking-wider"
                        >
                            No. Handphone <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="nomor_telepon_siswa"
                            v-model="form.nomor_telepon_siswa"
                            type="text"
                            required
                            maxlength="30"
                            placeholder="Contoh: 081234567890"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.nomor_telepon_siswa"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="alamat_siswa"
                            class="text-gray-700 font-bold text-xs mb-2 block uppercase tracking-wider"
                        >
                            Alamat Tempat Tinggal <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="alamat_siswa"
                            v-model="form.alamat_siswa"
                            rows="3"
                            required
                            maxlength="500"
                            placeholder="Masukkan alamat lengkap tempat tinggal"
                            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-black focus:border-[#039BE5] focus:ring-2 focus:ring-[#039BE5]/20 focus:outline-none transition resize-y"
                        ></textarea>
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.alamat_siswa"
                        />
                    </div>
                </div>
            </div>

            <div
                v-if="confirmLockModal"
                class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <p>
                    <strong>Konfirmasi Biodata 1× Isi:</strong> Isian Tempat/Tanggal Lahir, Jenis Kelamin, atau Agama yang baru Anda lengkapi akan <strong>dikunci otomatis</strong> setelah disimpan. Pastikan ejaan sudah benar.
                </p>
                <div class="flex gap-2 shrink-0">
                    <button type="button" @click="confirmLockModal = false" class="px-4 py-2 rounded-xl border border-amber-300 bg-white font-bold text-gray-700">
                        Periksa Lagi
                    </button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-[#039BE5] text-white font-bold">
                        Ya, Simpan Sekarang
                    </button>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row justify-end gap-3">
                <Link
                    :href="route('profile.index')"
                    class="inline-flex justify-center items-center px-10 py-3 bg-white border border-gray-300 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition shadow-sm"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex justify-center items-center px-8 py-3 bg-[#039BE5] hover:bg-[#0288d1] disabled:opacity-60 disabled:cursor-not-allowed rounded-xl text-sm font-bold text-white transition shadow-sm"
                >
                    {{ form.processing ? "Menyimpan..." : "Konfirmasi Perubahan" }}
                </button>
            </div>
        </form>
    </div>
</template>
