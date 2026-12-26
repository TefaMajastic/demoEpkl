<script setup>
import GuruBadge from "@/Components/Guru/GuruBadge.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";

defineProps({
    izinRows: {
        type: Array,
        required: true,
    },
    pendingIzinCount: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(["openLetter", "openDecision"]);
</script>

<template>
    <GuruInfoBanner>
        Approval dilakukan manual oleh Guru Pembimbing. Jika disetujui,
        izin/sakit menjadi resmi. Jika ditolak, status menjadi Alpa dan
        siswa tetap dapat mengajukan ulang bukti baru pada tanggal tersebut.
    </GuruInfoBanner>

    <section class="rounded-[12px] bg-white border border-[#E0E7ED] p-6 flex flex-col gap-4">
        <div>
            <h2 class="text-[17px] font-semibold text-[#263238]">Pengajuan perlu ditinjau</h2>
            <p class="text-[12px] text-[#607D8B] mt-0.5">
                {{ pendingIzinCount }} pengajuan menunggu keputusan Anda.
            </p>
        </div>

        <div v-if="izinRows.length === 0" class="py-8 text-center text-[12px] text-[#607D8B]">
            Belum ada pengajuan izin atau sakit dari siswa bimbingan Anda.
        </div>

        <div v-else class="flex flex-col gap-4">
            <article
                v-for="req in izinRows"
                :key="req.id"
                class="rounded-[10px] bg-[#F5F8FA] p-[18px] flex flex-col gap-3.5 border border-[#E0E7ED]/60"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-[15px] font-semibold text-[#263238]">{{ req.nama }}</h3>
                        <p class="text-[12px] text-[#607D8B] mt-0.5">
                            {{ req.jenis }} • {{ req.rentang }}
                            <span v-if="req.perusahaan"> • {{ req.perusahaan }}</span>
                            <span v-if="req.canManage === false && req.namaGuruPembimbing">
                                • Pembimbing: {{ req.namaGuruPembimbing }}
                            </span>
                        </p>
                    </div>
                    <GuruBadge :status="req.status" />
                </div>

                <p class="text-[12px] text-[#263238] leading-relaxed">{{ req.alasan }}</p>
                <p class="text-[11px] text-[#607D8B]">Jam datang: — • Jam pulang: —</p>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <button
                        type="button"
                        @click="emit('openLetter', req)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#E1F5FE] transition"
                    >
                        <GuruIcon name="eye" :size="14" />
                        <span>{{ req.suratLabel }}</span>
                    </button>

                    <template v-if="req.status === 'Menunggu approval' && req.canManage !== false">
                        <button
                            type="button"
                            @click="emit('openDecision', req, 'reject')"
                            class="px-3.5 py-2 rounded-[7px] bg-white border border-[#E0E7ED] text-[12px] font-medium text-[#0277BD] hover:bg-[#FDEEEE] hover:text-[#D32F2F] hover:border-[#FDEEEE] transition"
                        >
                            Reject
                        </button>
                        <button
                            type="button"
                            @click="emit('openDecision', req, 'approve')"
                            class="px-4 py-2 rounded-[7px] bg-[#039BE5] text-white text-[12px] font-medium hover:bg-[#0277BD] transition"
                        >
                            Approve
                        </button>
                    </template>
                    <span
                        v-else-if="req.status === 'Menunggu approval' && req.canManage === false"
                        class="text-[11px] font-medium text-[#607D8B]"
                    >
                        Keputusan oleh Guru Pembimbing (Baca-saja)
                    </span>
                </div>
            </article>
        </div>
    </section>
</template>
