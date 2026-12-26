<script setup>
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    jurusans: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const errorMsg = ref("");

const form = reactive({
    kode_jurusan: "",
    nama_jurusan: "",
    bidang_keahlian: "",
    program_keahlian: "",
});

const openCreate = () => {
    editingId.value = null;
    errorMsg.value = "";
    Object.assign(form, { kode_jurusan: "", nama_jurusan: "", bidang_keahlian: "", program_keahlian: "" });
    modalOpen.value = true;
};

const openEdit = (j) => {
    editingId.value = j.id_jurusan;
    errorMsg.value = "";
    Object.assign(form, {
        kode_jurusan: j.kode_jurusan,
        nama_jurusan: j.nama_jurusan,
        bidang_keahlian: j.bidang_keahlian || "",
        program_keahlian: j.program_keahlian || "",
    });
    modalOpen.value = true;
};

const submit = () => {
    errorMsg.value = "";
    const url = editingId.value
        ? `/admin/master-data/jurusan/${editingId.value}`
        : "/admin/master-data/jurusan";
    const method = editingId.value ? "patch" : "post";

    router[method](url, form, {
        preserveScroll: true,
        onStart: () => { saving.value = true; },
        onFinish: () => { saving.value = false; },
        onSuccess: () => { modalOpen.value = false; },
        onError: (errors) => {
            errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan jurusan.";
        },
    });
};
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Master Jurusan &amp; Konsentrasi Keahlian</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Digunakan untuk pemetaan jurusan siswa, guru pembimbing, kaprodi, dan sertifikat PKL.
                </p>
            </div>
            <button
                type="button"
                @click="openCreate"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition"
            >
                <GuruIcon name="plus" :size="15" />
                <span>Tambah Jurusan</span>
            </button>
        </div>

        <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
            <table class="min-w-full text-left border-collapse">
                <thead class="bg-[#005272] text-white text-[12px] font-medium">
                    <tr>
                        <th class="px-4 py-3 w-24">Kode</th>
                        <th class="px-4 py-3">Konsentrasi / Nama Jurusan</th>
                        <th class="px-4 py-3">Program Keahlian</th>
                        <th class="px-4 py-3">Bidang Keahlian</th>
                        <th class="px-4 py-3 text-center">Siswa / Guru</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-for="j in jurusans" :key="j.id_jurusan" class="hover:bg-[#F8FAFC]">
                        <td class="px-4 py-3.5 font-bold text-[#0277BD]">{{ j.kode_jurusan }}</td>
                        <td class="px-4 py-3.5 font-semibold text-[#263238]">{{ j.nama_jurusan }}</td>
                        <td class="px-4 py-3.5 text-[#455A64]">{{ j.program_keahlian || "-" }}</td>
                        <td class="px-4 py-3.5 text-[#455A64]">{{ j.bidang_keahlian || "-" }}</td>
                        <td class="px-4 py-3.5 text-center text-[12px] text-[#455A64] whitespace-nowrap">
                            {{ j.siswa_count }} siswa • {{ j.guru_count }} guru
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <button
                                type="button"
                                @click="openEdit(j)"
                                class="px-3 py-1.5 rounded-[7px] border border-[#CFD8DC] text-[#0277BD] hover:bg-[#E1F5FE] text-[12px] font-semibold"
                            >
                                Edit
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <GuruModal
            :show="modalOpen"
            :title="editingId ? 'Edit Data Jurusan' : 'Tambah Jurusan Baru'"
            subtitle="Sesuaikan dengan struktur Bidang, Program, dan Konsentrasi Keahlian SMK."
            max-width-class="max-w-lg"
            @close="modalOpen = false"
        >
            <div class="flex flex-col gap-3.5 text-[13px]">
                <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
                    {{ errorMsg }}
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Kode</label>
                        <input
                            :value="form.kode_jurusan"
                            @input="form.kode_jurusan = $event.target.value.toUpperCase().replace(/[^A-Z0-9-]/g, '')"
                            type="text"
                            placeholder="RPL"
                            class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] uppercase"
                        />
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Jurusan / Konsentrasi</label>
                        <input v-model="form.nama_jurusan" type="text" placeholder="Rekayasa Perangkat Lunak" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Program Keahlian</label>
                    <input v-model="form.program_keahlian" type="text" placeholder="Pengembangan Perangkat Lunak dan Gim (PPLG)" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Bidang Keahlian</label>
                    <input v-model="form.bidang_keahlian" type="text" placeholder="Teknologi Informasi" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
            </div>
            <template #footer>
                <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">Batal</button>
                <button type="button" :disabled="saving" @click="submit" class="px-4 py-2 rounded-[8px] bg-[#0277BD] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Menyimpan..." : "Simpan Jurusan" }}
                </button>
            </template>
        </GuruModal>
    </section>
</template>
