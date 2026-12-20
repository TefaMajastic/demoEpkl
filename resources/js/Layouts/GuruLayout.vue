<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import logoSmk from "@/assets/images/biglogoSMK.png";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";
import { guruPrototypeState } from "@/Data/guruMockData";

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
const mobileDrawerOpen = ref(false);
const notifOpen = ref(false);
const logoutConfirmOpen = ref(false);
const loggingOut = ref(false);

const flashMessage = computed(() => {
    const flash = page.props.flash || {};
    if (flash.success) return { type: "success", text: flash.success };
    if (flash.error) return { type: "error", text: flash.error };
    return null;
});

const flashDismissed = ref(false);
watch(
    () => page.props.flash,
    () => {
        flashDismissed.value = false;
    },
    { deep: true },
);

const hasRole = (roleName) =>
    Boolean(
        page.props.auth?.user?.roles?.some?.(
            (r) => r.role_name === roleName || r.nama_role === roleName,
        ),
    );

const isKaprodi = computed(() => hasRole("kaprodi"));
const isAdmin = computed(() => hasRole("admin"));
const isKaprodiOrAdmin = computed(() => isKaprodi.value || isAdmin.value);

const userDisplay = computed(() => {
    const authUser = page.props.auth?.user;
    const nama =
        authUser?.guru?.nama_guru ||
        authUser?.username ||
        authUser?.name ||
        guruPrototypeState.profile.nama_guru;
    const jabatan =
        isAdmin.value && !hasRole("guru") && !isKaprodi.value
            ? "Administrator PKL"
            : isKaprodi.value
              ? "Kepala Program Studi"
              : authUser?.guru?.jabatan || guruPrototypeState.profile.jabatan;
    return {
        nama,
        jabatan,
    };
});

const pendingIzinCount = computed(() => {
    const serverCount = page.props.guruNavBadges?.pendingIzinCount;
    if (serverCount !== undefined && serverCount !== null) {
        return serverCount;
    }
    return guruPrototypeState.izinRequests.filter(
        (r) => r.status === "Menunggu approval",
    ).length;
});

const navItems = computed(() => [
    {
        key: "dashboard",
        label: "Dashboard",
        href: "/guru/dashboard",
        icon: "dashboard",
    },
    {
        key: "siswa",
        label: isKaprodiOrAdmin.value ? "Data Siswa Jurusan" : "Data Siswa Bimbingan",
        href: "/guru/siswa",
        icon: "users",
    },
    {
        key: "pra-pkl",
        label: "Verifikasi Pra-PKL",
        href: "/guru/antrean",
        icon: "file",
    },
    {
        key: "presensi",
        label: "Presensi & Perizinan",
        href: "/guru/presensi",
        icon: "calendar",
        badge: pendingIzinCount.value > 0 ? pendingIzinCount.value : null,
    },
    {
        key: "jurnal",
        label: "Jurnal Harian",
        href: "/guru/jurnal",
        icon: "book",
    },
    {
        key: "visit",
        label: "Monitoring Visit",
        href: "/guru/visit",
        icon: "pin",
    },
    {
        key: "laporan",
        label: "Bimbingan Laporan",
        href: "/guru/laporan",
        icon: "file",
    },
    {
        key: "penilaian",
        label: "Penilaian Akhir",
        href: "/guru/penilaian",
        icon: "grad",
    },
    {
        key: "profil",
        label: "Profil Guru",
        href: "/guru/profil",
        icon: "user",
    },
]);

const dismissedNotifIds = ref(new Set());

const liveNotifications = computed(() => {
    const serverItems = page.props.guruNavBadges?.notifications;
    if (Array.isArray(serverItems)) {
        return serverItems.map((n) => ({
            ...n,
            unread: n.unread && !dismissedNotifIds.value.has(n.id),
        }));
    }
    return [];
});

const unreadNotifCount = computed(
    () => liveNotifications.value.filter((n) => n.unread).length,
);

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

const confirmLogout = () => {
    loggingOut.value = true;
    const logoutHref =
        typeof route === "function" ? route("logout") : "/logout";
    router.post(
        logoutHref,
        {},
        {
            onFinish: () => {
                loggingOut.value = false;
                logoutConfirmOpen.value = false;
            },
        },
    );
};
</script>

<template>
    <Head :title="`${title} — Teacher Portal E-PKL`" />

    <div
        class="min-h-screen flex bg-[#F5F8FA] text-[#263238] font-sans antialiased"
        :class="hideWrapperOnPrint ? 'print:hidden' : ''"
        @click="notifOpen = false"
    >
        <!-- Mobile Drawer Overlay -->
        <div
            v-if="mobileDrawerOpen"
            class="fixed inset-0 z-40 bg-[#263238]/40 lg:hidden print:hidden"
            @click="mobileDrawerOpen = false"
        />

        <!-- Sidebar (248px matching Figma EL-816235b8) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-[248px] shrink-0 bg-white border-r border-[#E0E7ED] flex flex-col justify-between transition-transform duration-200 lg:static lg:translate-x-0 print:hidden"
            :class="mobileDrawerOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="p-[20px] flex flex-col gap-[6px] overflow-y-auto">
                <!-- Brand + Subtitle -->
                <div class="flex items-center justify-between gap-2 pb-1">
                    <Link
                        href="/guru/dashboard"
                        class="flex items-center gap-2.5 min-w-0"
                    >
                        <img
                            :src="logoSmk"
                            alt="Logo SMKN 1 Majalengka"
                            class="w-9 h-9 object-contain shrink-0"
                        />
                        <div class="min-w-0">
                            <p
                                class="text-[15px] font-semibold text-[#263238] leading-tight truncate"
                            >
                                E-PKL
                            </p>
                            <p
                                class="text-[10px] text-[#607D8B] leading-[15px] truncate"
                            >
                                Guru Pembimbing Sekolah
                            </p>
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="mobileDrawerOpen = false"
                        class="lg:hidden p-1.5 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA]"
                        aria-label="Tutup menu"
                    >
                        <GuruIcon name="x" :size="18" />
                    </button>
                </div>

                <!-- Pemisah -->
                <div class="h-px w-full bg-[#E0E7ED] my-2" />

                <!-- MENU UTAMA -->
                <p
                    class="px-[11px] pt-1 pb-1 text-[10px] font-medium tracking-wider uppercase text-[#607D8B]"
                >
                    MENU UTAMA
                </p>

                <nav class="flex flex-col gap-[4px]">
                    <Link
                        v-for="item in navItems"
                        :key="item.key"
                        :href="item.href"
                        @click="mobileDrawerOpen = false"
                        class="flex items-center justify-between px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium transition"
                        :class="
                            activeNav === item.key
                                ? 'bg-[#E1F5FE] text-[#039BE5]'
                                : 'text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238]'
                        "
                    >
                        <span class="flex items-center gap-[10px] min-w-0">
                            <GuruIcon
                                :name="item.icon"
                                :size="19"
                                :class="
                                    activeNav === item.key
                                        ? 'text-[#039BE5]'
                                        : 'text-[#607D8B]'
                                "
                            />
                            <span class="truncate">{{ item.label }}</span>
                        </span>

                        <span
                            v-if="item.badge"
                            class="ml-2 px-1.5 py-0.5 rounded-[5px] text-[10px] font-semibold bg-[#039BE5] text-white"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Sidebar Footer: Informasi akses + Logout -->
            <div class="p-[20px] pt-2 flex flex-col gap-2">
                <div class="rounded-[10px] bg-[#F5F8FA] p-[14px] flex flex-col gap-[7px]">
                    <p class="text-[11px] font-semibold text-[#263238]">
                        {{ isKaprodiOrAdmin ? "Ruang pantau & manajemen" : "Ruang bimbingan Anda" }}
                    </p>
                    <p class="text-[10px] text-[#607D8B] leading-[15px]">
                        {{
                            isAdmin
                                ? "Akses pengelolaan & pemantauan PKL sekolah."
                                : isKaprodi
                                  ? "Pantau seluruh siswa jurusan & sahkan kelulusan."
                                  : "Akses hanya untuk siswa yang ditugaskan kepada Anda."
                        }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="logoutConfirmOpen = true"
                    class="w-full flex items-center gap-[10px] p-[10px] rounded-[8px] text-[12px] font-medium text-[#607D8B] hover:bg-[#FDEEEE] hover:text-[#D32F2F] transition"
                >
                    <GuruIcon name="logout" :size="19" />
                    <span>Logout</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 min-w-0 flex flex-col min-h-screen">
            <!-- Top Navbar (80px matching Figma EL-2edd8792) -->
            <header
                class="sticky top-0 z-30 h-[80px] bg-white border-b border-[#E0E7ED] px-4 sm:px-6 flex items-center justify-between gap-4 print:hidden"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click.stop="mobileDrawerOpen = true"
                        class="lg:hidden p-2 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238]"
                        aria-label="Buka menu navigasi"
                    >
                        <GuruIcon name="menu" :size="20" />
                    </button>

                    <Link
                        href="/guru/dashboard"
                        class="hidden lg:inline-flex p-1.5 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#0277BD] transition"
                        title="Dashboard ringkas"
                    >
                        <GuruIcon name="menu" :size="18" />
                    </Link>

                    <p class="text-[12px] text-[#607D8B] truncate">
                        <span>Teacher Portal</span>
                        <span class="mx-2 text-[#B0BEC5]">/</span>
                        <span class="text-[#263238] font-medium">{{
                            breadcrumb || title
                        }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-4 shrink-0">
                    <!-- Notification Bell + Popover -->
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
                            <div
                                class="px-4 py-3 border-b border-[#E0E7ED] flex items-center justify-between"
                            >
                                <div>
                                    <p
                                        class="text-[13px] font-semibold text-[#263238]"
                                    >
                                        Notifikasi Bimbingan
                                    </p>
                                    <p class="text-[11px] text-[#607D8B]">
                                        {{ unreadNotifCount }} belum dibaca
                                    </p>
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
                                        :class="
                                            n.unread
                                                ? 'bg-[#039BE5]'
                                                : 'bg-transparent'
                                        "
                                    />
                                    <div class="min-w-0">
                                        <p
                                            class="text-[12px] font-semibold text-[#263238]"
                                        >
                                            {{ n.title }}
                                        </p>
                                        <p
                                            class="text-[11px] text-[#607D8B] mt-0.5 leading-snug"
                                        >
                                            {{ n.detail || n.body }}
                                        </p>
                                        <p
                                            class="text-[10px] text-[#0277BD] mt-1"
                                        >
                                            {{ n.time }}
                                        </p>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Chip -->
                    <Link
                        href="/guru/profil"
                        class="flex items-center gap-2.5 py-1 px-1.5 rounded-lg hover:bg-[#F5F8FA] transition"
                    >
                        <GuruAvatar :name="userDisplay.nama" size-class="w-9 h-9 text-[12px]" />
                        <div class="hidden sm:block text-left leading-tight">
                            <p class="text-[11px] font-semibold text-[#263238]">
                                {{ userDisplay.nama }}
                            </p>
                            <p class="text-[10px] text-[#607D8B]">
                                {{ userDisplay.jabatan }}
                            </p>
                        </div>
                    </Link>
                </div>
            </header>

            <!-- Page Body -->
            <main
                class="flex-1 p-4 sm:p-8 flex flex-col gap-[24px] w-full"
                :class="wide ? 'max-w-[1620px]' : 'max-w-[1280px]'"
            >
                <!-- Global Inertia Flash -->
                <GuruToast
                    v-if="flashMessage && !flashDismissed"
                    :message="flashMessage.text"
                    :type="flashMessage.type"
                    @close="flashDismissed = true"
                />

                <!-- Title Block -->
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="flex flex-col gap-[6px]">
                        <h1
                            class="text-[24px] sm:text-[26px] font-semibold text-[#263238] leading-tight"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="text-[12px] text-[#607D8B]"
                        >
                            {{ description }}
                        </p>
                    </div>
                    <slot name="headerActions" />
                </div>

                <!-- Optional Inline Page Toast / Alert Slot -->
                <slot name="banner" />

                <!-- Page Content -->
                <div class="flex flex-col gap-[24px]">
                    <slot />
                </div>

                <!-- Footer -->
                <footer class="pt-4 mt-auto text-[10px] text-[#607D8B] print:hidden">
                    © 2026 E-PKL • Elektronik Praktik Kerja Lapangan
                </footer>
            </main>
        </div>
    </div>

    <!-- Logout Confirmation Modal (OPEN:Konfirmasi logout) -->
    <GuruModal
        :show="logoutConfirmOpen"
        title="Konfirmasi Logout"
        subtitle="Keluar dari sesi Teacher Portal E-PKL."
        max-width-class="max-w-md"
        @close="logoutConfirmOpen = false"
    >
        <p class="text-[13px] text-[#263238] leading-relaxed">
            Apakah Anda yakin ingin keluar dari akun
            <span class="font-semibold">{{ userDisplay.nama }}</span
            >? Perubahan yang belum disimpan tidak akan tersimpan.
        </p>

        <template #footer>
            <button
                type="button"
                @click="logoutConfirmOpen = false"
                class="px-4 py-2 rounded-[7px] border border-[#E0E7ED] bg-white text-[12px] font-medium text-[#0277BD] hover:bg-[#F5F8FA] transition"
            >
                Batal
            </button>
            <button
                type="button"
                :disabled="loggingOut"
                @click="confirmLogout"
                class="px-4 py-2 rounded-[7px] bg-[#D32F2F] text-white text-[12px] font-medium hover:bg-[#B71C1C] transition disabled:opacity-60"
            >
                {{ loggingOut ? "Memproses..." : "Ya, Logout" }}
            </button>
        </template>
    </GuruModal>
</template>
