<script setup>
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GuruLayout from "@/Layouts/GuruLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";
import GuruPagination from "@/Components/Guru/GuruPagination.vue";

const props = defineProps({
    students: {
        type: Array,
        default: null,
    },
    initialStatus: {
        type: String,
        default: "",
    },
    periodeOptions: {
        type: Array,
        default: () => [],
    },
    selectedPeriodeId: {
        type: Number,
        default: null,
    },
    isKaprodi: {
        type: Boolean,
        default: false,
    },
});

const searchQuery = ref("");
const selectedCompany = ref("");
const selectedStatus = ref(props.initialStatus || "");
const currentPage = ref(1);
const perPage = 6;

const sourceStudents = computed(() => props.students ?? []);

const companyOptions = computed(() => {
    const names = Array.from(
        new Set(
            sourceStudents.value
                .map((s) => s.perusahaan)
                .filter((p) => p && p !== "Belum ditetapkan"),
        ),
    );
    return names.sort();
});

const statusOptions = computed(() => [
    "Sedang PKL",
    "Menunggu Penilaian",
    "Selesai",
    "Tidak Lulus",
]);

const onPeriodeChange = (event) => {
    const val = event.target.value;
    router.get(
        "/guru/siswa",
        val ? { periode: Number(val), status: selectedStatus.value || undefined } : { status: selectedStatus.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
};

const filteredStudents = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return sourceStudents.value.filter((s) => {
        const matchQuery =
            !q ||
            s.nama.toLowerCase().includes(q) ||
            String(s.nis).toLowerCase().includes(q);
        const matchCompany =
            !selectedCompany.value || s.perusahaan === selectedCompany.value;
        const matchStatus =
            !selectedStatus.value || s.status === selectedStatus.value;
        return matchQuery && matchCompany && matchStatus;
    });
});

watch([searchQuery, selectedCompany, selectedStatus], () => {
    currentPage.value = 1;
});

const pagedStudents = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredStudents.value.slice(start, start + perPage);
});

const resetFilters = () => {
    searchQuery.value = "";
    selectedCompany.value = "";
    selectedStatus.value = "";
};
</script>

<template>
    <GuruLayout
        :title="props.isKaprodi ? 'Data Siswa Jurusan' : 'Data Siswa Bimbingan'"
        :description="props.isKaprodi ? 'Pantau seluruh siswa pada program keahlian Anda.' : 'Kelola dan pantau siswa yang menjadi tanggung jawab Anda.'"
        :breadcrumb="props.isKaprodi ? 'Data Siswa Jurusan' : 'Data Siswa Bimbingan'"
        active-nav="siswa"
    >
        <!-- Info akses bimbingan -->
        <GuruInfoBanner>
            {{
                props.isKaprodi
                    ? `Anda memantau ${sourceStudents.length} siswa pada jurusan Anda (keputusan izin, nilai, dan visit tetap dipegang Guru Pembimbing masing-masing).`
                    : `Anda hanya dapat melihat ${sourceStudents.length} siswa yang ditugaskan dalam bimbingan Anda. Penempatan dan penugasan siswa dikelola oleh sekolah.`
            }}
        </GuruInfoBanner>

        <!-- Pencarian dan filter -->
        <div class="flex flex-wrap items-center gap-2.5">
            <div
                class="relative flex items-center bg-white border border-[#E0E7ED] rounded-[7px] px-3 py-2 min-w-[230px] flex-1 sm:flex-initial"
            >
                <GuruIcon
                    name="search"
                    :size="15"
                    class="text-[#0277BD] mr-2 shrink-0"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nama atau NIS…"
                    class="w-full border-0 p-0 text-[12px] text-[#263238] placeholder-[#0277BD]/70 focus:ring-0 bg-transparent"
                />
            </div>

            <select
                v-model="selectedCompany"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Semua perusahaan</option>
                <option v-for="c in companyOptions" :key="c" :value="c">
                    {{ c }}
                </option>
            </select>

            <select
                v-model="selectedStatus"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Semua status PKL</option>
                <option v-for="st in statusOptions" :key="st" :value="st">
                    {{ st }}
                </option>
            </select>

            <select
                v-if="props.periodeOptions?.length > 0"
                :value="props.selectedPeriodeId ?? ''"
                @change="onPeriodeChange"
                class="rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] pl-3 pr-8 py-2 focus:ring-[#039BE5] focus:border-[#039BE5]"
            >
                <option value="">Periode Aktif &amp; Belum Selesai</option>
                <option
                    v-for="p in props.periodeOptions"
                    :key="p.id_periode"
                    :value="p.id_periode"
                >
                    {{ p.label }}
                </option>
            </select>
        </div>

        <!-- Tabel Daftar siswa bimbingan -->
        <section
            class="rounded-[12px] bg-white border border-[#E0E7ED] p-[22px] flex flex-col gap-4"
        >
            <h2 class="text-[16px] font-semibold text-[#263238]">
                Daftar siswa bimbingan
            </h2>

            <div v-if="filteredStudents.length === 0" class="py-10 text-center">
                <p class="text-[15px] font-semibold text-[#263238]">
                    Tidak ada siswa yang ditemukan
                </p>
                <p class="text-[12px] text-[#607D8B] mt-1">
                    Coba gunakan nama atau NIS lain, atau hapus filter yang
                    sedang digunakan.
                </p>
                <button
                    type="button"
                    @click="resetFilters"
                    class="mt-4 px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                >
                    Reset Pencarian
                </button>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[880px]">
                    <thead>
                        <tr class="bg-[#F5F8FA] text-[11px] font-medium text-[#607D8B]">
                            <th class="py-2.5 px-3 rounded-l-[6px] w-[48px]">
                                No.
                            </th>
                            <th class="py-2.5 px-3 w-[210px]">Nama / NIS</th>
                            <th class="py-2.5 px-3 w-[95px]">Program</th>
                            <th class="py-2.5 px-3 w-[235px]">
                                Perusahaan / DUDI
                            </th>
                            <th class="py-2.5 px-3 w-[150px]">Periode PKL</th>
                            <th class="py-2.5 px-3 w-[125px]">Status</th>
                            <th class="py-2.5 px-3 rounded-r-[6px] w-[120px]">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E0E7ED] text-[12px]">
                        <tr
                            v-for="(student, idx) in pagedStudents"
                            :key="student.id"
                            class="hover:bg-[#F5F8FA]/60 transition"
                        >
                            <td class="py-3 px-3 text-[#263238]">
                                {{ (currentPage - 1) * perPage + idx + 1 }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2.5">
                                    <GuruAvatar
                                        :name="student.nama"
                                        size-class="w-7 h-7 text-[10px]"
                                    />
                                    <div class="leading-tight">
                                        <p class="font-medium text-[#263238]">
                                            {{ student.nama }}
                                        </p>
                                        <p class="text-[11px] text-[#607D8B]">
                                            {{ student.nis }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-[#263238]">
                                {{ student.program }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="leading-snug">
                                    <p class="text-[#263238]">
                                        {{ student.perusahaan }}
                                    </p>
                                    <p
                                        v-if="
                                            !student.isOwnerGuru &&
                                            student.namaGuruPembimbing
                                        "
                                        class="text-[11px] text-[#0277BD]"
                                    >
                                        Pembimbing: {{ student.namaGuruPembimbing }}
                                    </p>
                                    <p
                                        v-else-if="
                                            student.perusahaan !==
                                            'Belum ditetapkan'
                                        "
                                        class="text-[11px] text-[#607D8B]"
                                    >
                                        {{ student.pembimbingDudi }}
                                    </p>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-[#263238] leading-snug">
                                <p>{{ student.periodeMulai }}</p>
                                <p class="text-[#607D8B]">
                                    {{ student.periodeSelesai }}
                                </p>
                            </td>
                            <td class="py-3 px-3">
                                <GuruBadge :status="student.status" />
                            </td>
                            <td class="py-3 px-3">
                                <Link
                                    :href="`/guru/siswa/${student.id}`"
                                    class="inline-flex items-center px-3 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[11px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition whitespace-nowrap"
                                >
                                    Detail siswa
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <GuruPagination
                v-if="filteredStudents.length > 0"
                v-model:current-page="currentPage"
                :total-items="filteredStudents.length"
                :per-page="perPage"
                item-label="siswa"
            />
        </section>
    </GuruLayout>
</template>
