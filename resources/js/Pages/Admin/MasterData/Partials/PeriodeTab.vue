<script setup>
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";

defineProps({
    periodes: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const errorMsg = ref("");

const form = reactive({
    nama_periode: "",
    tahun_ajaran: "2026/2027",
    semester: "Ganjil",
    tanggal_mulai: "",
    tanggal_selesai: "",
    is_active: false,
});

const openCreate = () => {
    editingId.value = null;
    errorMsg.value = "";
    Object.assign(form, {
        nama_periode: "",
        tahun_ajaran: "2026/2027",
        semester: "Ganjil",
        tanggal_mulai: "",
        tanggal_selesai: "",
        is_active: false,
    });
    modalOpen.value = true;
};

const openEdit = (p) => {
    editingId.value = p.id_periode;
    errorMsg.value = "";
    Object.assign(form, {
        nama_periode: p.nama_periode,
        tahun_ajaran: p.tahun_ajaran,
        semester: p.semester,
        tanggal_mulai: p.tanggal_mulai,
        tanggal_selesai: p.tanggal_selesai,
        is_active: Boolean(p.is_active),
    });
    modalOpen.value = true;
};

const submit = () => {
    errorMsg.value = "";
    const url = editingId.value
        ? `/admin/master-data/periode/${editingId.value}`
        : "/admin/master-data/periode";
    const method = editingId.value ? "patch" : "post";

    router[method](url, form, {
        preserveScroll: true,
        onStart: () => { saving.value = true; },
        onFinish: () => { saving.value = false; },
        onSuccess: () => { modalOpen.value = false; },
        onError: (errors) => {
            errorMsg.value = Object.values(errors)[0] || "Gagal menyimpan periode PKL.";
        },
    });
};

const activate = (p) => {
    router.post(`/admin/master-data/periode/${p.id_periode}/activate`, {}, { preserveScroll: true });
};
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Daftar Periode PKL</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Periode yang berstatus <strong>Aktif</strong> menjadi periode bawaan untuk Bulk Upload dan Dashboard.
                </p>
            </div>
            <button
                type="button"
                @click="openCreate"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition"
            >
                <GuruIcon name="plus" :size="15" />
                <span>Tambah Periode</span>
            </button>
        </div>

        <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
            <table class="min-w-full text-left border-collapse">
                <thead class="bg-[#005272] text-white text-[12px] font-medium">
                    <tr>
                        <th class="px-4 py-3">Nama Periode</th>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Rentang Tanggal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-for="p in periodes" :key="p.id_periode" class="hover:bg-[#F8FAFC]">
                        <td class="px-4 py-3.5 font-semibold text-[#263238]">{{ p.nama_periode }}</td>
                        <td class="px-4 py-3.5 text-[#455A64]">{{ p.tahun_ajaran }}</td>
                        <td class="px-4 py-3.5 text-[#455A64]">{{ p.semester }}</td>
                        <td class="px-4 py-3.5 text-[#455A64] whitespace-nowrap">
                            {{ p.tanggal_mulai }} s.d. {{ p.tanggal_selesai }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                                :class="p.is_active ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#64748B]'"
                            >
                                {{ p.is_active ? "Aktif" : "Nonaktif" }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    v-if="!p.is_active"
                                    type="button"
                                    @click="activate(p)"
                                    class="px-3 py-1.5 rounded-[7px] bg-[#DCFCE7] text-[#166534] hover:bg-[#BBF7D0] text-[12px] font-semibold"
                                >
                                    Jadikan Aktif
                                </button>
                                <button
                                    type="button"
                                    @click="openEdit(p)"
                                    class="px-3 py-1.5 rounded-[7px] border border-[#CFD8DC] text-[#0277BD] hover:bg-[#E1F5FE] text-[12px] font-semibold"
                                >
                                    Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <GuruModal
            :show="modalOpen"
            :title="editingId ? 'Edit Periode PKL' : 'Tambah Periode PKL Baru'"
            subtitle="Isi nama periode, tahun ajaran, dan rentang tanggal pelaksanaan."
            max-width-class="max-w-lg"
            @close="modalOpen = false"
        >
            <div class="flex flex-col gap-3.5 text-[13px]">
                <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
                    {{ errorMsg }}
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Periode</label>
                    <input v-model="form.nama_periode" type="text" placeholder="Contoh: PKL Gelombang 1 2026/2027" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Tahun Ajaran</label>
                        <input v-model="form.tahun_ajaran" type="text" placeholder="2026/2027" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Semester</label>
                        <select v-model="form.semester" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white">
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Tanggal Mulai</label>
                        <input v-model="form.tanggal_mulai" type="date" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Tanggal Selesai</label>
                        <input v-model="form.tanggal_selesai" type="date" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#263238] mt-1">
                    <input v-model="form.is_active" type="checkbox" class="rounded border-[#CFD8DC] text-[#0277BD]" />
                    <span>Aktifkan periode ini sekarang (otomatis menonaktifkan periode lain)</span>
                </label>
            </div>
            <template #footer>
                <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">Batal</button>
                <button type="button" :disabled="saving" @click="submit" class="px-4 py-2 rounded-[8px] bg-[#0277BD] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Menyimpan..." : "Simpan Periode" }}
                </button>
            </template>
        </GuruModal>
    </section>
</template>
