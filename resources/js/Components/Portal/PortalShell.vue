<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import logoSmk from "@/assets/images/biglogoSMK.png";
import GuruAvatar from "@/Components/Guru/GuruAvatar.vue";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruModal from "@/Components/Guru/GuruModal.vue";
import GuruToast from "@/Components/Guru/GuruToast.vue";

const props = defineProps({
    headSuffix: {
        type: String,
        default: "Portal E-PKL",
    },
    brandSubtitle: {
        type: String,
        default: "SMKN 1 Majalengka",
    },
    brandHref: {
        type: String,
        default: "/",
    },
    portalLabel: {
        type: String,
        default: "Portal",
    },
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
        default: "",
    },
    navItems: {
        type: Array,
        required: true,
    },
    userDisplay: {
        type: Object,
        required: true,
    },
    profileHref: {
        type: String,
        default: null,
    },
    showDesktopMenuShortcut: {
        type: Boolean,
        default: false,
    },
    topbarHeightClass: {
        type: String,
        default: "h-[80px] px-4 sm:px-6",
    },
    mainContainerClass: {
        type: String,
        default: "p-4 sm:p-8 gap-[24px] max-w-[1280px]",
    },
    hideWrapperOnPrint: {
        type: Boolean,
        default: false,
    },
    footerText: {
        type: String,
        default: "© 2026 E-PKL • Elektronik Praktik Kerja Lapangan",
    },
    logoutSubtitle: {
        type: String,
        default: "Keluar dari sesi E-PKL.",
    },
    logoutBodySuffix: {
        type: String,
        default: "",
    },
});

const emit = defineEmits(["navAction", "backdropClick"]);

const page = usePage();
const mobileDrawerOpen = ref(false);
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

const closeDrawer = () => {
    mobileDrawerOpen.value = false;
};

const handlePlaceholderItem = (item) => {
    closeDrawer();
    emit("navAction", item);
};

const openLogoutConfirm = () => {
    closeDrawer();
    logoutConfirmOpen.value = true;
};

const confirmLogout = () => {
    loggingOut.value = true;
    const logoutHref = typeof route === "function" ? route("logout") : "/logout";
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

defineExpose({
    closeDrawer,
    openLogoutConfirm,
});
</script>

<template>
    <Head :title="`${title} — ${headSuffix}`" />

    <div
        class="min-h-screen flex bg-[#F5F8FA] text-[#263238] font-sans antialiased"
        :class="hideWrapperOnPrint ? 'print:hidden' : ''"
        @click="emit('backdropClick')"
    >
        <!-- Mobile Drawer Overlay -->
        <div
            v-if="mobileDrawerOpen"
            class="fixed inset-0 z-40 bg-[#263238]/40 lg:hidden print:hidden"
            @click="closeDrawer"
        />

        <!-- Sidebar (248px) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-[248px] shrink-0 bg-white border-r border-[#E0E7ED] flex flex-col justify-between transition-transform duration-200 lg:static lg:translate-x-0 print:hidden"
            :class="mobileDrawerOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="p-[20px] flex flex-col gap-[6px] overflow-y-auto">
                <div class="flex items-center justify-between gap-2 pb-1">
                    <Link :href="brandHref" class="flex items-center gap-2.5 min-w-0">
                        <img
                            :src="logoSmk"
                            alt="Logo SMKN 1 Majalengka"
                            class="w-9 h-9 object-contain shrink-0"
                        />
                        <div class="min-w-0">
                            <p class="text-[15px] font-semibold text-[#263238] leading-tight truncate">
                                E-PKL
                            </p>
                            <p class="text-[10px] text-[#607D8B] leading-[15px] truncate">
                                {{ brandSubtitle }}
                            </p>
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="closeDrawer"
                        class="lg:hidden p-1.5 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA]"
                        aria-label="Tutup menu"
                    >
                        <GuruIcon name="x" :size="18" />
                    </button>
                </div>

                <div class="h-px w-full bg-[#E0E7ED] my-2" />

                <p class="px-[11px] pt-1 pb-1 text-[10px] font-medium tracking-wider uppercase text-[#607D8B]">
                    MENU UTAMA
                </p>

                <nav class="flex flex-col gap-[4px]">
                    <template v-for="item in navItems" :key="item.key">
                        <Link
                            v-if="item.href && item.ready !== false"
                            :href="item.href"
                            @click="closeDrawer"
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
                                    :class="activeNav === item.key ? 'text-[#039BE5]' : 'text-[#607D8B]'"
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

                        <button
                            v-else
                            type="button"
                            @click="handlePlaceholderItem(item)"
                            title="Fitur dalam tahap pengembangan"
                            class="w-full text-left flex items-center gap-[10px] px-[11px] py-[11px] rounded-[8px] text-[12px] font-medium text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#263238] transition"
                        >
                            <GuruIcon :name="item.icon" :size="19" class="text-[#607D8B] shrink-0" />
                            <span class="truncate">{{ item.label }}</span>
                            <span
                                v-if="item.ready === false"
                                class="ml-auto px-1.5 py-0.5 rounded text-[9px] font-medium bg-[#ECEFF1] text-[#607D8B] shrink-0"
                            >
                                Segera
                            </span>
                        </button>
                    </template>
                </nav>

                <slot name="sidebarAfterNav" :open-logout="openLogoutConfirm" :close-drawer="closeDrawer" />
            </div>

            <slot name="sidebarFooter" :open-logout="openLogoutConfirm" :close-drawer="closeDrawer" />
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 min-w-0 flex flex-col min-h-screen">
            <header
                class="sticky top-0 z-30 bg-white border-b border-[#E0E7ED] flex items-center justify-between gap-4 print:hidden"
                :class="topbarHeightClass"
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
                        v-if="showDesktopMenuShortcut"
                        :href="brandHref"
                        class="hidden lg:inline-flex p-1.5 rounded-lg text-[#607D8B] hover:bg-[#F5F8FA] hover:text-[#0277BD] transition"
                        title="Dashboard ringkas"
                    >
                        <GuruIcon name="menu" :size="18" />
                    </Link>

                    <p class="text-[12px] text-[#607D8B] truncate">
                        <span>{{ portalLabel }}</span>
                        <span class="mx-2 text-[#B0BEC5]">/</span>
                        <span class="text-[#263238] font-medium">{{ breadcrumb || title }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-4 shrink-0">
                    <slot name="topbarActions" />

                    <Link
                        v-if="profileHref"
                        :href="profileHref"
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

                    <div v-else class="flex items-center gap-2.5 py-1 px-1.5 rounded-lg">
                        <GuruAvatar :name="userDisplay.nama" size-class="w-9 h-9 text-[12px]" />
                        <div class="hidden sm:block text-left leading-tight">
                            <p class="text-[11px] font-semibold text-[#263238]">
                                {{ userDisplay.nama }}
                            </p>
                            <p class="text-[10px] text-[#607D8B]">
                                {{ userDisplay.jabatan }}
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 flex flex-col w-full" :class="mainContainerClass">
                <GuruToast
                    v-if="flashMessage && !flashDismissed"
                    :message="flashMessage.text"
                    :type="flashMessage.type"
                    @close="flashDismissed = true"
                />

                <slot name="toasts" />

                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="flex flex-col gap-[6px]">
                        <h1 class="text-[24px] sm:text-[26px] font-semibold text-[#263238] leading-tight">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-[12px] text-[#607D8B]">
                            {{ description }}
                        </p>
                    </div>
                    <slot name="headerActions" />
                </div>

                <slot name="banner" />

                <div class="flex flex-col gap-[24px]">
                    <slot />
                </div>

                <footer class="pt-4 mt-auto text-[10px] text-[#607D8B] print:hidden">
                    {{ footerText }}
                </footer>
            </main>
        </div>
    </div>

    <GuruModal
        :show="logoutConfirmOpen"
        title="Konfirmasi Logout"
        :subtitle="logoutSubtitle"
        max-width-class="max-w-md"
        @close="logoutConfirmOpen = false"
    >
        <p class="text-[13px] text-[#263238] leading-relaxed">
            Apakah Anda yakin ingin keluar dari akun
            <span class="font-semibold">{{ userDisplay.nama }}</span>?{{ logoutBodySuffix }}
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
