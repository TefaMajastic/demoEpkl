<script setup>
import { ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import JadwalKegiatanTab from "./Partials/JadwalKegiatanTab.vue";
import JadwalPembekalanTab from "./Partials/JadwalPembekalanTab.vue";
import TemplateLaporanTab from "./Partials/TemplateLaporanTab.vue";

defineProps({
    kegiatan: { type: Object, required: true },
    pembekalan: { type: Object, required: true },
    templates: { type: Object, required: true },
    slotLabels: { type: Object, required: true },
    activeTahunAjaran: { type: String, default: "2026/2027" },
});

const activeTab = ref("kegiatan");

const tabs = [
    { key: "kegiatan", label: "Jadwal Kegiatan PKL", icon: "calendar" },
    { key: "pembekalan", label: "Jadwal Pembekalan", icon: "book" },
    { key: "template", label: "Template Laporan (3 PDF)", icon: "file" },
];
</script>

<template>
    <AdminLayout
        title="Jadwal & Template Laporan"
        description="Kelola jadwal kegiatan, pembekalan PKL, dan 3 file template laporan resmi yang tampil langsung di portal siswa."
        breadcrumb="Jadwal & Template"
        active-nav="jadwal-template"
    >
        <!-- Tab Switcher Besar & Mudah Diklik -->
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

        <JadwalKegiatanTab
            v-if="activeTab === 'kegiatan'"
            :kegiatan="kegiatan"
            :active-tahun-ajaran="activeTahunAjaran"
        />

        <JadwalPembekalanTab
            v-else-if="activeTab === 'pembekalan'"
            :pembekalan="pembekalan"
            :active-tahun-ajaran="activeTahunAjaran"
        />

        <TemplateLaporanTab
            v-else
            :templates="templates"
            :slot-labels="slotLabels"
        />
    </AdminLayout>
</template>
