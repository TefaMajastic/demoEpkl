<script setup>
import { ref } from "vue";
import Sidebar from "@/Components/Sidebar.vue";
import ParafModal from "@/Components/ParafModal.vue";

const isSidebarOpen = ref(false);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};
const showParafModal = ref(false);
const mode = ref("checkin");
const sudahCheckIn = ref(false);

window.addEventListener("open-paraf", (e) => {
    mode.value = e.detail;
    showParafModal.value = true;
});
</script>

<template>
    <div class="flex h-screen bg-gray-100 overflow-hidden">
        <div
            v-if="isSidebarOpen"
            @click="isSidebarOpen = false"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm md:hidden"
        ></div>

        <Sidebar
            :isMobileOpen="isSidebarOpen"
            @closeMobileMenu="isSidebarOpen = false"
        />

        <div class="flex-1 flex flex-col h-screen overflow-hidden">
            <header
                class="bg-white shadow-sm h-16 flex items-center px-4 md:hidden z-30 relative"
            >
                <button
                    @click="toggleSidebar"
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

                <span class="ml-4 font-bold text-gray-700">E-PKL Majestic</span>
            </header>

            <main
                class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 md:p-8"
            >
                <slot />
            </main>
        </div>
    </div>
    <ParafModal
        :show="showParafModal"
        :mode="mode"
        @close="showParafModal = false"
        @success="sudahCheckIn = mode !== 'checkout'"
    />
</template>
