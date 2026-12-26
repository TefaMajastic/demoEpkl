<script setup>
import { computed, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import PortalShell from "@/Components/Portal/PortalShell.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: "",
    },
    breadcrumb: {
        type: String,
        default: "Dashboard",
    },
    activeNav: {
        type: String,
        default: "dashboard",
    },
    searchQuery: {
        type: String,
        default: "",
    },
    searchPlaceholder: {
        type: String,
        default: "Cari siswa, guru, atau perusahaan...",
    },
});

const emit = defineEmits(["update:searchQuery"]);

const page = usePage();
const notifOpen = ref(false);
const localSearch = ref(props.searchQuery || "");

watch(
    () => props.searchQuery,
    (val) => {
        localSearch.value = val || "";
    },
);

const onSearchInput = (event) => {
    const val = event.target.value;
    localSearch.value = val;
    emit("update:searchQuery", val);
};

const userDisplay = computed(() => {
    const authUser = page.props.auth?.user;
    const username = authUser?.username || "admin_tefa";
    return {
        nama: username === "admin_tefa" ? "Administrator" : username,
        jabatan: "Admin sekolah",
    };
});

const pendingAlertCount = computed(() => page.props.adminNavAlerts?.pendingCount ?? 0);
const notifications = computed(() => page.props.adminNavAlerts?.notifications ?? []);

const mainNavItems = [
    { key: "dashboard", label: "Dashboard", icon: "dashboard", href: "/admin/dashboard", ready: true },
    { key: "manajemen-guru", label: "Manajemen Guru", icon: "users", href: "/admin/guru", ready: true },
    { key: "pengalihan-pembimbing", label: "Pengalihan Pembimbing", icon: "refresh", href: "/admin/pengalihan-pembimbing", ready: true },
    { key: "penempatan-siswa", label: "Penempatan Siswa", icon: "briefcase", href: "/admin/penempatan-siswa", ready: true },
    { key: "catatan-revisi", label: "Laporan PKL", icon: "file", href: "/admin/catatan-revisi", ready: true },
    { key: "perusahaan", label: "Perusahaan", icon: "building", href: "/admin/perusahaan", ready: true },
    { key: "bulk-upload", label: "Bulk Upload", icon: "upload", href: "/admin/bulk-upload", ready: true },
    { key: "jadwal-template", label: "Jadwal & Template", icon: "calendar", href: "/admin/jadwal-template", ready: true },
    { key: "master-data", label: "Master Data & Akun", icon: "sliders", href: "/admin/master-data", ready: true },
];

const handleGlobalSearchSubmit = () => {
    const q = localSearch.value.trim();
    if (!q) return;
    if (props.activeNav === "bulk-upload" || props.activeNav === "perusahaan") return;
    router.get("/admin/perusahaan", { search: q });
};

const openNotif = (href) => {
    notifOpen.value = false;
    router.visit(href);
};
</script>

<template>
    <PortalShell
        head-suffix="Admin Portal E-PKL"
        brand-subtitle="SMKN 1 Majalengka"
        brand-href="/admin/dashboard"
        portal-label="Workspace"
        :title="title"
        :description="description"
        :breadcrumb="breadcrumb"
        :active-nav="activeNav"
        :nav-items="mainNavItems"
        :user-display="userDisplay"
        profile-href="/admin/profil"
        topbar-height-class="h-[76px] px-4 sm:px-8"
        main-container-class="p-4 sm:p-8 gap-[22px] max-w-[1320px]"
        footer-text="© 2026 E-PKL • SMKN 1 Majalengka"
        logout-subtitle="Keluar dari sesi Admin Portal E-PKL."
        @backdrop-click="notifOpen = false"
    >
        <template #sidebarAfterNav="{ openLogout, closeDrawer }">
            <div class="h-px w-full bg-[#E0E7ED] my-2" />

            <p class="px-[11px] pt-1 pb-1 text-[10px] font-medium tracking-wider uppercase text-[#607D8B]">
                AKUN
            </p>

            <nav class="flex flex-col gap-[4px]">
                <Link
                    href="/admin/profil"
                    @click="closeDrawer"
                    class="w-full text-left flex items-center gap-[10px] px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium transition"
                    :class="
                        activeNav === 'profil'
                            ? 'bg-[#E1F5FE] text-[#039BE5]'
                            : 'text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238]'
                    "
                >
                    <GuruIcon
                        name="user"
                        :size="19"
                        :class="activeNav === 'profil' ? 'text-[#039BE5]' : 'text-[#607D8B]'"
                    />
                    <span>Profil Admin</span>
                </Link>

                <button
                    type="button"
                    @click="openLogout"
                    class="w-full text-left flex items-center gap-[10px] px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium text-[#607D8B] hover:bg-[#FDEEEE] hover:text-[#D32F2F] transition"
                >
                    <GuruIcon name="logout" :size="19" />
                    <span>Logout</span>
                </button>
            </nav>
        </template>

        <template #topbarActions>
            <form @submit.prevent="handleGlobalSearchSubmit" class="relative hidden md:block w-[270px]">
                <span class="absolute inset-y-0 left-3 flex items-center text-[#90A4AE] pointer-events-none">
                    <GuruIcon name="search" :size="15" />
                </span>
                <input
                    :value="localSearch"
                    @input="onSearchInput"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full h-9 pl-9 pr-3 rounded-[8px] border border-[#E0E7ED] bg-[#F8FAFC] text-[12px] text-[#263238] placeholder-[#90A4AE] focus:border-[#039BE5] focus:bg-white focus:ring-0 outline-none transition"
                />
            </form>

            <div class="relative" @click.stop>
                <button
                    type="button"
                    @click="notifOpen = !notifOpen"
                    class="relative p-2 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#0277BD] transition"
                    aria-label="Notifikasi"
                >
                    <GuruIcon name="bell" :size="19" />
                    <span
                        v-if="pendingAlertCount > 0"
                        class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#D32F2F]"
                    />
                </button>

                <div
                    v-if="notifOpen"
                    class="absolute right-0 mt-2 w-[310px] rounded-[12px] bg-white border border-[#E0E7ED] shadow-lg z-40 overflow-hidden"
                >
                    <div class="px-4 py-3 border-b border-[#E0E7ED] flex items-center justify-between">
                        <p class="text-[12px] font-semibold text-[#263238]">Notifikasi Sistem</p>
                        <span class="text-[10px] text-[#607D8B]">{{ pendingAlertCount }} perlu aksi</span>
                    </div>

                    <div v-if="notifications.length === 0" class="px-4 py-6 text-center text-[12px] text-[#607D8B]">
                        Belum ada notifikasi sistem baru.
                    </div>

                    <div v-else class="divide-y divide-[#EEF2F5]">
                        <button
                            v-for="item in notifications"
                            :key="item.id"
                            type="button"
                            @click="openNotif(item.href)"
                            class="w-full text-left px-4 py-3 hover:bg-[#F5F8FA] transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[12px] font-medium text-[#263238]">{{ item.title }}</p>
                                <span class="text-[10px] font-medium text-[#0277BD] shrink-0">{{ item.time }}</span>
                            </div>
                            <p class="text-[11px] text-[#607D8B] mt-0.5 leading-snug">{{ item.detail }}</p>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <slot />
    </PortalShell>
</template>
