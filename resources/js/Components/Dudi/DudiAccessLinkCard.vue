<script setup>
import { computed, ref } from "vue";
import axios from "axios";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    companyName: { type: String, required: true },
    dudiAccess: { type: Object, required: true },
    issueEndpoint: { type: String, required: true },
    revokeEndpoint: { type: String, required: true },
    resetPinEndpoint: { type: String, required: true },
});

const accessState = ref({ ...props.dudiAccess });
const generatedUrl = ref("");
const copied = ref(false);
const loading = ref(false);
const errorMsg = ref("");

const whatsappShareUrl = computed(() => {
    if (!generatedUrl.value) return "#";
    const text = `Halo Bapak/Ibu Pembimbing Industri ${props.companyName}, berikut tautan akses cepat Portal DUDI E-PKL SMKN 1 Majalengka untuk paraf jurnal dan penilaian siswa:\n${generatedUrl.value}\n\nSaat pertama kali membuka, silakan buat PIN 6 angka pribadi Anda agar tetap aman.`;
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
});

const issueLink = async () => {
    loading.value = true;
    errorMsg.value = "";
    copied.value = false;
    try {
        const { data } = await axios.post(props.issueEndpoint);
        generatedUrl.value = data.url || "";
        if (data.dudiAccess) {
            accessState.value = data.dudiAccess;
        }
    } catch (err) {
        errorMsg.value = err?.response?.data?.message || "Gagal menerbitkan tautan akses DUDI.";
    } finally {
        loading.value = false;
    }
};

const copyUrl = async () => {
    if (!generatedUrl.value) return;
    try {
        await navigator.clipboard.writeText(generatedUrl.value);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2500);
    } catch {
        copied.value = false;
    }
};

const revokeLink = () => {
    if (!confirm("Cabut tautan akses DUDI saat ini? Link lama langsung tidak bisa digunakan.")) return;
    generatedUrl.value = "";
    router.delete(props.revokeEndpoint, { preserveScroll: true });
};

const resetPin = () => {
    if (!confirm("Reset PIN 6 digit pembimbing DUDI? Pembimbing akan diminta membuat PIN baru saat membuka link.")) return;
    router.post(props.resetPinEndpoint, {}, { preserveScroll: true });
};
</script>

<template>
    <section class="rounded-[12px] bg-[#F0F9FF] border border-[#BAE6FD] p-5 flex flex-col gap-3.5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-[15px] font-bold text-[#01579B]">
                    Akses Cepat Portal DUDI (Magic Link WA + PIN 6 Digit)
                </h3>
                <p class="text-[12px] text-[#0369A1] mt-0.5 leading-relaxed">
                    Kirim tautan ini langsung ke WhatsApp pembimbing <strong>{{ companyName }}</strong> (jangan berikan ke siswa).
                    Pembimbing cukup membuat PIN 6 digit sekali lalu perangkat diingat otomatis.
                </p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span
                    class="px-2.5 py-1 rounded-full"
                    :class="accessState.has_active_link ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-white text-[#607D8B] border border-[#CFD8DC]'"
                >
                    {{ accessState.has_active_link ? "Link Aktif" : "Belum Ada Link" }}
                </span>
                <span
                    class="px-2.5 py-1 rounded-full"
                    :class="accessState.has_pin ? 'bg-[#E1F5FE] text-[#0277BD]' : 'bg-[#FEF3C7] text-[#92400E]'"
                >
                    {{ accessState.has_pin ? "PIN Terpasang" : "PIN Belum Diatur" }}
                </span>
            </div>
        </div>

        <div class="text-[12px] text-[#455A64] flex flex-wrap gap-x-5 gap-y-1">
            <span>Pembimbing: <strong class="text-[#263238]">{{ accessState.nama_pembimbing }}</strong></span>
            <span v-if="accessState.expires_at">Berlaku s.d.: <strong>{{ accessState.expires_at }}</strong></span>
            <span v-if="accessState.last_accessed_at">
                Akses terakhir: <strong>{{ accessState.last_accessed_at }}</strong>
                <template v-if="accessState.last_accessed_ip"> ({{ accessState.last_accessed_ip }})</template>
            </span>
        </div>

        <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
            {{ errorMsg }}
        </div>

        <!-- Hasil Link Baru (Hanya tampil sekali saat baru dibuat) -->
        <div v-if="generatedUrl" class="rounded-[10px] bg-white border border-[#7DD3FC] p-3.5 flex flex-col gap-2.5">
            <p class="text-[11px] font-bold text-[#166534]">
                Link baru siap dikirim (tautan lama otomatis dinonaktifkan):
            </p>
            <div class="flex flex-col sm:flex-row gap-2">
                <input
                    :value="generatedUrl"
                    readonly
                    type="text"
                    class="flex-1 h-9 px-3 rounded-[7px] border border-[#CFD8DC] bg-[#F8FAFC] font-mono text-[11px] text-[#0F172A]"
                />
                <button
                    type="button"
                    @click="copyUrl"
                    class="px-3.5 h-9 rounded-[7px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold shrink-0"
                >
                    {{ copied ? "Tersalin!" : "Salin Link" }}
                </button>
                <a
                    :href="whatsappShareUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center px-3.5 h-9 rounded-[7px] bg-[#16A34A] hover:bg-[#15803D] text-white text-[12px] font-semibold shrink-0"
                >
                    Kirim via WA
                </a>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                :disabled="loading"
                @click="issueLink"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition disabled:opacity-50"
            >
                <GuruIcon name="refresh" :size="14" />
                <span>{{ loading ? "Membuat..." : accessState.has_active_link ? "Buat Link Baru (Ganti Link Lama)" : "Buat Link Akses DUDI" }}</span>
            </button>

            <button
                v-if="accessState.has_active_link"
                type="button"
                @click="revokeLink"
                class="px-3.5 py-2 rounded-[8px] border border-[#FECACA] bg-white text-[#C62828] hover:bg-[#FEF2F2] text-[12px] font-semibold"
            >
                Cabut Link
            </button>

            <button
                v-if="accessState.has_pin"
                type="button"
                @click="resetPin"
                class="px-3.5 py-2 rounded-[8px] border border-[#FFE082] bg-[#FFF8E1] text-[#8D6E00] hover:bg-[#FFECB3] text-[12px] font-semibold"
            >
                Reset PIN Pembimbing
            </button>
        </div>
    </section>
</template>
