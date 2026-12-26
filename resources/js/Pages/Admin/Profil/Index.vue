<script setup>
import { useForm } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";

const props = defineProps({
    adminProfile: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    current_password: "",
    password: "",
    password_confirmation: "",
});

const submitPassword = () => {
    form.patch("/admin/profil/password", {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <AdminLayout
        title="Profil Admin"
        description="Informasi akun administrator dan pengaturan keamanan password."
        breadcrumb="Profil Admin"
        active-nav="profil"
    >
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4">
                <div class="flex items-center gap-3.5">
                    <GuruAvatar :name="adminProfile.nama" size-class="w-12 h-12 text-[15px]" />
                    <div class="min-w-0">
                        <p class="text-[15px] font-semibold text-[#263238] truncate">{{ adminProfile.nama }}</p>
                        <p class="text-[12px] text-[#607D8B]">{{ adminProfile.role_label }}</p>
                    </div>
                </div>

                <dl class="divide-y divide-[#EEF2F5] text-[12px] pt-2">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-[#607D8B]">Username</dt>
                        <dd class="font-medium text-[#263238]">{{ adminProfile.username }}</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-[#607D8B]">Status Akun</dt>
                        <dd><GuruBadge :status="adminProfile.status" /></dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-[#607D8B]">Terdaftar Sejak</dt>
                        <dd class="font-medium text-[#263238]">{{ adminProfile.created_at }}</dd>
                    </div>
                </dl>
            </section>

            <section class="lg:col-span-2 rounded-[12px] bg-white border border-[#E0E7ED] p-6">
                <h2 class="text-[16px] font-semibold text-[#263238]">Perbarui Password</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Gunakan password minimal 8 karakter untuk menjaga keamanan akun administrator.
                </p>

                <form @submit.prevent="submitPassword" class="mt-5 flex flex-col gap-4 max-w-md">
                    <div>
                        <label class="block text-[12px] font-medium text-[#263238] mb-1.5">Password saat ini</label>
                        <input
                            v-model="form.current_password"
                            type="password"
                            autocomplete="current-password"
                            class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2.5 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                        />
                        <p v-if="form.errors.current_password" class="text-[11px] text-[#D32F2F] mt-1">
                            {{ form.errors.current_password }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium text-[#263238] mb-1.5">Password baru</label>
                        <input
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2.5 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                        />
                        <p v-if="form.errors.password" class="text-[11px] text-[#D32F2F] mt-1">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium text-[#263238] mb-1.5">Konfirmasi password baru</label>
                        <input
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="w-full rounded-[8px] border border-[#E0E7ED] bg-white px-3 py-2.5 text-[12px] text-[#263238] focus:border-[#039BE5] focus:ring-0"
                        />
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 rounded-[8px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-50 transition"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan Password" }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AdminLayout>
</template>
