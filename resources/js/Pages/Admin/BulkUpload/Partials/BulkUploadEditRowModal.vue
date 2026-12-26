<script setup>
import GuruModal from "@/Components/Guru/GuruModal.vue";
import PortalInput from "@/Components/Portal/PortalInput.vue";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    form: {
        type: Object,
        required: true,
    },
    masterOptions: {
        type: Object,
        default: () => ({ companies: [], teachers: [] }),
    },
    saving: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["close", "save"]);

const applyMatchedCompanyDetails = () => {
    const target = (props.form.perusahaan || "").trim().toLowerCase();
    const matched = (props.masterOptions?.companies || []).find(
        (c) => c.nama.trim().toLowerCase() === target,
    );
    if (matched) {
        if (!props.form.alamat && matched.alamat) props.form.alamat = matched.alamat;
        if (!props.form.kota && matched.kota) props.form.kota = matched.kota;
    }
};
</script>

<template>
    <GuruModal
        :show="show"
        title="Perbaiki Baris Data Upload"
        subtitle="Lengkapi atau koreksi kolom yang dikosongkan / typo sebelum disimpan ke database."
        max-width-class="max-w-2xl"
        @close="emit('close')"
    >
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <PortalInput v-model="form.no_perusahaan" label="No Perusahaan" />
            <PortalInput v-model="form.jumlah_anak" label="Jumlah Anak" />

            <PortalInput
                v-model="form.perusahaan"
                label="Nama Perusahaan *"
                list="master-company-list"
                placeholder="Ketik atau pilih nama perusahaan..."
                class="sm:col-span-2"
                @change="applyMatchedCompanyDetails"
            >
                <datalist id="master-company-list">
                    <option
                        v-for="comp in masterOptions.companies"
                        :key="comp.nama"
                        :value="comp.nama"
                    />
                </datalist>
            </PortalInput>

            <PortalInput v-model="form.alamat" label="Alamat Perusahaan" />
            <PortalInput v-model="form.kota" label="Kota" />
            <PortalInput v-model="form.nis" label="NIS Siswa *" />
            <PortalInput v-model="form.nama_siswa" label="Nama Siswa *" />
            <PortalInput v-model="form.kelas" label="Kelas (mis. XII RPL 1) *" />

            <PortalInput
                v-model="form.pembimbing"
                label="Guru Pembimbing Sekolah *"
                list="master-teacher-list"
                placeholder="Ketik atau pilih nama guru..."
            >
                <datalist id="master-teacher-list">
                    <option v-for="t in masterOptions.teachers" :key="t" :value="t" />
                </datalist>
            </PortalInput>
        </div>

        <template #footer>
            <button
                type="button"
                @click="emit('close')"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#607D8B] hover:bg-[#F5F8FA] transition"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="saving"
                @click="emit('save')"
                class="px-4 py-2 rounded-[7px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition disabled:opacity-60"
            >
                {{ saving ? "Memvalidasi..." : "Simpan Perubahan Baris" }}
            </button>
        </template>
    </GuruModal>
</template>
