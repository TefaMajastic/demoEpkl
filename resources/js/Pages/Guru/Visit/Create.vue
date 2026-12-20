<script setup>
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

const props = defineProps({
    guruName: {
        type: String,
        default: null,
    },
    serverDate: {
        type: String,
        default: "02 Desember 2026",
    },
    serverShortDate: {
        type: String,
        default: "02 Des 2026",
    },
    companyOptions: {
        type: Array,
        default: null,
    },
});

const isLiveMode = computed(() => props.companyOptions !== null);
const displayGuruName = computed(
    () => props.guruName ?? guruPrototypeState.profile.nama_guru,
);

const resolvedCompanyOptions = computed(() => {
    if (isLiveMode.value) {
        return props.companyOptions;
    }

    const map = new Map();
    guruPrototypeState.students.forEach((s) => {
        if (s.perusahaan && s.perusahaan !== "Belum ditetapkan") {
            if (!map.has(s.perusahaan)) map.set(s.perusahaan, []);
            map.get(s.perusahaan).push(s);
        }
    });

    return Array.from(map.entries()).map(([name, students], idx) => ({
        id_perusahaan: idx + 1,
        name,
        alamat: students[0]?.alamatPerusahaan ?? "-",
        visited_today: guruPrototypeState.visitList.some(
            (v) =>
                v.perusahaan === name &&
                v.tanggal === props.serverShortDate,
        ),
        students,
    }));
});

const pickInitialCompanyId = () => {
    if (isLiveMode.value) {
        const firstUnvisited = resolvedCompanyOptions.value.find(
            (c) => !c.visited_today,
        );
        return (
            firstUnvisited?.id_perusahaan ??
            resolvedCompanyOptions.value[0]?.id_perusahaan ??
            null
        );
    }

    return (
        resolvedCompanyOptions.value[2]?.id_perusahaan ??
        resolvedCompanyOptions.value[0]?.id_perusahaan ??
        null
    );
};

const selectedCompanyId = ref(pickInitialCompanyId());
const catatan = ref(
    isLiveMode.value
        ? ""
        : "Siswa menunjukkan peningkatan keterampilan troubleshooting. Perlu melengkapi dokumentasi kegiatan dan menyelesaikan revisi laporan sebelum evaluasi akhir.",
);
const parafConfirmed = ref(false);
const confirmOpen = ref(false);
const submitting = ref(false);
const validationError = ref("");

const selectedCompanyObj = computed(() =>
    resolvedCompanyOptions.value.find(
        (c) => Number(c.id_perusahaan) === Number(selectedCompanyId.value),
    ),
);

const selectedCompany = computed(() => selectedCompanyObj.value?.name ?? "");

const studentsAtCompany = computed(
    () => selectedCompanyObj.value?.students ?? [],
);

const hasVisitTodayForCompany = computed(() =>
    Boolean(selectedCompanyObj.value?.visited_today),
);

const tryOpenConfirm = () => {
    validationError.value = "";
    if (!selectedCompanyObj.value) {
        validationError.value =
            "Pilih perusahaan tujuan kunjungan terlebih dahulu.";
        return;
    }
    if (hasVisitTodayForCompany.value) {
        validationError.value = `Kunjungan untuk mitra ini pada hari ini (${props.serverDate}) sudah pernah dicatatkan.`;
        return;
    }
    const cleanedCatatan = catatan.value.trim();
    if (!cleanedCatatan) {
        validationError.value = "Catatan monitoring wajib diisi.";
        return;
    }
    if (cleanedCatatan.length < 10) {
        validationError.value = "Catatan monitoring minimal 10 karakter.";
        return;
    }
    if (!parafConfirmed.value) {
        validationError.value =
            "Centang konfirmasi paraf akun Guru Pembimbing sebelum menyimpan.";
        return;
    }
    confirmOpen.value = true;
};

const submitVisit = () => {
    if (isLiveMode.value) {
        router.post(
            "/guru/visit",
            {
                id_perusahaan: Number(selectedCompanyId.value),
                catatan: catatan.value.trim(),
                paraf_confirmed: parafConfirmed.value,
            },
            {
                preserveScroll: true,
                onStart: () => {
                    submitting.value = true;
                },
                onFinish: () => {
                    submitting.value = false;
                    confirmOpen.value = false;
                },
                onError: (errors) => {
                    validationError.value =
                        errors.id_perusahaan ||
                        errors.catatan ||
                        errors.paraf_confirmed ||
                        "Gagal menyimpan catatan monitoring visit.";
                },
            },
        );
        return;
    }

    const newId =
        Math.max(0, ...guruPrototypeState.visitList.map((v) => v.id)) + 1;
    const studentListText = studentsAtCompany.value
        .map((s) => s.nama)
        .join(", ");
    const primaryStudent = studentsAtCompany.value[0]
        ? `${studentsAtCompany.value[0].nama} • ${studentsAtCompany.value[0].nis}`
        : "Semua siswa di lokasi";
    const text = catatan.value.trim();

    guruPrototypeState.visitList.unshift({
        id: newId,
        tanggal: props.serverShortDate,
        tanggalLengkap: props.serverDate,
        perusahaan: selectedCompany.value,
        siswaDisplay: studentListText || "—",
        siswaPrimary: primaryStudent,
        catatanSingkat: text.length > 68 ? `${text.slice(0, 68)}…` : text,
        catatanLengkap: text,
        parafGuru: "Tersimpan",
        parafDetail: `${displayGuruName.value} • tersimpan ${props.serverShortDate}, 10.25`,
        guru: displayGuruName.value,
    });

    confirmOpen.value = false;
    router.visit(`/guru/visit/${newId}?saved=1`);
};
</script>

<template>
    <GuruLayout
        title="Input Monitoring Visit"
        description="Catat kunjungan lapangan dan perkembangan siswa di industri."
        breadcrumb="Input Monitoring Visit"
        active-nav="visit"
    >
        <div>
            <Link
                href="/guru/visit"
                class="inline-flex items-center px-3.5 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
            >
                ← Kembali ke monitoring
            </Link>
        </div>

        <GuruInfoBanner>
            Tanggal visit diisi otomatis dari server:
            <strong>{{ serverDate }}</strong
            >. Tanggal dan catatan kunjungan yang telah tersimpan tidak dapat
            diubah atau dihapus.
        </GuruInfoBanner>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start">
            <!-- Form Kunjungan Lapangan -->
            <form
                @submit.prevent="tryOpenConfirm"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-[18px]"
            >
                <div>
                    <h2 class="text-[17px] font-semibold text-[#263238]">
                        Form kunjungan lapangan
                    </h2>
                    <p class="text-[12px] text-[#607D8B] mt-0.5">
                        Lengkapi hasil kunjungan fisik ke perusahaan.
                    </p>
                </div>

                <!-- Error box -->
                <div
                    v-if="validationError"
                    class="rounded-[8px] bg-[#FDEEEE] text-[#D32F2F] px-4 py-3 text-[12px] font-medium"
                >
                    {{ validationError }}
                </div>

                <!-- Guru Pembimbing (Locked) -->
                <div class="flex flex-col gap-2">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Guru Pembimbing
                    </label>
                    <input
                        type="text"
                        :value="displayGuruName"
                        disabled
                        class="w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#607D8B]"
                    />
                </div>

                <!-- Nama perusahaan * -->
                <div class="flex flex-col gap-2">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Nama perusahaan <span class="text-[#D32F2F]">*</span>
                    </label>
                    <select
                        v-model="selectedCompanyId"
                        :disabled="resolvedCompanyOptions.length === 0"
                        class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#263238] focus:ring-[#039BE5] focus:border-[#039BE5] disabled:bg-[#F5F8FA]"
                    >
                        <option
                            v-if="resolvedCompanyOptions.length === 0"
                            :value="null"
                        >
                            Belum ada perusahaan bimbingan yang ditugaskan
                        </option>
                        <option
                            v-for="comp in resolvedCompanyOptions"
                            :key="comp.id_perusahaan"
                            :value="comp.id_perusahaan"
                        >
                            {{ comp.name }} ({{ comp.students.length }} siswa){{
                                comp.visited_today ? " • sudah visit hari ini" : ""
                            }}
                        </option>
                    </select>
                    <p
                        v-if="hasVisitTodayForCompany"
                        class="text-[11px] text-[#D32F2F]"
                    >
                        Catatan untuk perusahaan ini pada tanggal
                        {{ serverShortDate }} sudah tercatat.
                    </p>
                </div>

                <!-- Daftar siswa di perusahaan terpilih (informasional sesuai skema visit) -->
                <div class="flex flex-col gap-2">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Siswa bimbingan di perusahaan ini
                    </label>
                    <div
                        class="rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] p-3 flex flex-wrap gap-2"
                    >
                        <span
                            v-for="st in studentsAtCompany"
                            :key="st.id"
                            class="inline-flex items-center px-2.5 py-1 rounded-[5px] bg-white border border-[#E0E7ED] text-[11px] text-[#263238]"
                        >
                            {{ st.nama }} • {{ st.nis }}
                        </span>
                        <span
                            v-if="studentsAtCompany.length === 0"
                            class="text-[11px] text-[#607D8B]"
                        >
                            Tidak ada siswa aktif di perusahaan ini.
                        </span>
                    </div>
                    <p class="text-[10px] text-[#607D8B]">
                        Kunjungan dicatat per perusahaan (mencakup seluruh siswa
                        bimbingan Anda yang ditempatkan di lokasi tersebut).
                    </p>
                </div>

                <!-- Tanggal visit • otomatis & terkunci -->
                <div class="flex flex-col gap-2">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Tanggal visit • otomatis & terkunci
                    </label>
                    <div
                        class="flex items-center justify-between w-full rounded-[7px] bg-[#F5F8FA] border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#607D8B]"
                    >
                        <span>{{ serverDate }}</span>
                        <GuruIcon name="lock" :size="15" class="text-[#607D8B]" />
                    </div>
                </div>

                <!-- Catatan monitoring * -->
                <div class="flex flex-col gap-2">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Catatan monitoring <span class="text-[#D32F2F]">*</span>
                    </label>
                    <textarea
                        v-model="catatan"
                        rows="4"
                        placeholder="Tuliskan hasil evaluasi lapangan selama kunjungan..."
                        class="w-full rounded-[7px] bg-white border border-[#E0E7ED] px-3.5 py-2.5 text-[12px] text-[#263238] leading-relaxed focus:ring-[#039BE5] focus:border-[#039BE5]"
                    />
                </div>

                <!-- Paraf Guru * -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-[12px] font-medium text-[#263238]">
                        Paraf Guru <span class="text-[#D32F2F]">*</span>
                    </label>
                    <label
                        class="flex items-center gap-3 rounded-[7px] border border-[#E0E7ED] bg-white px-3.5 py-3 cursor-pointer hover:bg-[#F5F8FA] transition"
                    >
                        <input
                            v-model="parafConfirmed"
                            type="checkbox"
                            class="rounded border-[#E0E7ED] text-[#039BE5] focus:ring-[#039BE5]"
                        />
                        <span class="text-[12px] text-[#263238]">
                            {{ displayGuruName }} •
                            konfirmasi paraf akun
                        </span>
                    </label>
                    <p class="text-[10px] text-[#607D8B]">
                        Paraf disimpan bersama identitas akun dan waktu
                        kunjungan.
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <Link
                        href="/guru/visit"
                        class="px-4 py-2.5 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA] transition"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="
                            submitting || resolvedCompanyOptions.length === 0
                        "
                        class="px-5 py-2.5 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition disabled:opacity-60"
                    >
                        Simpan kunjungan
                    </button>
                </div>
            </form>

            <!-- Panduan visit sidebar -->
            <div class="flex flex-col gap-[18px]">
                <section
                    class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-3"
                >
                    <h3 class="text-[16px] font-semibold text-[#263238]">
                        Sebelum menyimpan
                    </h3>
                    <ol
                        class="text-[12px] text-[#607D8B] leading-[1.65] space-y-3 list-decimal pl-4"
                    >
                        <li>
                            Pastikan perusahaan dan daftar siswa sesuai penugasan.
                        </li>
                        <li>
                            Catat evaluasi berdasarkan kunjungan lapangan.
                        </li>
                        <li>Periksa tanggal dan konfirmasi paraf akun Anda.</li>
                        <li>
                            Satu perusahaan hanya boleh memiliki satu visit pada
                            tanggal yang sama.
                        </li>
                    </ol>
                </section>

                <GuruInfoBanner>
                    Catatan monitoring dapat dilihat oleh siswa di perusahaan
                    terkait dalam mode baca-saja.
                </GuruInfoBanner>
            </div>
        </div>

        <!-- Modal Konfirmasi Visit (OPEN:Konfirmasi visit) -->
        <GuruModal
            :show="confirmOpen"
            title="Konfirmasi Simpan Kunjungan"
            subtitle="Pastikan catatan monitoring visit sudah akurat."
            max-width-class="max-w-md"
            @close="confirmOpen = false"
        >
            <div class="space-y-3 text-[12px]">
                <div class="rounded-[8px] bg-[#F5F8FA] p-3.5 space-y-1.5">
                    <p class="text-[#607D8B]">Perusahaan</p>
                    <p class="font-semibold text-[#263238]">
                        {{ selectedCompany }}
                    </p>
                    <p class="text-[#607D8B] pt-1">Tanggal Visit (Terkunci)</p>
                    <p class="font-medium text-[#263238]">{{ serverDate }}</p>
                </div>
                <p class="text-[#607D8B] leading-relaxed">
                    Setelah disimpan, tanggal dan catatan monitoring visit tidak
                    dapat diubah atau dihapus kembali.
                </p>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="confirmOpen = false"
                    class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA]"
                >
                    Periksa lagi
                </button>
                <button
                    type="button"
                    :disabled="submitting"
                    @click="submitVisit"
                    class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] disabled:opacity-60"
                >
                    {{ submitting ? "Menyimpan..." : "Ya, Simpan Kunjungan" }}
                </button>
            </template>
        </GuruModal>
    </GuruLayout>
</template>
