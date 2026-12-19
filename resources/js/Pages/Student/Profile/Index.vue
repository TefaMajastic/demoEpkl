<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { computed } from "vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    siswa: { type: Object, default: () => ({}) },
    foto_profil: { type: String, default: null },
    bidang_usaha: { type: String, default: "" },
    mentor: { type: Object, default: () => ({}) },
    flash_success: { type: String, default: null },
});

const namaDepan = computed(() => {
    const nama = (props.siswa.nama_lengkap || "").trim();
    return nama.split(/\s+/)[0] || "-";
});

const namaBelakang = computed(() => {
    const parts = (props.siswa.nama_lengkap || "").trim().split(/\s+/);
    return parts.length > 1 ? parts.slice(1).join(" ") : "-";
});

const tanggalLahir = computed(() => {
    const tanggal = props.siswa.tanggal_lahir_siswa;
    if (!tanggal) return "-";

    return new Date(tanggal).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
});

const tempatTanggalLahir = computed(
    () => `${props.siswa.tempat_lahir_siswa || "-"}, ${tanggalLahir.value}`
);
</script>

<template>
    <Head title="Profil Siswa" />

    <div class="min-h-screen p-4 sm:p-8">
        <div
            v-if="flash_success"
            class="max-w-7xl mx-auto mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-semibold text-emerald-800 shadow-sm"
        >
            {{ flash_success }}
        </div>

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
                Profil Siswa
            </h1>
        </div>

        <div
            class="max-w-9xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-100 p-8 md:p-12 relative"
        >
            <div class="flex items-center gap-8 mb-8">
                <img
                    :src="foto_profil  || 'https://via.placeholder.com/150'"
                    alt="Profile"
                    class="w-28 h-28 rounded-full object-cover border-4 border-white shadow-sm"
                />
                <div>
                    <h2 class="text-3xl font-bold text-black tracking-tight">
                        {{ siswa.nama_lengkap || "Siswa" }}
                    </h2>
                    <p class="text-gray-400 font-medium text-lg">
                        {{ siswa.kelas_siswa || "-" }}
                    </p>
                </div>
            </div>

            <hr class="border-gray-100 mb-10" />

            <div class="relative">
                <div class="absolute right-0 top-0">
                    <Link
                        :href="route('profile.edit')"
                        class="flex items-center gap-2 border border-gray-300 px-6 py-2 rounded-full text-sm font-bold text-gray-700 hover:bg-gray-50 transition-all"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                            />
                        </svg>
                        Edit
                    </Link>
                </div>

                <div
                    class="grid grid-cols-1 md:grid-cols-[auto_auto] gap-y-10 gap-x-12 justify-start"
                >
                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Nama Depan</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ namaDepan }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Nama Belakang</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ namaBelakang }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">NIS</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ siswa.nis || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Jenis Kelamin</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ siswa.jenis_kelamin || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Tempat, Tanggal Lahir</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ tempatTanggalLahir }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Kelas</label>
                        <p class="text-black font-black text-xl tracking-tight uppercase">{{ siswa.kelas_siswa || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Agama</label>
                        <p class="text-black font-black text-xl tracking-tight uppercase">{{ siswa.agama_siswa || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Kompetensi Keahlian</label>
                        <p class="text-black font-black text-xl tracking-tight uppercase">{{ siswa.jurusan?.nama_jurusan || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">No. Handphone</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ siswa.nomor_telepon_siswa || "-" }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Alamat Tempat Tinggal</label>
                        <p class="text-black font-black text-xl tracking-tight">{{ siswa.alamat_siswa || "-" }}</p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Bidang Usaha</label>
                        <p class="text-black font-black text-xl tracking-tight uppercase text-[#039BE5]">
                            {{ bidang_usaha || "-" }}
                        </p>
                    </div>

                    <div>
                        <label class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider">Pembimbing Perusahaan</label>
                        <p class="text-black font-black text-xl tracking-tight uppercase">
                            {{ mentor.nama || "Belum ditentukan" }}
                        </p>
                        <p v-if="mentor.jabatan" class="text-gray-400 text-sm font-medium">
                            {{ mentor.jabatan }}
                        </p>
                        <p v-if="mentor.nomor_telepon" class="text-gray-400 text-sm font-medium">
                            {{ mentor.nomor_telepon }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
