<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    perusahaanList: {
        type: Array,
        default: () => [],
    },
});

// Fungsi untuk navigasi ke halaman detail (Show.vue)
const navigateToShow = () => {
    router.get(route("profile.usaha.show"));
};
</script>

<template>
    <Head title="Profil Perusahaan" />

    <div
        class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4"
    >
        <div>
            <h1 class="text-2xl font-bold text-black">
                Daftar Laporan Profil Perusahaan
            </h1>
            <p class="text-gray-500 mt-1">
                Pantau semua laporan Profil Perusahaan yang Anda Tempati!
            </p>
        </div>
        <!-- Data profil perusahaan bersifat READ-ONLY (otomatis dari tabel pkl & perusahaan; tidak ada tambah/edit oleh siswa) -->
    </div>

    <hr class="border-gray-100 mb-20" />

    <div
        v-if="props.perusahaanList.length === 0"
        class="flex-1 flex flex-col items-center justify-center -mt-20"
    >
        <div class="mb-4 text-center">
            <Icon name="info/perusahaan" class="w-48 h-48 opacity-20" />
        </div>
        <p
            class="text-gray-300 font-bold text-xl uppercase tracking-widest text-center"
        >
            Daftar Laporan Belum Ada!
        </p>
    </div>

    <div
        v-else
        class="overflow-x-auto border border-gray-200 rounded-xl bg-white"
    >
        <table class="w-full text-left">
            <tbody class="divide-y divide-gray-100">
                <tr
                    v-for="(item, index) in props.perusahaanList"
                    :key="item.id_perusahaan || index"
                    class="hover:bg-gray-50 transition cursor-pointer group"
                    @click="navigateToShow"
                >
                    <td class="p-6">
                        <div class="flex items-center gap-4">
                            <div class="p-3 bg-blue-50 rounded-lg">
                                <img
                                    v-if="item.icon_url"
                                    :src="item.icon_url"
                                    :alt="item.nama_industri"
                                    class="w-6 h-6 object-cover rounded"
                                />
                                <Icon
                                    v-else
                                    name="info/perusahaan"
                                    class="w-6 h-6 text-[#039BE5]"
                                />
                            </div>
                            <div>
                                <p class="font-bold text-lg text-black">
                                    {{ item.nama_industri }}
                                </p>
                                <p class="text-sm text-gray-500">
                                    {{ item.bidang_usaha }}
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="p-6 text-right">
                        <!-- READ-ONLY: siswa hanya melihat detail perusahaan penempatan -->
                        <span class="text-[#039BE5] font-bold">
                            Lihat Detail
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
