<script setup>
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import SignaturePad from "@/Components/Dudi/SignaturePad.vue";
import { digitsOnly } from "@/Utils/inputSanitizers";

const props = defineProps({
    mentor: { type: Object, required: true },
});

const saving = ref(false);
const errorMsg = ref("");

const form = reactive({
    nama_pembimbing: props.mentor.nama_pembimbing || "",
    jabatan: props.mentor.jabatan || "",
    nomor_telepon: props.mentor.nomor_telepon || "",
    pin: "",
    pin_confirmation: "",
    signature: "",
});

const submit = () => {
    errorMsg.value = "";
    router.patch(
        "/dudi/profil",
        {
            ...form,
            pin: form.pin.trim() || null,
            pin_confirmation: form.pin_confirmation.trim() || null,
            signature: form.signature || null,
        },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onSuccess: () => {
                form.pin = "";
                form.pin_confirmation = "";
                form.signature = "";
            },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal memperbarui profil.";
            },
        },
    );
};
</script>

<template>
    <DudiLayout
        title="Profil, PIN & Tanda Tangan"
        :description="`${mentor.perusahaan} • Kelola identitas pembimbing, PIN akses cepat, dan paraf tersimpan.`"
        breadcrumb="Profil & TTD"
        active-nav="profil"
    >
        <div v-if="errorMsg" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-[12px] text-[#B91C1C]">
            {{ errorMsg }}
        </div>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-3.5 text-[13px]">
                <h2 class="text-[15px] font-bold text-[#263238]">Identitas &amp; PIN Akses Cepat</h2>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Pembimbing</label>
                    <input v-model="form.nama_pembimbing" type="text" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Jabatan</label>
                    <input v-model="form.jabatan" type="text" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">No. HP / WhatsApp</label>
                    <input v-model="form.nomor_telepon" type="text" placeholder="08..." class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>

                <div class="pt-3 border-t border-[#EEF2F5] flex flex-col gap-2.5">
                    <p class="text-[12px] font-semibold text-[#0277BD]">
                        {{ mentor.has_pin ? "Ganti PIN 6 Digit (Opsional)" : "Atur PIN 6 Digit Pribadi" }}
                    </p>
                    <div class="grid grid-cols-2 gap-3">
                        <input :value="form.pin" @input="form.pin = digitsOnly($event.target.value, 6)" type="password" inputmode="numeric" maxlength="6" placeholder="PIN baru (6 angka)" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                        <input :value="form.pin_confirmation" @input="form.pin_confirmation = digitsOnly($event.target.value, 6)" type="password" inputmode="numeric" maxlength="6" placeholder="Ulangi PIN" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                </div>
            </div>

            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4 text-[13px]">
                <h2 class="text-[15px] font-bold text-[#263238]">Tanda Tangan Tersimpan (Paraf 1-Klik)</h2>
                <div v-if="mentor.saved_signature_url" class="rounded-[10px] border border-[#DCFCE7] bg-[#F0FDF4] p-3 flex items-center gap-3">
                    <img :src="mentor.saved_signature_url" alt="TTD Tersimpan" class="h-14 bg-white border border-[#BBF7D0] rounded px-2 py-1 object-contain" />
                    <p class="text-[12px] text-[#166534]">Tanda tangan aktif siap dipakai untuk paraf 1-klik &amp; paraf massal.</p>
                </div>
                <SignaturePad v-model="form.signature" hint="Gambar ulang di bawah hanya jika ingin mengganti tanda tangan tersimpan" />
            </div>
        </section>

        <div class="flex justify-end">
            <button
                type="button"
                :disabled="saving"
                @click="submit"
                class="px-6 py-3 rounded-[10px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[13px] font-bold transition disabled:opacity-50"
            >
                {{ saving ? "Menyimpan..." : "Simpan Profil & Tanda Tangan" }}
            </button>
        </div>
    </DudiLayout>
</template>
