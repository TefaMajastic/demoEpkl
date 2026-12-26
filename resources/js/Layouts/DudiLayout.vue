<script setup>
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import PortalShell from "@/Components/Portal/PortalShell.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: "" },
    breadcrumb: { type: String, default: "Beranda" },
    activeNav: { type: String, default: "dashboard" },
});

const page = usePage();

const userDisplay = computed(() => {
    const mentor = page.props.auth?.user?.pembimbing_perusahaan;
    return {
        nama: mentor?.nama_pembimbing || page.props.auth?.user?.username || "Pembimbing Industri",
        jabatan: mentor?.perusahaan?.nama_perusahaan || mentor?.jabatan || "Pembimbing DUDI",
    };
});

const pendingJurnalCount = computed(() => page.props.dudiNavBadges?.pendingJurnalCount ?? 0);

const mainNavItems = computed(() => [
    { key: "dashboard", label: "Beranda", icon: "dashboard", href: "/dudi/dashboard", ready: true },
    {
        key: "jurnal",
        label: "Paraf Jurnal",
        icon: "book",
        href: "/dudi/jurnal",
        ready: true,
        badge: pendingJurnalCount.value > 0 ? pendingJurnalCount.value : null,
    },
    { key: "penilaian", label: "Penilaian Siswa", icon: "grad", href: "/dudi/penilaian", ready: true },
    { key: "presensi", label: "Presensi", icon: "calendar", href: "/dudi/presensi", ready: true },
]);
</script>

<template>
    <PortalShell
        head-suffix="Portal DUDI E-PKL"
        brand-subtitle="Portal Pembimbing DUDI"
        brand-href="/dudi/dashboard"
        portal-label="Portal DUDI"
        :title="title"
        :description="description"
        :breadcrumb="breadcrumb"
        :active-nav="activeNav"
        :nav-items="mainNavItems"
        :user-display="userDisplay"
        profile-href="/dudi/profil"
        topbar-height-class="h-[72px] px-4 sm:px-7"
        main-container-class="p-4 sm:p-7 gap-[20px] max-w-[1200px]"
        footer-text="© 2026 E-PKL SMKN 1 Majalengka • Portal Pembimbing Industri (DU/DI)"
        logout-subtitle="Keluar dari sesi Portal DUDI pada perangkat ini."
    >
        <template #sidebarAfterNav="{ openLogout, closeDrawer }">
            <div class="h-px w-full bg-[#E0E7ED] my-2" />
            <p class="px-[11px] pt-1 pb-1 text-[10px] font-medium tracking-wider uppercase text-[#607D8B]">
                PENGATURAN
            </p>
            <nav class="flex flex-col gap-[4px]">
                <Link
                    href="/dudi/profil"
                    @click="closeDrawer"
                    class="w-full text-left flex items-center gap-[10px] px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium transition"
                    :class="activeNav === 'profil' ? 'bg-[#E1F5FE] text-[#039BE5]' : 'text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238]'"
                >
                    <GuruIcon name="user" :size="18" />
                    <span>Profil, PIN &amp; TTD</span>
                </Link>
                <button
                    type="button"
                    @click="openLogout"
                    class="w-full text-left flex items-center gap-[10px] px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium text-[#607D8B] hover:bg-[#FEF2F2] hover:text-[#C62828] transition"
                >
                    <GuruIcon name="logout" :size="18" />
                    <span>Keluar</span>
                </button>
            </nav>
        </template>

        <template #headerActions>
            <slot name="headerActions" />
        </template>

        <slot />
    </PortalShell>
</template>
