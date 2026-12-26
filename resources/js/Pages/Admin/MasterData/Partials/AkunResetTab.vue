<script setup>
import { computed, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";
import KelasJurusanFields from "@/Components/Portal/KelasJurusanFields.vue";
import { digitsOnly } from "@/Utils/inputSanitizers";

const props = defineProps({
    accounts: { type: Array, default: () => [] },
    jurusans: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    activeGurus: { type: Array, default: () => [] },
});

const search = ref("");
const roleFilter = ref("");
const currentPage = ref(1);
const perPage = 8;

const resetTarget = ref(null);
const customPassword = ref("");
const saving = ref(false);
const errorMsg = ref("");

const createGuruOpen = ref(false);
const guruForm = reactive({
    nama_guru: "",
    username: "",
    nip: "",
    nomor_telepon: "",
    id_jurusan: props.jurusans[0]?.id_jurusan || "",
    role: "guru",
    password: "",
});

const createSiswaOpen = ref(false);
const siswaForm = reactive({
    nis: "",
    nama_lengkap: "",
    kelas_siswa: "",
    id_jurusan: props.jurusans[0]?.id_jurusan || "",
    username: "",
    password: "",
    id_perusahaan: "",
    id_guru: "",
});

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.accounts.filter((a) => {
        const matchQ =
            !q ||
            a.nama.toLowerCase().includes(q) ||
            a.username.toLowerCase().includes(q) ||
            String(a.identitas).toLowerCase().includes(q);
        const matchRole = !roleFilter.value || a.role_key === roleFilter.value;
        return matchQ && matchRole;
    });
});

watch([search, roleFilter], () => {
    currentPage.value = 1;
});

const paged = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filtered.value.slice(start, start + perPage);
});

const openReset = (acc) => {
    resetTarget.value = acc;
    customPassword.value = "";
    errorMsg.value = "";
};

const confirmReset = () => {
    if (!resetTarget.value) return;
    errorMsg.value = "";
    router.post(
        `/admin/master-data/accounts/${resetTarget.value.id_user}/reset-password`,
        { password: customPassword.value.trim() || null },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onSuccess: () => { resetTarget.value = null; },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal mereset password.";
            },
        },
    );
};

const submitGuru = () => {
    errorMsg.value = "";
    router.post("/admin/master-data/guru", guruForm, {
        preserveScroll: true,
        onStart: () => { saving.value = true; },
        onFinish: () => { saving.value = false; },
        onSuccess: () => {
            createGuruOpen.value = false;
            Object.assign(guruForm, { nama_guru: "", username: "", nip: "", nomor_telepon: "", role: "guru", password: "" });
        },
        onError: (errors) => {
            errorMsg.value = Object.values(errors)[0] || "Gagal menambah akun guru.";
        },
    });
};

const submitSiswa = () => {
    errorMsg.value = "";
    router.post(
        "/admin/master-data/siswa",
        {
            ...siswaForm,
            id_perusahaan: siswaForm.id_perusahaan || null,
            id_guru: siswaForm.id_guru || null,
        },
        {
            preserveScroll: true,
            onStart: () => { saving.value = true; },
            onFinish: () => { saving.value = false; },
            onSuccess: () => {
                createSiswaOpen.value = false;
                Object.assign(siswaForm, { nis: "", nama_lengkap: "", kelas_siswa: "", username: "", password: "", id_perusahaan: "", id_guru: "" });
            },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal menambah akun siswa.";
            },
        },
    );
};
</script>

<template>
    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 sm:p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[16px] font-semibold text-[#263238]">Reset Password &amp; Tambah Akun Satuan</h2>
                <p class="text-[12px] text-[#607D8B] mt-0.5">
                    Cari siswa atau guru yang lupa password lalu klik <strong>Reset Password</strong>. Tidak perlu email.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="errorMsg = ''; createGuruOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-[8px] border border-[#0277BD] text-[#0277BD] bg-white hover:bg-[#E1F5FE] text-[12px] font-semibold transition"
                >
                    <GuruIcon name="plus" :size="15" />
                    <span>Tambah Guru / Kaprodi</span>
                </button>
                <button
                    type="button"
                    @click="errorMsg = ''; createSiswaOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition"
                >
                    <GuruIcon name="plus" :size="15" />
                    <span>Tambah Siswa Satuan</span>
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative min-w-[260px] flex-1 sm:flex-initial">
                <GuruIcon name="search" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#90A4AE]" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari nama, username, atau NIS/NIP..."
                    class="w-full h-10 pl-9 pr-3 rounded-[8px] border border-[#CFD8DC] text-[13px]"
                />
            </div>
            <select v-model="roleFilter" class="h-10 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px] font-medium text-[#0277BD] pl-3 pr-8">
                <option value="">Semua Peran</option>
                <option value="siswa">Siswa</option>
                <option value="guru">Guru Pembimbing</option>
                <option value="kaprodi">Kaprodi</option>
            </select>
            <span class="text-[12px] text-[#607D8B] ml-auto">{{ filtered.length }} akun</span>
        </div>

        <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
            <table class="min-w-full text-left border-collapse">
                <thead class="bg-[#005272] text-white text-[12px] font-medium">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Keterangan</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">NIS / NIP</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F5] text-[13px]">
                    <tr v-if="paged.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-[#607D8B]">Tidak ada akun yang cocok.</td>
                    </tr>
                    <tr v-for="acc in paged" :key="acc.id_user" class="hover:bg-[#F8FAFC]">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-[#263238]">{{ acc.nama }}</p>
                            <p class="text-[11px] text-[#607D8B]">{{ acc.sub_info }}</p>
                        </td>
                        <td class="px-4 py-3 font-mono text-[12px] text-[#263238]">{{ acc.username }}</td>
                        <td class="px-4 py-3 text-[#455A64]">{{ acc.identitas }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                                :class="
                                    acc.role_key === 'kaprodi'
                                        ? 'bg-[#EDE9FE] text-[#5B21B6]'
                                        : acc.role_key === 'guru'
                                          ? 'bg-[#E1F5FE] text-[#0277BD]'
                                          : 'bg-[#F1F5F9] text-[#334155]'
                                "
                            >
                                {{ acc.role_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <button
                                type="button"
                                @click="openReset(acc)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[7px] bg-[#FFF8E1] border border-[#FFE082] text-[#8D6E00] hover:bg-[#FFECB3] text-[12px] font-semibold transition"
                            >
                                <GuruIcon name="lock" :size="13" />
                                <span>Reset Password</span>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <GuruPagination v-model:current-page="currentPage" :total-items="filtered.length" :per-page="perPage" item-label="akun" />

        <!-- Modal Reset Password -->
        <GuruModal
            :show="Boolean(resetTarget)"
            title="Reset Password Pengguna"
            :subtitle="resetTarget ? `${resetTarget.nama} (username: ${resetTarget.username})` : ''"
            max-width-class="max-w-md"
            @close="resetTarget = null"
        >
            <div class="flex flex-col gap-3 text-[13px]">
                <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">
                    {{ errorMsg }}
                </div>
                <p class="text-[#455A64] leading-relaxed">
                    Biarkan kosong untuk langsung mereset ke password bawaan:
                    <strong class="font-mono text-[#0277BD]">{{ resetTarget?.default_password_hint }}</strong>
                </p>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Password Baru (Opsional)</label>
                    <input
                        v-model="customPassword"
                        type="text"
                        placeholder="Kosongkan untuk pakai password bawaan"
                        class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]"
                    />
                </div>
            </div>
            <template #footer>
                <button type="button" @click="resetTarget = null" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">Batal</button>
                <button type="button" :disabled="saving" @click="confirmReset" class="px-4 py-2 rounded-[8px] bg-[#0277BD] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Memproses..." : "Reset Password Sekarang" }}
                </button>
            </template>
        </GuruModal>

        <!-- Modal Tambah Guru Satuan -->
        <GuruModal
            :show="createGuruOpen"
            title="Tambah Akun Guru / Kaprodi"
            subtitle="Password bawaan otomatis 'smkn1pkl' jika kolom password dikosongkan."
            max-width-class="max-w-lg"
            @close="createGuruOpen = false"
        >
            <div class="flex flex-col gap-3 text-[13px]">
                <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">{{ errorMsg }}</div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Lengkap &amp; Gelar</label>
                    <input v-model="guruForm.nama_guru" type="text" placeholder="Contoh: Drs. Ahmad Fauzi, M.Pd." class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Username Login</label>
                        <input v-model="guruForm.username" type="text" placeholder="ahmad.fauzi" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Peran</label>
                        <select v-model="guruForm.role" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white">
                            <option value="guru">Guru Pembimbing</option>
                            <option value="kaprodi">Kepala Program Studi (Kaprodi)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">NIP (Opsional)</label>
                        <input v-model="guruForm.nip" type="text" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Jurusan</label>
                        <select v-model="guruForm.id_jurusan" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white">
                            <option v-for="j in jurusans" :key="j.id_jurusan" :value="j.id_jurusan">{{ j.kode_jurusan }} — {{ j.nama_jurusan }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">No. HP / WA (Opsional)</label>
                        <input v-model="guruForm.nomor_telepon" type="text" placeholder="08..." class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Password Awal (Opsional)</label>
                        <input v-model="guruForm.password" type="text" placeholder="Default: smkn1pkl" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                    </div>
                </div>
            </div>
            <template #footer>
                <button type="button" @click="createGuruOpen = false" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">Batal</button>
                <button type="button" :disabled="saving" @click="submitGuru" class="px-4 py-2 rounded-[8px] bg-[#0277BD] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Menyimpan..." : "Simpan Akun Guru" }}
                </button>
            </template>
        </GuruModal>

        <!-- Modal Tambah Siswa Satuan -->
        <GuruModal
            :show="createSiswaOpen"
            title="Tambah Akun Siswa Satuan"
            subtitle="Username & password bawaan otomatis mengikuti NIS jika dikosongkan."
            max-width-class="max-w-lg"
            @close="createSiswaOpen = false"
        >
            <div class="flex flex-col gap-3 text-[13px]">
                <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[12px] text-[#B91C1C]">{{ errorMsg }}</div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">NIS *</label>
                        <input
                            :value="siswaForm.nis"
                            @input="siswaForm.nis = digitsOnly($event.target.value, 20)"
                            type="text"
                            inputmode="numeric"
                            placeholder="102421999"
                            class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]"
                        />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#263238] mb-1">Username (Opsional)</label>
                        <input
                            v-model="siswaForm.username"
                            type="text"
                            placeholder="Otomatis mengikuti NIS"
                            class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#263238] mb-1">Nama Lengkap Siswa *</label>
                    <input v-model="siswaForm.nama_lengkap" type="text" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC]" />
                </div>
                <KelasJurusanFields
                    v-model:kelas="siswaForm.kelas_siswa"
                    v-model:jurusan-id="siswaForm.id_jurusan"
                    :jurusans="jurusans"
                    :show-jurusan-select="true"
                />
                <div class="pt-2 border-t border-[#EEF2F5]">
                    <p class="text-[11px] font-semibold text-[#607D8B] mb-2">Penempatan PKL Langsung (Opsional — kosongkan jika lewat Pra-PKL)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <select v-model="siswaForm.id_perusahaan" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white text-[12px]">
                            <option value="">-- Pilih Perusahaan --</option>
                            <option v-for="c in companies" :key="c.id_perusahaan" :value="c.id_perusahaan">{{ c.nama_perusahaan }}</option>
                        </select>
                        <select v-model="siswaForm.id_guru" class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white text-[12px]">
                            <option value="">-- Pilih Pembimbing --</option>
                            <option v-for="g in activeGurus" :key="g.id_guru" :value="g.id_guru">{{ g.nama_guru }}</option>
                        </select>
                    </div>
                </div>
            </div>
            <template #footer>
                <button type="button" @click="createSiswaOpen = false" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold text-[#455A64]">Batal</button>
                <button type="button" :disabled="saving" @click="submitSiswa" class="px-4 py-2 rounded-[8px] bg-[#0277BD] text-white text-[12px] font-semibold disabled:opacity-50">
                    {{ saving ? "Menyimpan..." : "Simpan Akun Siswa" }}
                </button>
            </template>
        </GuruModal>
    </section>
</template>
