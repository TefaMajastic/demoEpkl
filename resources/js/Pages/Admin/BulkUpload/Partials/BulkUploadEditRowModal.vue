<script setup>
import { computed, ref } from "vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import PortalInput from "@/Components/Portal/PortalInput.vue";
import KelasJurusanFields from "@/Components/Portal/KelasJurusanFields.vue";
import { normalizeMasterKey } from "@/Utils/inputSanitizers";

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
        default: () => ({ companies: [], teachers: [], jurusans: [] }),
    },
    saving: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["close", "save"]);
const editJurusanId = ref(null);

const matchedMasterCompany = computed(() => {
    const key = normalizeMasterKey(props.form.perusahaan);
    if (!key) return null;
    return (props.masterOptions?.companies || []).find(
        (c) => normalizeMasterKey(c.nama) === key,
    ) || null;
});

const matchedMasterTeacher = computed(() => {
    const key = normalizeMasterKey(props.form.pembimbing);
    if (!key) return null;
    return (props.masterOptions?.teachers || []).find(
        (t) => normalizeMasterKey(t) === key,
    ) || null;
});

const applyMatchedCompanyDetails = () => {
    if (matchedMasterCompany.value) {
        if (!props.form.alamat && matchedMasterCompany.value.alamat) props.form.alamat = matchedMasterCompany.value.alamat;
        if (!props.form.kota && matchedMasterCompany.value.kota) props.form.kota = matchedMasterCompany.value.kota;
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

            <div class="sm:col-span-2 flex flex-col gap-1">
                <PortalInput
                    v-model="form.perusahaan"
                    label="Nama Perusahaan *"
                    list="master-company-list"
                    placeholder="Ketik atau pilih nama perusahaan..."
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
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span
                        v-if="form.perusahaan && matchedMasterCompany"
                        class="text-[#166534] font-semibold"
                    >
                        ✓ Cocok dengan Master Perusahaan
                    </span>
                    <span
                        v-else-if="form.perusahaan"
                        class="text-[#B45309] font-medium"
                    >
                        • Akan membuat data perusahaan baru
                    </span>
                    <button
                        v-if="form.company_suggestion?.match"
                        type="button"
                        @click="form.perusahaan = form.company_suggestion.match; applyMatchedCompanyDetails()"
                        class="px-2 py-0.5 rounded bg-[#FEF3C7] text-[#92400E] hover:bg-[#FDE68A] font-semibold"
                    >
                        Pakai "{{ form.company_suggestion.match }}"?
                    </button>
                </div>
            </div>

            <PortalInput v-model="form.alamat" label="Alamat Perusahaan" />
            <PortalInput v-model="form.kota" label="Kota" />
            <PortalInput v-model="form.nis" label="NIS Siswa *" />
            <PortalInput v-model="form.nama_siswa" label="Nama Siswa *" />

            <div class="sm:col-span-2">
                <KelasJurusanFields
                    v-model:kelas="form.kelas"
                    v-model:jurusan-id="editJurusanId"
                    :jurusans="masterOptions.jurusans || []"
                    :show-jurusan-select="true"
                />
            </div>

            <div class="sm:col-span-2 flex flex-col gap-1">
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
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span
                        v-if="form.pembimbing && matchedMasterTeacher"
                        class="text-[#166534] font-semibold"
                    >
                        ✓ Cocok dengan Master Guru
                    </span>
                    <span
                        v-else-if="form.pembimbing"
                        class="text-[#B45309] font-medium"
                    >
                        • Akan membuat akun guru baru
                    </span>
                    <button
                        v-if="form.guru_suggestion?.match"
                        type="button"
                        @click="form.pembimbing = form.guru_suggestion.match"
                        class="px-2 py-0.5 rounded bg-[#FEF3C7] text-[#92400E] hover:bg-[#FDE68A] font-semibold"
                    >
                        Pakai "{{ form.guru_suggestion.match }}"?
                    </button>
                </div>
            </div>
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
