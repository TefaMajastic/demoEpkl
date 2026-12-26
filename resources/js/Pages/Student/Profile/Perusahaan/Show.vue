<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    perusahaan: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <Head title="Profil Usaha/Industri" />

    <div class="min-h-screen sm:p-2 md:p-4">
        <div class="max-w-7xl mx-auto flex items-center gap-4 mb-6">
            <div class="bg-black p-2 rounded-lg">
                <Icon name="info/perusahaan" class="h-6 w-6 text-white" />
            </div>
            <h1 class="text-3xl font-bold text-black tracking-tight">
                Profil Usaha/Industri
            </h1>
        </div>

        <div
            v-if="!props.perusahaan"
            class="max-w-9xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-100 p-10 text-center"
        >
            <p class="text-lg font-bold text-gray-700">
                Data Profil Perusahaan Belum Tersedia
            </p>
            <p class="text-sm text-gray-500 mt-2">
                Data profil usaha/industri belum terhubung dengan penempatan PKL
                aktif Anda.
            </p>
            <div class="mt-6">
                <Link
                    :href="route('profile.usaha.index')"
                    class="inline-block bg-[#039BE5] hover:bg-[#0288d1] text-white px-8 py-2.5 rounded-xl font-bold transition-all"
                >
                    Kembali
                </Link>
            </div>
        </div>

        <div
            v-else
            class="max-w-9xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-100 p-5 sm:p-8 md:p-12 relative"
        >
            <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-8 mb-8 text-center sm:text-left">
                <div
                    class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center border-2 border-gray-100 overflow-hidden shrink-0"
                >
                    <img
                        v-if="props.perusahaan.icon_url"
                        :src="props.perusahaan.icon_url"
                        :alt="props.perusahaan.nama_industri"
                        class="w-full h-full object-cover"
                    />
                    <svg
                        v-else
                        width="48"
                        height="48"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                            stroke="black"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M19.4 15L21.4 16.2L19.4 19.7L17.4 18.5C17 18.8 16.6 19.1 16.1 19.3L15.7 21.5H11.7L11.3 19.3C10.8 19.1 10.4 18.8 10 18.5L8 19.7L6 16.2L8 15C7.9 14.5 7.8 14 7.8 13.5C7.8 13 7.9 12.5 8 12L6 10.8L8 7.3L10 8.5C10.4 8.2 10.8 7.9 11.3 7.7L11.7 5.5H15.7L16.1 7.7C16.6 7.9 17 8.2 17.4 8.5L19.4 7.3L21.4 10.8L19.4 12C19.5 12.5 19.6 13 19.6 13.5C19.6 14 19.5 14.5 19.4 15Z"
                            stroke="black"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h2 class="text-3xl font-bold text-black tracking-tight">
                        {{ props.perusahaan.nama_industri || "Nama Industri" }}
                    </h2>
                    <p class="text-gray-400 font-medium text-lg">
                        {{ props.perusahaan.bidang_usaha || "Bidang Usaha" }}
                    </p>
                </div>
            </div>

            <hr class="border-gray-100 mb-10" />

            <div class="relative">
                <!-- Data profil usaha/industri bersifat READ-ONLY (diambil dari relasi pkl, perusahaan, guru, & pembimbing_perusahaan) -->

                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-10 gap-x-12">
                    <div class="space-y-10">
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Industri/Usaha</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.nama_industri }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Bidang Usaha</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.bidang_usaha }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Alamat</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.alamat }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Kode Pos</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.kode_post }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >No.Telepon</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.no_telp }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Waktu PKL</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.waktu_pkl }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-10">
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Pemimpin</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.nama_pemimpin }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Pembimbing 1</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.nama_pembimbing_1 }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Nama Pembimbing 2</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.nama_pembimbing_2 }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >E-mail</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.email }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="text-gray-400 font-bold text-xs mb-1 block uppercase tracking-wider"
                                >Website</label
                            >
                            <p
                                class="text-black font-black text-xl tracking-tight"
                            >
                                {{ props.perusahaan.website }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-12 flex justify-end">
                    <Link
                        :href="route('profile.usaha.index')"
                        class="bg-[#039BE5] hover:bg-[#0288d1] text-white px-10 py-3 rounded-xl font-bold text-xl shadow-lg transition-all"
                    >
                        Konfirmasi
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
