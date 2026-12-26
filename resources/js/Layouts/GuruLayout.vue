<script setup>
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import PortalShell from "@/Components/Portal/PortalShell.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";

defineProps({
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
        default: "",
    },
    activeNav: {
        type: String,
        default: "dashboard",
    },
    hideWrapperOnPrint: {
        type: Boolean,
        default: false,
    },
    wide: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const notifOpen = ref(false);
const dismissedNotifIds = ref(new Set());

const hasRole = (roleName) =>
    Boolean(
        page.props.auth?.user?.roles?.some?.(
            (r) => r.role_name === roleName || r.nama_role === roleName,
        ),
    );

const isKaprodi = computed(() => hasRole("kaprodi"));

const userDisplay = computed(() => {
    const authUser = page.props.auth?.user;
    const nama = authUser?.guru?.nama_guru || authUser?.username || authUser?.name || "Guru Pembimbing";
    const jabatan = isKaprodi.value
        ? "Kepala Program Studi"
        : authUser?.guru?.jabatan || "Guru Pembimbing";

    return { nama, jabatan };
});

const pendingIzinCount = computed(() => page.props.guruNavBadges?.pendingIzinCount ?? 0);

const navItems = computed(() => [
    { key: "dashboard", label: "Dashboard", href: "/guru/dashboard", icon: "dashboard" },
    {
        key: "siswa",
        label: isKaprodi.value ? "Data Siswa Jurusan" : "Data Siswa Bimbingan",
        href: "/guru/siswa",
        icon: "users",
    },
    { key: "pra-pkl", label: "Verifikasi Pra-PKL", href: "/guru/antrean", icon: "file" },
    {
        key: "presensi",
        label: "Presensi & Perizinan",
        href: "/guru/presensi",
        icon: "calendar",
        badge: pendingIzinCount.value > 0 ? pendingIzinCount.value : null,
    },
    { key: "jurnal", label: "Jurnal Harian", href: "/guru/jurnal", icon: "book" },
    { key: "visit", label: "Monitoring Visit", href: "/guru/visit", icon: "pin" },
    { key: "laporan", label: "Bimbingan Laporan", href: "/guru/laporan", icon: "file" },
    { key: "penilaian", label: "Penilaian Akhir", href: "/guru/penilaian", icon: "grad" },
    { key: "profil", label: "Profil Guru", href: "/guru/profil", icon: "user" },
]);

const liveNotifications = computed(() => {
    const serverItems = page.props.guruNavBadges?.notifications;
    if (!Array.isArray(serverItems)) return [];
    return serverItems.map((n) => ({
        ...n,
        unread: n.unread && !dismissedNotifIds.value.has(n.id),
    }));
});

const unreadNotifCount = computed(() => liveNotifications.value.filter((n) => n.unread).length);

const markAllNotificationsRead = () => {
    const next = new Set(dismissedNotifIds.value);
    liveNotifications.value.forEach((n) => next.add(n.id));
    dismissedNotifIds.value = next;
};

const openNotificationItem = (notif) => {
    const next = new Set(dismissedNotifIds.value);
    next.add(notif.id);
    dismissedNotifIds.value = next;
    notifOpen.value = false;
    router.visit(notif.href);
};
</script>

<template>
    <PortalShell
        head-suffix="Teacher Portal E-PKL"
        brand-subtitle="Guru Pembimbing Sekolah"
        brand-href="/guru/dashboard"
        portal-label="Teacher Portal"
        :title="title"
        :description="description"
        :breadcrumb="breadcrumb"
        :active-nav="activeNav"
        :nav-items="navItems"
        :user-display="userDisplay"
        profile-href="/guru/profil"
        :show-desktop-menu-shortcut="true"
        topbar-height-class="h-[80px] px-4 sm:px-6"
        :main-container-class="wide ? 'p-4 sm:p-8 gap-[24px] max-w-[1620px]' : 'p-4 sm:p-8 gap-[24px] max-w-[1280px]'"
        :hide-wrapper-on-print="hideWrapperOnPrint"
        footer-text="© 2026 E-PKL • Elektronik Praktik Kerja Lapangan"
        logout-subtitle="Keluar dari sesi Teacher Portal E-PKL."
        logout-body-suffix=" Perubahan yang belum disimpan tidak akan tersimpan."
        @backdrop-click="notifOpen = false"
    >
        <template #sidebarFooter="{ openLogout }">
            <div class="p-[20px] pt-2 flex flex-col gap-2">
                <div class="rounded-[10px] bg-[#F5F8FA] p-[14px] flex flex-col gap-[7px]">
                    <p class="text-[11px] font-semibold text-[#263238]">
                        {{ isKaprodi ? "Ruang pantau & yudisium" : "Ruang bimbingan Anda" }}
                    </p>
                    <p class="text-[10px] text-[#607D8B] leading-[15px]">
                        {{
                            isKaprodi
                                ? "Pantau seluruh siswa jurusan & sahkan kelulusan."
                                : "Akses hanya untuk siswa yang ditugaskan kepada Anda."
                        }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="openLogout"
                    class="w-full flex items-center gap-[10px] p-[10px] rounded-[8px] text-[12px] font-medium text-[#607D8B] hover:bg-[#FDEEEE] hover:text-[#D32F2F] transition"
                >
                    <GuruIcon name="logout" :size="19" />
                    <span>Logout</span>
                </button>
            </div>
        </template>

        <template #topbarActions>
            <div class="relative" @click.stop>
                <button
                    type="button"
                    @click="notifOpen = !notifOpen"
                    class="relative p-2 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#0277BD] transition"
                    aria-label="Notifikasi"
                >
                    <GuruIcon name="bell" :size="20" />
                    <span
                        v-if="unreadNotifCount > 0"
                        class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#D32F2F] ring-2 ring-white"
                    />
                </button>

                <div
                    v-if="notifOpen"
                    class="fixed left-4 right-4 top-[72px] sm:absolute sm:left-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-96 rounded-[12px] bg-white border border-[#E0E7ED] shadow-lg overflow-hidden z-40"
                >
                    <div class="px-4 py-3 border-b border-[#E0E7ED] flex items-center justify-between">
                        <div>
                            <p class="text-[13px] font-semibold text-[#263238]">Notifikasi Bimbingan</p>
                            <p class="text-[11px] text-[#607D8B]">{{ unreadNotifCount }} belum dibaca</p>
                        </div>
                        <button
                            v-if="unreadNotifCount > 0"
                            type="button"
                            @click="markAllNotificationsRead"
                            class="text-[11px] font-medium text-[#0277BD] hover:underline"
                        >
                            Tandai dibaca semua
                        </button>
                    </div>

                    <div class="divide-y divide-[#E0E7ED] max-h-80 overflow-y-auto">
                        <div
                            v-if="liveNotifications.length === 0"
                            class="px-4 py-6 text-center text-[11px] text-[#607D8B]"
                        >
                            Tidak ada pemberitahuan yang perlu ditindaklanjuti.
                        </div>
                        <button
                            v-for="n in liveNotifications"
                            :key="n.id"
                            type="button"
                            @click="openNotificationItem(n)"
                            class="w-full text-left px-4 py-3 hover:bg-[#F5F8FA] transition flex items-start gap-2.5"
                            :class="n.unread ? 'bg-[#E1F5FE]/35' : ''"
                        >
                            <span
                                class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                                :class="n.unread ? 'bg-[#039BE5]' : 'bg-transparent'"
                            />
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#263238]">{{ n.title }}</p>
                                <p class="text-[11px] text-[#607D8B] mt-0.5 leading-snug">
                                    {{ n.detail || n.body }}
                                </p>
                                <p class="text-[10px] text-[#0277BD] mt-1">{{ n.time }}</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <template v-if="$slots.headerActions" #headerActions>
            <slot name="headerActions" />
        </template>

        <template v-if="$slots.banner" #banner>
            <slot name="banner" />
        </template>

        <slot />
    </PortalShell>
</template>
