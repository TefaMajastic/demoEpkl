<script setup>
import { computed, ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";

const props = defineProps({
    guruProfile: {
        type: Object,
        default: null,
    },
    studentCount: {
        type: Number,
        default: null,
    },
    canEditProfil: {
        type: Boolean,
        default: true,
    },
});

const bimbinganCount = computed(() => props.studentCount ?? 0);

const page = usePage();

const profileData = computed(() => {
    if (props.guruProfile) {
        return {
            nama_guru: props.guruProfile.nama_guru ?? "-",
            nomor_induk_kepegawaian:
                props.guruProfile.nomor_induk_kepegawaian ?? "-",
            jabatan: props.guruProfile.jabatan ?? "Guru Pembimbing",
            jurusan: props.guruProfile.jurusan ?? "-",
            nomor_telepon: props.guruProfile.nomor_telepon ?? "",
            status: props.guruProfile.status ?? "aktif",
        };
    }

    const authGuru = page.props.auth?.user?.guru;
    return {
        nama_guru: authGuru?.nama_guru || page.props.auth?.user?.username || "Guru Pembimbing",
        nomor_induk_kepegawaian: authGuru?.nomor_induk_kepegawaian || "-",
        jabatan: authGuru?.jabatan || "Guru Pembimbing",
        jurusan: authGuru?.jurusan?.nama_jurusan || "-",
        nomor_telepon: authGuru?.nomor_telepon ?? "",
        status: authGuru?.status || "aktif",
    };
});

const phoneInput = ref(profileData.value.nomor_telepon);
const confirmOpen = ref(false);
const saving = ref(false);
const validationError = ref("");
const savedToast = ref("");

watch(
    () => profileData.value.nomor_telepon,
    (val) => {
        phoneInput.value = val ?? "";
    },
);

const trySaveProfile = () => {
    validationError.value = "";
    const cleaned = phoneInput.value.trim();
    if (!cleaned || cleaned.length < 8) {
        validationError.value =
            "Masukkan nomor telepon aktif yang valid (minimal 8 digit).";
        return;
    }
    confirmOpen.value = true;
};

const confirmSaveProfile = () => {
    const cleaned = phoneInput.value.trim();
    if (!props.canEditProfil) return;

    router.patch(
        "/guru/profil",
        { nomor_telepon: cleaned },
        {
            preserveScroll: true,
            onStart: () => {
                saving.value = true;
            },
            onFinish: () => {
                saving.value = false;
                confirmOpen.value = false;
            },
            onSuccess: () => {
                savedToast.value = page.props.flash?.success
                    ? ""
                    : "Perubahan kontak berhasil disimpan.";
            },
            onError: (errors) => {
                validationError.value =
                    errors.nomor_telepon || "Gagal menyimpan nomor telepon.";
            },
        },
    );
};
</script>

<template>
    <GuruLayout
        title="Profil Guru"
        description="Kelola informasi dan pengaturan kontak akun Anda."
        breadcrumb="Profil Guru"
        active-nav="profil"
    >
        <template #banner>
            <GuruToast
                v-if="savedToast"
                type="success"
                :message="savedToast"
                @close="savedToast = ''"
            />
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-6 items-start">
            <!-- Kartu Identitas Guru (Kiri 300px matching Figma EL-5331ce55) -->
            <section
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-3.5"
            >
                <GuruAvatar
                    :name="profileData.nama_guru"
                    size-class="w-[84px] h-[84px] text-2xl"
                />

                <div>
                    <h2 class="text-[18px] font-semibold text-[#263238]">
                        {{ profileData.nama_guru }}
                    </h2>
                    <p class="text-[11px] text-[#607D8B] mt-0.5">
                        Guru Pembimbing Sekolah
                    </p>
                </div>

                <div>
                    <GuruBadge
                        :status="
                            String(profileData.status || '').toLowerCase() ===
                            'aktif'
                                ? 'Akun aktif'
                                : 'Akun nonaktif'
                        "
                        :tone="
                            String(profileData.status || '').toLowerCase() ===
                            'aktif'
                                ? 'amber'
                                : 'red'
                        "
                    />
                </div>

                <div class="pt-1 flex flex-col gap-3 text-[12px]">
                    <div>
                        <p class="text-[#607D8B]">NIP / NIK</p>
                        <p class="text-[#263238] font-medium">
                            {{ profileData.nomor_induk_kepegawaian }}
                        </p>
                    </div>

                    <div>
                        <p class="text-[#607D8B]">Jabatan Struktural</p>
                        <p class="text-[#263238] font-medium">
                            {{ profileData.jabatan }}
                        </p>
                    </div>

                    <div>
                        <p class="text-[#607D8B]">Program Keahlian / Jurusan</p>
                        <p class="text-[#263238] font-medium">
                            {{ profileData.jurusan }}
                        </p>
                    </div>

                    <p class="text-[14px] font-medium text-[#0277BD] pt-1">
                        {{ bimbinganCount }} siswa bimbingan
                    </p>
                </div>
            </section>

            <!-- Kartu Informasi Profil (Kanan) -->
            <form
                @submit.prevent="trySaveProfile"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-[18px]"
            >
                <div>
                    <h2 class="text-[16px] font-semibold text-[#263238]">
                        Informasi profil
                    </h2>
                    <p class="text-[11px] text-[#607D8B] mt-0.5">
                        Perbarui nomor kontak aktif Anda agar komunikasi
                        bimbingan dengan siswa dan industri tetap lancar.
                    </p>
                </div>

                <div
                    v-if="validationError"
                    class="rounded-[8px] bg-[#FDEEEE] text-[#D32F2F] px-3.5 py-2.5 text-[12px] font-medium"
                >
                    {{ validationError }}
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-[11px] font-medium text-[#263238]">
                        Nama lengkap
                    </label>
                    <input
                        type="text"
                        :value="profileData.nama_guru"
                        disabled
                        class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-3 text-[12px] text-[#607D8B]"
                    />
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-[11px] font-medium text-[#263238]">
                        NIP / Nomor Induk Kepegawaian
                    </label>
                    <input
                        type="text"
                        :value="profileData.nomor_induk_kepegawaian"
                        disabled
                        class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-3 text-[12px] text-[#607D8B]"
                    />
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-[11px] font-medium text-[#263238]">
                        Jabatan
                    </label>
                    <input
                        type="text"
                        :value="profileData.jabatan"
                        disabled
                        class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3 py-3 text-[12px] text-[#607D8B]"
                    />
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-[11px] font-medium text-[#263238]">
                        Nomor telepon
                    </label>
                    <input
                        v-model="phoneInput"
                        type="tel"
                        :disabled="!props.canEditProfil"
                        placeholder="0812 3456 7890"
                        class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3 py-3 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA] disabled:text-[#607D8B]"
                    />
                </div>

                <GuruInfoBanner>
                    <template v-if="props.canEditProfil">
                        Nama, NIP/NIK, jabatan, dan penugasan siswa mengikuti data
                        sekolah. Hubungi Admin apabila terdapat perubahan data
                        utama.
                    </template>
                    <template v-else>
                        Akun ini tidak terhubung ke data guru pembimbing, sehingga
                        kontak profil hanya bersifat baca-saja.
                    </template>
                </GuruInfoBanner>

                <div v-if="props.canEditProfil">
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[11px] font-medium hover:bg-[#0277BD] transition"
                    >
                        Simpan perubahan
                    </button>
                </div>
            </form>
        </div>

        <GuruModal
            :show="confirmOpen"
            title="Simpan Perubahan Profil?"
            subtitle="Pembaruan kontak Guru Pembimbing"
            max-width-class="max-w-md"
            @close="confirmOpen = false"
        >
            <p class="text-[12px] text-[#263238] leading-relaxed">
                Nomor telepon kontak Anda akan diperbarui menjadi
                <strong>{{ phoneInput.trim() }}</strong
                >. Lanjutkan?
            </p>
            <template #footer>
                <button
                    type="button"
                    @click="confirmOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="saving"
                    @click="confirmSaveProfile"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-60"
                >
                    {{ saving ? "Menyimpan..." : "Ya, Simpan Perubahan" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
