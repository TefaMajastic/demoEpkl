<script setup>
import { ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import PeriodeTab from "./Partials/PeriodeTab.vue";
import JurusanTab from "./Partials/JurusanTab.vue";
import AkunResetTab from "./Partials/AkunResetTab.vue";

defineProps({
    periodes: { type: Array, default: () => [] },
    jurusans: { type: Array, default: () => [] },
    accounts: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    activeGurus: { type: Array, default: () => [] },
});

const activeTab = ref("akun");

const tabs = [
    { key: "akun", label: "Akun & Reset Password", icon: "lock" },
    { key: "periode", label: "Periode PKL", icon: "calendar" },
    { key: "jurusan", label: "Master Jurusan", icon: "grad" },
];
</script>

<template>
    <AdminLayout
        title="Master Data & Akun"
        description="Kelola reset password pengguna, tambah akun satuan, periode PKL, dan master jurusan."
        breadcrumb="Master Data & Akun"
        active-nav="master-data"
    >
        <div class="flex flex-wrap gap-2">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                @click="activeTab = tab.key"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] text-[13px] font-semibold transition border"
                :class="
                    activeTab === tab.key
                        ? 'bg-[#0277BD] text-white border-[#0277BD] shadow-xs'
                        : 'bg-white text-[#455A64] border-[#E0E7ED] hover:bg-[#F5F8FA]'
                "
            >
                <GuruIcon :name="tab.icon" :size="16" />
                <span>{{ tab.label }}</span>
            </button>
        </div>

        <AkunResetTab
            v-if="activeTab === 'akun'"
            :accounts="accounts"
            :jurusans="jurusans"
            :companies="companies"
            :active-gurus="activeGurus"
        />

        <PeriodeTab
            v-else-if="activeTab === 'periode'"
            :periodes="periodes"
        />

        <JurusanTab
            v-else
            :jurusans="jurusans"
        />
    </AdminLayout>
</template>
