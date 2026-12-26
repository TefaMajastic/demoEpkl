<script setup>
import { Link } from "@inertiajs/vue3";
import DudiLayout from "@/Layouts/DudiLayout.vue";
import GuruBadge from "@/Components/Guru/GuruBadge.vue";

defineProps({
    students: { type: Array, default: () => [] },
});
</script>

<template>
    <DudiLayout
        title="Penilaian Industri (80%)"
        description="Input nilai Sikap (50%), Keterampilan Teknis (20%), dan Keterampilan Baru (10%) per siswa."
        breadcrumb="Penilaian"
        active-nav="penilaian"
    >
        <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col gap-4">
            <div class="overflow-x-auto rounded-[10px] border border-[#E0E7ED]">
                <table class="min-w-full text-left border-collapse text-[13px]">
                    <thead class="bg-[#005272] text-white text-[12px]">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3 text-center">Sikap (50%)</th>
                            <th class="px-4 py-3 text-center">Keterampilan (20%)</th>
                            <th class="px-4 py-3 text-center">Ket. Baru (10%)</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F5]">
                        <tr v-if="students.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-[#607D8B]">Belum ada siswa PKL aktif.</td>
                        </tr>
                        <tr v-for="s in students" :key="s.id_pkl" class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-[#263238]">{{ s.nama_siswa }}</p>
                                <p class="text-[11px] text-[#607D8B]">{{ s.nis }} • {{ s.kelas }} ({{ s.jurusan }})</p>
                            </td>
                            <td class="px-4 py-3.5 text-center font-semibold">{{ s.sikap ?? "—" }}</td>
                            <td class="px-4 py-3.5 text-center font-semibold">{{ s.keterampilan ?? "—" }}</td>
                            <td class="px-4 py-3.5 text-center font-semibold">{{ s.keterampilan_baru ?? "—" }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <GuruBadge :status="s.is_locked ? 'Lulus' : s.dudi_complete ? 'Sudah Dinilai' : 'Belum Lengkap'" :tone="s.is_locked ? 'green' : s.dudi_complete ? 'blue' : 'amber'" />
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <Link
                                    :href="`/dudi/penilaian/${s.id_pkl}`"
                                    class="inline-flex items-center px-3.5 py-2 rounded-[8px] text-[12px] font-semibold transition"
                                    :class="s.is_locked ? 'border border-[#CFD8DC] text-[#455A64]' : 'bg-[#0277BD] hover:bg-[#01579B] text-white'"
                                >
                                    {{ s.is_locked ? "Lihat Nilai" : s.dudi_complete ? "Edit Nilai" : "Input Nilai" }}
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </DudiLayout>
</template>
