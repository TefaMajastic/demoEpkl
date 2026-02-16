<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

// Data dummy untuk simulasi, nanti bisa kamu ganti dengan props dari backend
const user = { name: "Lebron James" };
const mentor = "Steph Curry";
const perusahaan = "PT. INDUSTRI";
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
            <div
                class="bg-white p-8 rounded-[20px] shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4"
            >
                <div>
                    <h1 class="text-3xl font-bold">
                        <span class="text-[#039BE5]">Hallo,</span>
                        {{ user.name }}!
                    </h1>
                    <p class="text-gray-500 text-lg mt-1">
                        Selamat datang di home page E - PKL anda!
                    </p>
                </div>
                <button
                    class="bg-[#039BE5] hover:bg-[#0288d1] text-white px-6 py-3 rounded-xl font-medium transition-colors"
                >
                    Konsultasi Laporan
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div
                        class="bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden"
                    >
                        <div
                            class="p-4 border-b border-gray-100 flex items-center gap-2"
                        >
                            <Icon
                                name="info/perusahaan"
                                class="h-6 w-6 text-[#039BE5]"
                            />

                            <h3 class="font-bold text-gray-700">
                                Penempatan Magang Siswa
                            </h3>
                        </div>
                        <div
                            class="p-6 flex flex-col md:flex-row justify-between gap-6"
                        >
                            <div class="space-y-4">
                                <div>
                                    <h2
                                        class="text-2xl font-black text-gray-900"
                                    >
                                        {{ perusahaan }}
                                    </h2>
                                    <p
                                        class="text-gray-500 flex items-center gap-1 mt-1"
                                    >
                                        <Icon
                                            name="info/peapol"
                                            class="h-4 w-4 text-[#039BE5]"
                                        />

                                        Mentor : {{ mentor }}
                                    </p>
                                </div>
                                <span
                                    class="inline-block bg-gray-100 text-gray-600 text-xs font-bold px-3 py-1 rounded-md uppercase"
                                >
                                    UI/UX DESAIN
                                </span>
                                <div class="pt-2">
                                    <button
                                        class="text-[#039BE5] border border-[#039BE5] px-4 py-2 rounded-lg text-sm font-bold hover:bg-sky-50 transition-colors"
                                    >
                                        Lihat Lokasi Kantor >
                                    </button>
                                </div>
                            </div>
                            <div
                                class="w-full md:w-48 h-32 bg-gray-200 rounded-xl overflow-hidden shadow-inner"
                            >
                                <img
                                    src="https://via.placeholder.com/300x200?text=Map+Location"
                                    alt="Location"
                                    class="w-full h-full object-cover opacity-80"
                                />
                            </div>
                        </div>
                    </div>

                    <div
                        class="bg-white rounded-[20px] shadow-sm border border-gray-100"
                    >
                        <div
                            class="p-4 border-b border-gray-100 flex items-center gap-2"
                        >
                            <Icon
                                name="info/surat"
                                class="h-6 w-6 text-[#039BE5]"
                            />

                            <h3 class="font-bold text-gray-700">Surat Izin</h3>
                        </div>
                        <div class="p-8 flex flex-wrap gap-4">
                            <button
                                class="flex items-center gap-2 bg-[#039BE5] hover:bg-[#0288d1] text-white px-6 py-3 rounded-xl font-medium transition-colors"
                            >
                                <Icon name="navigation/surat" class="h-5 w-5" />

                                Isi Surat Izin
                            </button>
                            <button
                                class="flex items-center gap-2 bg-[#039BE5] hover:bg-[#0288d1] text-white px-6 py-3 rounded-xl font-medium transition-colors"
                            >
                                <Icon
                                    name="navigation/daftarsurat"
                                    class="h-5 w-5"
                                />

                                Lihat Daftar Surat Izin
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    class="bg-white rounded-[20px] shadow-sm border border-gray-100 overflow-hidden self-start"
                >
                    <div
                        class="p-4 border-b border-gray-100 flex items-center gap-2"
                    >
                        <Icon
                            name="info/jadwal"
                            class="h-6 w-6 text-[#039BE5]"
                        />

                        <h3 class="font-bold text-gray-700">Jadwal E-pkl</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <button
                            class="w-full bg-[#039BE5] text-white py-4 rounded-xl font-poppins text-lg transition"
                        >
                            Jadwal Kegiatan
                        </button>

                        <button
                            class="w-full bg-[#039BE5] text-white py-4 rounded-xl font-poppins text-lg transition"
                        >
                            Jadwal Pembekalan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
