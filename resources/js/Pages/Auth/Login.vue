<script setup>
import Checkbox from "@/Components/Checkbox.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";

// Import Gambar
import logoSmk from "@/assets/images/biglogoSMK.png";

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    username: "",
    password: "",
    remember: false,
});

// langsung tembak ke dashboard tanpa validasi
// const submit = () => {
//     //
//     router.get(route("dashboard"));
// };

const submit = () => {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <Head title="Log in" />

    <div
        class="min-h-screen flex flex-col justify-center items-center p-4 bg-[#F3F4F6]"
    >
        <div
            class="w-full max-w-[500px] bg-white shadow-2xl rounded-[30px] px-8 py-12 sm:px-12"
        >
            <div class="mb-12 text-center">
                <img
                    :src="logoSmk"
                    alt="Logo SMKN 1 Majalengka"
                    class="mx-auto h-32 w-auto mb-8"
                />

                <h2 class="text-2xl font-bold text-[#333333] tracking-tight">
                    LOGIN USER
                </h2>
                <h3 class="text-xl font-bold text-gray-400 tracking-tight mt-1">
                    PESERTA PKL
                </h3>
            </div>

            <div
                v-if="status"
                class="mb-4 text-sm font-medium text-green-600 text-center"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit">
                <div class="mb-5">
                    <TextInput
                        id="username"
                        type="text"
                        class="block w-full rounded-[25px] bg-[#E8E8E8] border border-gray-300 focus:border-sky-500 focus:bg-white focus:ring-0 placeholder-gray-500 py-4 px-6 transition-all duration-300"
                        v-model="form.username"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Username"
                    />
                    <InputError
                        class="mt-2 ml-4"
                        :message="form.errors.username"
                    />
                </div>

                <div class="mb-4">
                    <TextInput
                        id="password"
                        type="password"
                        class="block w-full rounded-[25px] bg-[#E8E8E8] border border-gray-300 focus:border-sky-500 focus:bg-white focus:ring-0 placeholder-gray-500 py-4 px-6 transition-all duration-300"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                    <InputError
                        class="mt-2 ml-4"
                        :message="form.errors.password"
                    />
                </div>

                <div class="flex items-center mb-10 ml-2">
                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                        class="rounded border-gray-300 text-sky-500 focus:ring-sky-500"
                    />
                    <span class="ms-2 text-sm text-gray-600 font-medium"
                        >Remember me</span
                    >
                </div>

                <div class="flex flex-col items-center">
                    <button
                        type="submit"
                        class="w-full max-w-[280px] py-4 rounded-[25px] bg-[#039BE5] hover:bg-[#026EA3] active:bg-[#026EA3] text-white font-bold text-2xl transition-all duration-300 shadow-lg"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                    >
                        Login
                    </button>

                    <p class="mt-5 text-center text-xs text-gray-500 leading-relaxed">
                        Lupa password atau akun belum aktif?
                        <span class="font-semibold text-[#0277BD]">Hubungi Admin Sekolah</span>
                        untuk reset password.
                    </p>

                    <p class="mt-10 text-sm text-gray-800 font-medium">
                        © 2026 TEFA RPL Stemanika
                    </p>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>
input:focus {
    outline: none;
}
</style>
