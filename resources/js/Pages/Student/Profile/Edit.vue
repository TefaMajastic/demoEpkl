<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed } from "vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    siswa: { type: Object, default: () => ({}) },
    foto_profil: { type: String, default: null },
    bidang_usaha: { type: String, default: "" },
});

const form = useForm({
    nomor_telepon_siswa: props.siswa?.nomor_telepon_siswa ?? "",
    alamat_siswa: props.siswa?.alamat_siswa ?? "",
});

const namaDepan = computed(() => {
    const nama = (props.siswa?.nama_lengkap || "").trim();
    return nama.split(/\s+/)[0] || "-";
});

const namaBelakang = computed(() => {
    const parts = (props.siswa?.nama_lengkap || "").trim().split(/\s+/);
    return parts.length > 1 ? parts.slice(1).join(" ") : "-";
});

const tanggalLahir = computed(() => {
    const tanggal = props.siswa?.tanggal_lahir_siswa;
    if (!tanggal) return "-";

    return new Date(tanggal).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
});

const tempatTanggalLahir = computed(
    () => `${props.siswa?.tempat_lahir_siswa || "-"}, ${tanggalLahir.value}`
);

const kelasJurusan = computed(() => {
    const parts = [props.siswa?.kelas_siswa, props.siswa?.jurusan?.nama_jurusan].filter(Boolean);
    return parts.length > 0 ? parts.join(" • ") : "-";
});

const readonlyFields = computed(() => [
    { label: "Nama Depan", value: namaDepan.value },
    { label: "Nama Belakang", value: namaBelakang.value },
    { label: "NIS", value: props.siswa?.nis || "-" },
    { label: "Jenis Kelamin", value: props.siswa?.jenis_kelamin || "-" },
    { label: "Tempat, Tanggal Lahir", value: tempatTanggalLahir.value },
    { label: "Kelas", value: props.siswa?.kelas_siswa || "-", uppercase: true },
    { label: "Agama", value: props.siswa?.agama_siswa || "-", uppercase: true },
    { label: "Kompetensi Keahlian", value: props.siswa?.jurusan?.nama_jurusan || "-", uppercase: true },
    { label: "Bidang Usaha", value: props.bidang_usaha || "-", uppercase: true },
]);

const submit = () => {
    form.patch(route("profile.update"), {
        preserveScroll: true,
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
                <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-6 md:gap-8 mb-8 text-center sm:text-left">
                    <img
                        v-if="foto_profil"
                        :src="foto_profil"
                        alt="Foto Profil"
                        class="w-24 h-24 md:w-28 md:h-28 rounded-full object-cover border-4 border-white shadow-sm flex-shrink-0"
                    />
                    <div
                        v-else
                        class="w-24 h-24 md:w-28 md:h-28 rounded-full bg-sky-100 text-[#039BE5] flex items-center justify-center border-4 border-white shadow-sm flex-shrink-0"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-12 w-12"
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
                    </div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold text-black tracking-tight">
                            {{ siswa?.nama_lengkap || "Siswa" }}
                        </h2>
                        <p class="text-gray-400 font-medium text-base md:text-lg mt-0.5">
                            {{ kelasJurusan }}
                        </p>
                    </div>
                </div>

                <hr class="border-gray-100 mb-8" />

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
