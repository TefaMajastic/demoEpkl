<script setup>
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import { isWorkHoursOrderValid } from "@/Utils/inputSanitizers";

defineProps({
    mentor: { type: Object, required: true },
    stats: { type: Object, required: true },
    pendingSchedules: { type: Array, default: () => [] },
    pendingGps: { type: Object, default: null },
    students: { type: Array, default: () => [] },
});

const processing = ref(false);
const editScheduleTarget = ref(null);
const scheduleDays = ref([1, 2, 3, 4, 5]);
const scheduleJamMasuk = ref("");
const scheduleJamPulang = ref("");
const scheduleError = ref("");

const dayChoices = [
    { id: 1, short: "Sen" },
    { id: 2, short: "Sel" },
    { id: 3, short: "Rab" },
    { id: 4, short: "Kam" },
    { id: 5, short: "Jum" },
    { id: 6, short: "Sab" },
    { id: 7, short: "Min" },
];

const quickConfirmSchedule = (item) => {
    router.post(
        `/dudi/jadwal/${item.id_pkl}/konfirmasi`,
        {},
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
        },
    );
};

const openEditSchedule = (item) => {
    editScheduleTarget.value = item;
    scheduleDays.value = [...(item.work_days || [1, 2, 3, 4, 5])];
    scheduleJamMasuk.value = item.jam_masuk || "";
    scheduleJamPulang.value = item.jam_pulang || "";
    scheduleError.value = "";
};

const toggleDay = (id) => {
    if (scheduleDays.value.includes(id)) {
        if (scheduleDays.value.length <= 1) return;
        scheduleDays.value = scheduleDays.value.filter((d) => d !== id);
    } else {
        scheduleDays.value = [...scheduleDays.value, id].sort((a, b) => a - b);
    }
};

const saveEditedSchedule = () => {
    if (!editScheduleTarget.value) return;
    scheduleError.value = "";
    if (!isWorkHoursOrderValid(scheduleJamMasuk.value, scheduleJamPulang.value)) {
        scheduleError.value = "Jam pulang harus lebih akhir daripada jam masuk.";
        return;
    }
    router.post(
        `/dudi/jadwal/${editScheduleTarget.value.id_pkl}/konfirmasi`,
        {
            hari_kerja: scheduleDays.value,
            jam_masuk: scheduleJamMasuk.value || null,
            jam_pulang: scheduleJamPulang.value || null,
        },
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
            onSuccess: () => { editScheduleTarget.value = null; },
            onError: (errors) => {
                scheduleError.value = Object.values(errors)[0] || "Gagal menyimpan jadwal kerja.";
            },
        },
    );
};

const decideGps = (keputusan) => {
    router.post(
        "/dudi/gps/konfirmasi",
        { keputusan },
        {
            preserveScroll: true,
            onStart: () => { processing.value = true; },
            onFinish: () => { processing.value = false; },
        },
    );
};
</script>

<template>
    <DudiLayout
        title="Beranda Pembimbing DUDI"
        :description="`${mentor.perusahaan} • Ringkasan tugas cepat paraf jurnal, penilaian, dan konfirmasi siswa magang.`"
        breadcrumb="Beranda"
        active-nav="dashboard"
    >
        <!-- KPI Cards -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rounded-[12px] bg-white border border-[#E0E7ED] p-4 sm:p-5">
                <p class="text-[12px] text-[#607D8B] font-medium">Siswa Magang</p>
                <p class="text-[28px] font-bold text-[#263238] mt-1">{{ stats.totalSiswa }}</p>
            </div>
            <Link href="/dudi/jurnal" class="rounded-[12px] bg-white border border-[#E0E7ED] hover:border-[#039BE5] p-4 sm:p-5 transition">
                <p class="text-[12px] text-[#607D8B] font-medium">Jurnal Belum Diparaf</p>
                <p class="text-[28px] font-bold mt-1" :class="stats.pendingJurnal > 0 ? 'text-[#D97706]' : 'text-[#16A34A]'">
                    {{ stats.pendingJurnal }}
                </p>
            </Link>
            <Link href="/dudi/penilaian" class="rounded-[12px] bg-white border border-[#E0E7ED] hover:border-[#039BE5] p-4 sm:p-5 transition">
                <p class="text-[12px] text-[#607D8B] font-medium">Penilaian Selesai</p>
                <p class="text-[28px] font-bold text-[#0277BD] mt-1">
                    {{ stats.gradedSiswa }}<span class="text-[15px] text-[#90A4AE] font-medium">/{{ stats.totalSiswa }}</span>
                </p>
            </Link>
            <Link href="/dudi/profil" class="rounded-[12px] bg-white border border-[#E0E7ED] hover:border-[#039BE5] p-4 sm:p-5 transition">
                <p class="text-[12px] text-[#607D8B] font-medium">Paraf Tersimpan</p>
                <p class="text-[15px] font-bold mt-2.5" :class="mentor.has_saved_signature ? 'text-[#16A34A]' : 'text-[#D97706]'">
                    {{ mentor.has_saved_signature ? "Siap 1-Klik" : "Belum Diatur" }}
                </p>
            </Link>
        </section>

        <!-- Aksi Cepat Prioritas -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Link
                href="/dudi/jurnal"
                class="rounded-[12px] bg-[#E1F5FE] border border-[#BAE6FD] p-5 flex items-center justify-between gap-4 hover:bg-[#D0EEFC] transition"
            >
                <div>
                    <p class="text-[15px] font-bold text-[#01579B]">Paraf Jurnal Harian</p>
                    <p class="text-[12px] text-[#0277BD] mt-0.5">
                        {{ stats.pendingJurnal > 0 ? `${stats.pendingJurnal} jurnal menunggu — bisa paraf massal sekaligus.` : "Semua jurnal siswa sudah diparaf." }}
                    </p>
                </div>
                <GuruIcon name="chevron-right" :size="20" class="text-[#0277BD]" />
            </Link>

            <Link
                href="/dudi/penilaian"
                class="rounded-[12px] bg-[#ECFDF5] border border-[#A7F3D0] p-5 flex items-center justify-between gap-4 hover:bg-[#D1FAE5] transition"
            >
                <div>
                    <p class="text-[15px] font-bold text-[#065F46]">Input Nilai Industri (80%)</p>
                    <p class="text-[12px] text-[#047857] mt-0.5">
                        {{ stats.ungradedSiswa > 0 ? `${stats.ungradedSiswa} siswa belum lengkap nilai Sikap & Keterampilan.` : "Semua siswa sudah dinilai lengkap." }}
                    </p>
                </div>
                <GuruIcon name="chevron-right" :size="20" class="text-[#047857]" />
            </Link>
        </section>

        <!-- Konfirmasi Usulan GPS (jika ada) -->
        <section v-if="pendingGps" class="rounded-[12px] bg-[#FFFBEB] border border-[#FDE68A] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-[13px]">
                <p class="font-bold text-[#92400E]">Konfirmasi Titik Lokasi GPS Perusahaan</p>
                <p class="text-[#B45309] text-[12px] mt-0.5">
                    Diajukan oleh <strong>{{ pendingGps.nama_pengusul }}</strong> • Koordinat:
                    <span class="font-mono">{{ pendingGps.latitude }}, {{ pendingGps.longitude }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a :href="pendingGps.google_maps_url" target="_blank" rel="noopener noreferrer" class="px-3 py-2 rounded-[8px] border border-[#0277BD] bg-white text-[#0277BD] text-[12px] font-semibold">
                    Cek Maps
                </a>
                <button type="button" :disabled="processing" @click="decideGps('approved')" class="px-3.5 py-2 rounded-[8px] bg-[#16A34A] text-white text-[12px] font-semibold">
                    Konfirmasi Benar
                </button>
                <button type="button" :disabled="processing" @click="decideGps('rejected')" class="px-3 py-2 rounded-[8px] border border-[#FECACA] bg-white text-[#C62828] text-[12px] font-semibold">
                    Tolak
                </button>
            </div>
        </section>

        <!-- Konfirmasi Jadwal Hari Kerja Siswa (jika ada yang belum dikonfirmasi DUDI) -->
        <section v-if="pendingSchedules.length > 0" class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-3">
            <div>
                <h2 class="text-[15px] font-semibold text-[#263238]">Konfirmasi Jadwal Hari Kerja Siswa</h2>
                <p class="text-[12px] text-[#607D8B]">Pastikan hari masuk kerja yang dicatat siswa sesuai dengan jadwal perusahaan Anda.</p>
            </div>
            <div class="divide-y divide-[#EEF2F5]">
                <div v-for="item in pendingSchedules" :key="item.id_pkl" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-[13px]">
                        <p class="font-semibold text-[#263238]">{{ item.nama_siswa }} <span class="text-[11px] font-normal text-[#607D8B]">({{ item.kelas }})</span></p>
                        <p class="text-[12px] text-[#0277BD] mt-0.5">
                            Jadwal: <strong>{{ item.work_days_label }}</strong>
                            <template v-if="item.jam_masuk && item.jam_pulang"> • {{ item.jam_masuk }}–{{ item.jam_pulang }}</template>
                        </p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" :disabled="processing" @click="quickConfirmSchedule(item)" class="px-3.5 py-1.5 rounded-[8px] bg-[#16A34A] text-white text-[12px] font-semibold">
                            Sesuai
                        </button>
                        <button type="button" @click="openEditSchedule(item)" class="px-3 py-1.5 rounded-[8px] border border-[#CFD8DC] text-[#263238] text-[12px] font-semibold">
                            Koreksi Hari
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Daftar Siswa Magang -->
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <h2 class="text-[15px] font-semibold text-[#263238]">Daftar Siswa PKL di {{ mentor.perusahaan }}</h2>
            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse text-[13px]">
                    <thead class="bg-[#005272] text-white text-[12px]">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3 text-center">Sikap (50%)</th>
                            <th class="px-4 py-3 text-center">Keterampilan (20%)</th>
                            <th class="px-4 py-3 text-center">Ket. Baru (10%)</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5]">
                        <tr v-if="students.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-[#607D8B]">Belum ada siswa aktif pada perusahaan ini.</td>
                        </tr>
                        <tr v-for="s in students" :key="s.id_pkl" class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-[#263238]">{{ s.nama_siswa }}</p>
                                <p class="text-[11px] text-[#607D8B]">{{ s.nis }} • {{ s.kelas }}</p>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ s.sikap ?? "—" }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ s.keterampilan ?? "—" }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ s.keterampilan_baru ?? "—" }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="`/dudi/penilaian/${s.id_pkl}`"
                                    class="inline-flex items-center px-3 py-1.5 rounded-[7px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold"
                                >
                                    {{ s.dudi_complete ? "Lihat / Edit Nilai" : "Beri Nilai" }}
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <GuruModal
            :show="Boolean(editScheduleTarget)"
            title="Koreksi Jadwal Hari Kerja Siswa"
            :subtitle="editScheduleTarget ? editScheduleTarget.nama_siswa : ''"
            max-width-class="max-w-md"
            @close="editScheduleTarget = null"
        >
            <div class="flex flex-col gap-3 text-[12px]">
                <div v-if="scheduleError" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-[#B91C1C]">
                    {{ scheduleError }}
                </div>
                <div class="grid grid-cols-7 gap-1.5">
                    <button
                        v-for="d in dayChoices"
                        :key="d.id"
                        type="button"
                        @click="toggleDay(d.id)"
                        class="py-2 rounded-[7px] font-semibold border transition"
                        :class="scheduleDays.includes(d.id) ? 'bg-[#0277BD] text-white border-[#0277BD]' : 'bg-white text-[#607D8B] border-[#CFD8DC]'"
                    >
                        {{ d.short }}
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-[#607D8B] mb-1">Jam Masuk</label>
                        <input v-model="scheduleJamMasuk" type="time" class="w-full h-9 px-2.5 rounded-[7px] border border-[#CFD8DC]" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-[#607D8B] mb-1">Jam Pulang</label>
                        <input v-model="scheduleJamPulang" type="time" class="w-full h-9 px-2.5 rounded-[7px] border border-[#CFD8DC]" />
                    </div>
                </div>
            </div>
            <template #footer>
                <button type="button" @click="editScheduleTarget = null" class="px-4 py-2 rounded-[8px] border border-[#CFD8DC] text-[12px] font-semibold">Batal</button>
                <button type="button" :disabled="processing" @click="saveEditedSchedule" class="px-4 py-2 rounded-[8px] bg-[#16A34A] text-white text-[12px] font-semibold">Simpan &amp; Konfirmasi</button>
            </template>
        </GuruModal>
    </DudiLayout>
</template>
