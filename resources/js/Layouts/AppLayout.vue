<script setup>
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import Sidebar from "@/Components/Sidebar.vue";
import AttendanceModal from "@/Components/AttendanceModal.vue";

const page = usePage();
const isSidebarOpen = ref(false);
const showModal = ref(false);
const modalMode = ref("checkin");

const presensiToday = computed(() => page.props.presensiToday || null);
const sudahCheckIn = computed(
    () => presensiToday.value?.state === "can_checkout",
);

const handleOpenPresensi = (mode) => {
    modalMode.value = mode;
    showModal.value = true;
};
</script>

<template>
    <div class="flex h-dvh bg-gray-100 overflow-hidden print:block print:h-auto print:overflow-visible print:bg-white">
        <!-- Overlay untuk mobile sidebar -->
        <div
            v-if="isSidebarOpen"
            class="fixed inset-0 bg-black bg-opacity-50 z-40 md:hidden print:hidden"
            @click="isSidebarOpen = false"
        ></div>

        <Sidebar
            :isMobileOpen="isSidebarOpen"
            :sudahCheckIn="sudahCheckIn"
            :presensiToday="presensiToday"
            @closeMobileMenu="isSidebarOpen = false"
            @openPresensi="handleOpenPresensi"
        />

        <div class="flex-1 min-w-0 flex flex-col h-dvh overflow-hidden print:block print:h-auto print:overflow-visible">
            <header
                class="bg-white shadow-sm h-16 shrink-0 flex items-center px-4 md:hidden z-30 relative print:hidden"
            >
                <button
                    @click="isSidebarOpen = true"
                    class="p-2 text-gray-600 hover:bg-gray-100 rounded-md focus:outline-none"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>
                <span class="ml-4 font-bold text-gray-700">E-PKL Majastic</span>
            </header>

            <main
                class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 md:p-8 print:overflow-visible print:bg-white print:p-0"
            >
                <div
                    v-if="page.props.flash?.success"
                    class="max-w-7xl mx-auto mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 print:hidden"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="max-w-7xl mx-auto mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 print:hidden"
                >
                    {{ page.props.flash.error }}
                </div>

                <slot />
            </main>
        </div>
    </div>

    <AttendanceModal
        :show="showModal"
        :mode="modalMode"
        :presensiToday="presensiToday"
        @close="showModal = false"
    />
</template>
