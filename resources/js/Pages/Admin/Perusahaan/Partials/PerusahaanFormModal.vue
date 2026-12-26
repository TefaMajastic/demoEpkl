<script setup>
import { computed, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import { normalizeMasterKey, parseLatLngPaste } from "@/Utils/inputSanitizers";

const props = defineProps({
    show: Boolean,
    company: { type: Object, default: null },
    existingCompanies: { type: Array, default: () => [] },
});

const emit = defineEmits(["close"]);

const saving = ref(false);
const errorMsg = ref("");

const form = reactive({
    nama_perusahaan: "",
    bidang_usaha: "",
    alamat_perusahaan: "",
    kota: "",
    kode_pos: "",
    nomor_telepon: "",
    email: "",
    website: "",
    nama_pimpinan_perusahaan: "",
    jabatan_pimpinan: "",
    kuota_maksimal: "",
    radius_absensi: 100,
    latitude: "",
    longitude: "",
});

watch(
    () => [props.show, props.company],
    ([open, comp]) => {
        if (!open) return;
        errorMsg.value = "";
        if (comp) {
            Object.assign(form, {
                nama_perusahaan: comp.nama_perusahaan || "",
                bidang_usaha: comp.bidang_usaha === "Industri Mitra" ? "" : comp.bidang_usaha || "",
                alamat_perusahaan: comp.alamat_perusahaan || "",
                kota: comp.kota_raw || (comp.kota === "-" ? "" : comp.kota || ""),
                kode_pos: comp.kode_pos || "",
                nomor_telepon: comp.nomor_telepon || "",
                email: comp.email || "",
                website: comp.website || "",
                nama_pimpinan_perusahaan: comp.nama_pimpinan_perusahaan || "",
                jabatan_pimpinan: comp.jabatan_pimpinan || "",
                kuota_maksimal: comp.kuota_maksimal ?? "",
                radius_absensi: comp.radius_absensi ?? 100,
                latitude: comp.latitude ?? "",
                longitude: comp.longitude ?? "",
            });
        } else {
            Object.assign(form, {
                nama_perusahaan: "",
                bidang_usaha: "",
                alamat_perusahaan: "",
                kota: "",
                kode_pos: "",
                nomor_telepon: "",
                email: "",
                website: "",
                nama_pimpinan_perusahaan: "",
                jabatan_pimpinan: "",
                kuota_maksimal: "",
                radius_absensi: 100,
                latitude: "",
                longitude: "",
            });
        }
    },
    { immediate: true },
);

const duplicateWarning = computed(() => {
    if (props.company) return "";
    const key = normalizeMasterKey(form.nama_perusahaan);
    if (!key) return "";
    const hit = (props.existingCompanies || []).find(
        (c) => normalizeMasterKey(c.nama_perusahaan) === key,
    );
    return hit ? `Perusahaan '${hit.nama_perusahaan}' sudah terdaftar di sistem.` : "";
});

const onLatitudeInput = (event) => {
    const raw = event.target.value;
    const parsed = parseLatLngPaste(raw);
    if (parsed) {
        form.latitude = parsed.lat;
        form.longitude = parsed.lng;
        return;
    }
    form.latitude = raw;
};

const submit = () => {
    errorMsg.value = "";
    if (duplicateWarning.value) {
        errorMsg.value = duplicateWarning.value;
        return;
    }
    const url = props.company
        ? `/admin/perusahaan/${props.company.id_perusahaan}`
        : "/admin/perusahaan";
    const method = props.company ? "patch" : "post";

    router[method](
        url,
        {
            ...form,
            kuota_maksimal: form.kuota_maksimal === "" ? null : form.kuota_maksimal,
            latitude: form.latitude === "" ? null : form.latitude,
            longitude: form.longitude === "" ? null : form.longitude,
        },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onSuccess: () => emit("close"),
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan data perusahaan.";
            },
        },
    );
};
</script>

<template>
    <GuruModal
        :show="show"
        :title="company ? 'Edit Perusahaan Mitra' : 'Tambah Perusahaan Mitra Baru'"
        subtitle="Koordinat GPS awal boleh dikosongkan agar diajukan siswa saat tiba di lokasi dan dikonfirmasi pembimbing."
        max-width-class="max-w-2xl"
        @close="emit('close')"
    >
        <div class="flex flex-col gap-3.5 text-[13px]">
            <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
                {{ errorMsg }}
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Perusahaan *</label>
                    <input v-model="form.nama_perusahaan" type="text" placeholder="PT. Mitra Teknologi" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    <p v-if="duplicateWarning" class="mt-1 text-[11px] font-semibold text-[#B45309]">
                        ⚠ {{ duplicateWarning }}
                    </p>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Bidang Usaha</label>
                    <input v-model="form.bidang_usaha" type="text" placeholder="Software House / Jaringan / Multimedia" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#263238] mb-1">Alamat Lengkap</label>
                <textarea v-model="form.alamat_perusahaan" rows="2" placeholder="Jl. ..." class="w-full px-3 py-2 rounded-[8px] border border-[#CFD8DC]" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Kota / Kab.</label>
                    <input v-model="form.kota" type="text" placeholder="Majalengka" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">No. Telepon</label>
                    <input v-model="form.nomor_telepon" type="text" placeholder="0233-..." class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Email</label>
                    <input v-model="form.email" type="email" placeholder="hrd@perusahaan.id" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Pimpinan / HRD</label>
                    <input v-model="form.nama_pimpinan_perusahaan" type="text" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Jabatan Pimpinan</label>
                    <input v-model="form.jabatan_pimpinan" type="text" placeholder="Direktur / HRD Manager" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Kuota Siswa (Opsional)</label>
                    <input v-model="form.kuota_maksimal" type="number" min="1" placeholder="Mis. 4" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Radius Absensi GPS (Meter)</label>
                    <input v-model="form.radius_absensi" type="number" min="20" max="5000" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
            </div>

            <div class="rounded-[9px] bg-[#F8FAFC] border border-[#E0E7ED] p-3.5 flex flex-col gap-2.5">
                <p class="text-[11px] font-semibold text-[#0277BD]">
                    Override Darurat Koordinat GPS (Opsional)
                </p>
                <p class="text-[11px] text-[#607D8B] -mt-1">
                    Normalnya titik GPS diajukan siswa di lokasi dan dikonfirmasi Guru Pembimbing. Bisa tempel langsung koordinat Maps (mis. "-6.8364, 108.2278") di kotak Latitude.
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <input :value="form.latitude" @input="onLatitudeInput" type="text" placeholder="Latitude / tempel lat, lng" class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] bg-white text-[12px]" />
                    <input v-model="form.longitude" type="text" placeholder="Longitude (mis. 108.2278)" class="w-full h-9 px-3 rounded-[7px] border border-[#CFD8DC] bg-white text-[12px]" />
                </div>
            </div>
        </div>

        <template #footer>
            <button type="button" @click="emit('close')" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">
                Batal
            </button>
            <button type="button" :disabled="saving" @click="submit" class="px-5 py-2 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold disabled:opacity-50">
                {{ saving ? "Menyimpan..." : "Simpan Perusahaan" }}
            </button>
        </template>
    </GuruModal>
</template>
