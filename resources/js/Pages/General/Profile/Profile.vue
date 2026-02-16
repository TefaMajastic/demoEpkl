<script setup>
import { useForm, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

// Mengatur Layout Utama
defineOptions({ layout: AppLayout });

// Mengambil data user yang sedang login dari Shared Props Inertia
const user = usePage().props.auth.user;

// Setup form dengan data default dari user
const form = useForm({
    username: user.username || "", // Fallback ke kosong jika null
    role: user.role || "",
});

function submit() {
    form.post("/profile");
}
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex items-center justify-center">
        <div class="bg-white shadow-lg rounded-xl w-full max-w-md p-6">
            <h1 class="text-2xl font-bold mb-6 text-gray-800 text-center">
                Profile Saya
            </h1>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Username
                    </label>
                    <input
                        v-model="form.username"
                        type="text"
                        class="mt-1 w-full rounded-lg border-gray-300 focus:ring focus:ring-indigo-300"
                    />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Role (Jabatan)
                    </label>
                    <input
                        v-model="form.role"
                        type="text"
                        disabled
                        class="mt-1 w-full bg-gray-100 rounded-lg border-gray-300 text-gray-500 cursor-not-allowed"
                    />
                </div>

                <button
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-lg transition"
                >
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</template>
