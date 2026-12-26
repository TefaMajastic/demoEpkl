<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import logoSmk from "@/assets/images/biglogoSMK.png";
import { digitsOnly } from "@/Utils/inputSanitizers";

const props = defineProps({
    invalid: { type: Boolean, default: false },
    token: { type: String, default: null },
    needsSetup: { type: Boolean, default: false },
    companyName: { type: String, default: "" },
    mentorName: { type: String, default: "" },
    mentorJabatan: { type: String, default: "" },
    mentorPhone: { type: String, default: "" },
});

const form = useForm({
    nama_pembimbing: props.mentorName || "",
    jabatan: props.mentorJabatan || "Pembimbing Industri",
    nomor_telepon: props.mentorPhone || "",
    pin: "",
    pin_confirmation: "",
});

const submit = () => {
    if (!props.token) return;
    form.post(`/dudi/masuk/${props.token}`, {
        onFinish: () => form.reset("pin", "pin_confirmation"),
    });
};
</script>

<template>
    <Head title="Akses Cepat Pembimbing DUDI — E-PKL" />

    <div class="min-h-screen bg-[#F5F8FA] flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-[460px] bg-white rounded-[20px] border border-[#E0E7ED] shadow-sm p-6 sm:p-8">
            <div class="text-center mb-6">
                <img :src="logoSmk" alt="Logo SMKN 1 Majalengka" class="w-16 h-16 mx-auto mb-3 object-contain" />
                <span class="inline-block px-3 py-1 rounded-full bg-[#E1F5FE] text-[#0277BD] text-[11px] font-bold uppercase tracking-wider">
                    Portal Pembimbing Industri (DU/DI)
                </span>
                <h1 class="text-[20px] font-bold text-[#263238] mt-2">
                    {{ invalid ? "Tautan Tidak Berlaku" : companyName }}
                </h1>
            </div>

            <div v-if="invalid" class="rounded-[12px] bg-[#FEF2F2] border border-[#FECACA] p-4 text-center text-[13px] text-[#B91C1C] leading-relaxed">
                Tautan akses cepat ini tidak valid, sudah kadaluwarsa, atau telah dicabut oleh sekolah.
                Silakan hubungi <strong>Guru Pembimbing</strong> atau <strong>Admin SMKN 1 Majalengka</strong> untuk mendapatkan tautan baru via WhatsApp.
            </div>

            <form v-else @submit.prevent="submit" class="flex flex-col gap-4">
                <div
                    v-if="needsSetup"
                    class="rounded-[10px] bg-[#F0F9FF] border border-[#BAE6FD] p-3.5 text-[12px] text-[#0369A1] leading-relaxed"
                >
                    <strong>Aktivasi 1× (15 detik):</strong> Isi nama Anda dan buat <strong>PIN 6 angka pribadi</strong> agar siswa tidak dapat mengakses halaman ini.
                </div>
                <div
                    v-else
                    class="rounded-[10px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5 text-[12px] text-[#455A64] leading-relaxed"
                >
                    Halo <strong>{{ mentorName }}</strong>. Masukkan <strong>PIN 6 angka</strong> pribadi Anda untuk masuk cepat. Perangkat ini akan diingat otomatis.
                </div>

                <template v-if="needsSetup">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Lengkap Pembimbing *</label>
                        <input
                            v-model="form.nama_pembimbing"
                            type="text"
                            required
                            placeholder="Contoh: Budi Santoso"
                            class="w-full h-11 px-3.5 rounded-[10px] border border-[#CFD8DC] text-[14px]"
                        />
                        <p v-if="form.errors.nama_pembimbing" class="text-[11px] text-[#C62828] mt-1">{{ form.errors.nama_pembimbing }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#263238] mb-1">Jabatan *</label>
                            <input
                                v-model="form.jabatan"
                                type="text"
                                required
                                placeholder="HRD / Lead Engineer"
                                class="w-full h-11 px-3.5 rounded-[10px] border border-[#CFD8DC] text-[14px]"
                            />
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#263238] mb-1">No. WA (Opsional)</label>
                            <input
                                v-model="form.nomor_telepon"
                                type="text"
                                placeholder="08..."
                                class="w-full h-11 px-3.5 rounded-[10px] border border-[#CFD8DC] text-[14px]"
                            />
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">
                        {{ needsSetup ? "Buat PIN Pribadi (6 Angka) *" : "Masukkan PIN Pribadi (6 Angka) *" }}
                    </label>
                    <input
                        :value="form.pin"
                        @input="form.pin = digitsOnly($event.target.value, 6)"
                        type="password"
                        inputmode="numeric"
                        maxlength="6"
                        required
                        autocomplete="one-time-code"
                        placeholder="••••••"
                        class="w-full h-12 px-4 text-center tracking-[0.5em] text-[20px] font-bold rounded-[10px] border border-[#CFD8DC] focus:border-[#0277BD]"
                    />
                    <p v-if="form.errors.pin" class="text-[11px] text-[#C62828] mt-1">{{ form.errors.pin }}</p>
                </div>

                <div v-if="needsSetup">
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Ulangi PIN (6 Angka) *</label>
                    <input
                        :value="form.pin_confirmation"
                        @input="form.pin_confirmation = digitsOnly($event.target.value, 6)"
                        type="password"
                        inputmode="numeric"
                        maxlength="6"
                        required
                        placeholder="••••••"
                        class="w-full h-12 px-4 text-center tracking-[0.5em] text-[20px] font-bold rounded-[10px] border border-[#CFD8DC] focus:border-[#0277BD]"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-3.5 rounded-[12px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[14px] font-bold transition shadow-xs disabled:opacity-50 mt-1"
                >
                    {{ form.processing ? "Memverifikasi..." : needsSetup ? "Aktifkan & Masuk Portal DUDI" : "Masuk Portal DUDI" }}
                </button>

                <p class="text-center text-[11px] text-[#607D8B] mt-1">
                    Lupa PIN? Minta Guru Pembimbing / Admin SMKN 1 Majalengka untuk mereset PIN Anda.
                </p>
            </form>
        </div>
    </div>
</template>
