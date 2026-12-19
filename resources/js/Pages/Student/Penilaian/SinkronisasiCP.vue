<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

defineOptions({ layout: AppLayout });

const props = defineProps({
    cpItems: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const form = useForm({
    cp_items: props.cpItems.map((item) => ({
        id_indikator: item.id_indikator,
        catatan: item.catatan || "",
    })),
});

const flashSuccess = computed(() => page.props.flash?.success);

const submit = () => {
    form.post(route("penilaian.sinkronisasi.store"), {
        preserveScroll: true,
    });
};

const printPage = () => window.print();
</script>

<template>
    <Head title="Sinkronisasi CP" />

    <div class="max-w-7xl mx-auto bg-white rounded-[20px] shadow-sm border border-gray-200 overflow-hidden pb-10">
        <div class="text-center py-10 border-b border-gray-100 mb-8 px-4">
            <h1 class="text-2xl font-bold text-black tracking-tight uppercase">
                Sinkronisasi Capaian Pembelajaran
            </h1>
            <p class="text-lg font-bold text-gray-900 mt-2 leading-tight">
                SINKRONISASI CAPAIAN PEMBELAJARAN (CP) DAN<br />
                KETERLAKSANAAN KEGIATAN PKL DI DU/DI
            </p>
        </div>

        <div v-if="flashSuccess" class="mx-6 mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ flashSuccess }}
        </div>

        <div class="px-6 mb-8 overflow-x-auto custom-scrollbar">
            <div class="min-w-[1000px] border border-slate-800 rounded-[24px] overflow-hidden bg-white shadow-sm">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-[#004e71] text-white">
                            <th class="border-r border-slate-800 p-4 text-lg font-bold w-16 text-center uppercase">No</th>
                            <th class="border-r border-slate-800 p-4 text-sm font-semibold text-center">Capaian Pembelajaran (CP)</th>
                            <th class="p-4 text-sm font-semibold text-center w-[40%]">Bentuk Pekerjaan yang<br />dilaksanakan di DU/DI</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="(item, i) in props.cpItems" :key="item.id_indikator" class="bg-white border-t border-slate-800">
                            <td class="border-r border-slate-800 p-4 text-center align-top pt-8 font-medium text-2xl text-gray-700">
                                {{ i + 1 }}
                            </td>
                            <td class="border-r border-slate-800 p-6 align-top">
                                <p class="text-[13px] leading-relaxed text-gray-800 font-medium">
                                    {{ item.cp_description }}
                                </p>
                            </td>
                            <td class="p-6 align-top">
                                <div class="bg-[#E9E9E9] rounded-[24px] p-4 min-h-[180px] border border-slate-800 shadow-inner">
                                    <textarea
                                        v-model="form.cp_items[i].catatan"
                                        class="w-full h-32 bg-transparent border-none focus:ring-0 text-sm text-gray-700 placeholder-gray-400 resize-none leading-relaxed"
                                        placeholder="Tuliskan bentuk pekerjaan yang relevan di sini..."
                                        maxlength="5000"
                                    ></textarea>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <p v-if="form.errors.cp" class="px-6 mb-3 text-sm text-red-600">{{ form.errors.cp }}</p>

        <div class="flex justify-end gap-4 px-6 mt-4">
            <button type="button" @click="printPage"
                class="flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-8 py-2.5 rounded-lg font-bold text-sm shadow-sm hover:bg-gray-50 transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z" />
                </svg>
                Cetak
            </button>

            <button type="button" @click="submit" :disabled="form.processing"
                class="flex items-center gap-2 bg-[#039BE5] text-white px-8 py-2.5 rounded-lg font-bold text-sm shadow-md hover:bg-[#0288d1] transition-all disabled:opacity-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                </svg>
                {{ form.processing ? "Menyimpan..." : "Simpan" }}
            </button>
        </div>
    </div>
</template>

<style scoped>
textarea:focus {
    outline: none;
    box-shadow: none;
}
table {
    border-spacing: 0;
}
/* Style scrollbar agar selaras dengan Sidebar tim Goweb */
.custom-scrollbar::-webkit-scrollbar {
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 10px;
}
</style>
