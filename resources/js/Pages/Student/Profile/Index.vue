<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, usePage, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";

defineOptions({ layout: AuthenticatedLayout });

const page = usePage();
const user = computed(() => page.props.auth.user || {});

const isEditing = ref(false);

const form = useForm({
    first_name: user.value.first_name || user.value.name?.split(" ")[0] || "",
    last_name:
        user.value.last_name ||
        user.value.name?.split(" ").slice(1).join(" ") ||
        "",
    nis: user.value.nis || "",
    gender: user.value.gender || "",
    pob: user.value.pob || "",
    dob: user.value.dob || "",
    class_section: user.value.class_section || "",
    religion: user.value.religion || "",
    major: user.value.major || "",
    phone: user.value.phone || "",
    role_display: user.value.role_display || "PESERTA PKL",
});

const toggleEdit = () => {
    isEditing.value = !isEditing.value;
};

const submit = () => {
    form.patch(route("profile.update"), {
        onSuccess: () => (isEditing.value = false),
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="isEditing ? 'Edit Profil' : 'Profil Siswa'" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8">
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
                {{ isEditing ? "Edit Profil" : "Profil Siswa" }}
            </h1>
        </div>

        <div
            class="max-w-7xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-100 p-8 md:p-12 relative"
        >
            <div class="flex items-center gap-8 mb-8">
                <img
                    :src="
                        user.profile_photo_url ||
                        'https://via.placeholder.com/150'
                    "
                    alt="Profile"
                    class="w-28 h-28 rounded-full object-cover border-4 border-white shadow-sm"
                />
                <div>
                    <h2 class="text-3xl font-bold text-black tracking-tight">
                        {{ user.name || "Siswa" }}
                    </h2>
                    <p class="text-gray-400 font-medium text-lg">
                        Kelas dan Jurusan
                    </p>
                </div>
            </div>

            <hr class="border-gray-100 mb-10" />

            <div class="relative">
                <div v-if="!isEditing" class="absolute right-0 top-0">
                    <button
                        @click="toggleEdit"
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
                    </button>
                </div>

                <form @submit.prevent="submit">
                    <div
                        class="grid grid-cols-1 md:grid-cols-2 gap-y-10 gap-x-20"
                    >
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Depan</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.first_name"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{
                                    user.first_name ||
                                    user.name?.split(" ")[0] ||
                                    "-"
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Belakang</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.last_name"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{
                                    user.last_name ||
                                    user.name?.split(" ").slice(1).join(" ") ||
                                    "-"
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >NIS</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.nis"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ user.nis || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Jenis Kelamin</label
                            >
                            <select
                                v-if="isEditing"
                                v-model="form.gender"
                                class="edit-input"
                            >
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ user.gender || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Tempat, Tanggal Lahir</label
                            >
                            <div
                                v-if="isEditing"
                                class="flex gap-2 max-w-[450px]"
                            >
                                <input
                                    v-model="form.pob"
                                    type="text"
                                    placeholder="Tempat"
                                    class="edit-input"
                                />
                                <input
                                    v-model="form.dob"
                                    type="date"
                                    class="edit-input"
                                />
                            </div>
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ user.pob || "-" }}, {{ user.dob || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Kelas</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.class_section"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight uppercase"
                            >
                                {{ user.class_section || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Agama</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.religion"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight uppercase"
                            >
                                {{ user.religion || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Kompetensi Keahlian</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.major"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight uppercase"
                            >
                                {{ user.major || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >No. Handphone</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.phone"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ user.phone || "-" }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Jabatan</label
                            >
                            <input
                                v-if="isEditing"
                                v-model="form.role_display"
                                type="text"
                                class="edit-input"
                            />
                            <p
                                v-else
                                class="text-black font-black text-xl tracking-tight uppercase text-[#039BE5]"
                            >
                                {{ user.role_display || "UI/UX DESAIN" }}
                            </p>
                        </div>
                    </div>

                    <div v-if="isEditing" class="mt-12 flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="bg-[#039BE5] hover:bg-[#0288d1] text-white px-10 py-3 rounded-full font-bold text-xl shadow-lg transition-all"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.edit-input {
    @apply w-full max-w-[400px] border border-gray-300 rounded-full px-5 py-2 text-gray-700 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition-all;
}
</style>
