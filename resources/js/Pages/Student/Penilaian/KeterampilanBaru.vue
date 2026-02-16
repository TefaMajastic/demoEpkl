<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { ref, computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";

defineOptions({ layout: AuthenticatedLayout });

const page = usePage();
const user = computed(() => page.props.auth.user || { name: "Joe" });

const isEditing = ref(false);

const items = ref([
    { id: 1, no: "01", indikator: "", nilai_bad: "", nilai_good: "" },
    { id: 2, no: "02", indikator: "", nilai_bad: "", nilai_good: "" },
    { id: 3, no: "03", indikator: "", nilai_bad: "", nilai_good: "" },
    { id: 4, no: "04", indikator: "", nilai_bad: "", nilai_good: "" },
]);

const kkm = 75;

const toggleEdit = () => {
    isEditing.value = !isEditing.value;
};

const handleInput = (item, type) => {
    if (type === "bad") {
        if (item.nilai_bad !== "") {
            item.nilai_good = "";
            if (item.nilai_bad >= kkm) item.nilai_bad = kkm - 1;
        }
    } else {
        if (item.nilai_good !== "") {
            item.nilai_bad = "";
            if (item.nilai_good < kkm) item.nilai_good = kkm;
            if (item.nilai_good > 100) item.nilai_good = 100;
        }
    }
};

const rataRata = computed(() => {
    let total = 0;
    let count = 0;

    items.value.forEach((i) => {
        const val = i.nilai_good || i.nilai_bad;
        if (val !== "") {
            total += Number(val);
            count++;
        }
    });

    return count ? Math.round(total / count) : "00";
});

const submit = () => {
    isEditing.value = false;
    alert("Penilaian berhasil disimpan!");
};
</script>

<template>
    <Head title="Penilaian Keterampilan Baru" />

    <div class="min-h-screen bg-[#F3F4F6] p-4 sm:p-8 font-sans">
        <!-- HEADER -->
        <div
            class="max-w-7xl mx-auto mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4"
        >
            <div>
                <h1 class="text-3xl font-bold text-black leading-none mb-1">
                    Penilaian Keterampilan Baru/Belum Tuntas
                </h1>
                <p class="text-gray-500 text-sm font-medium">
                    Formulir evaluasi keterampilan tambahan atau yg belum tuntas
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button
                    class="flex items-center gap-2 px-6 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 shadow-sm"
                >
                    <Icon name="action/cetak" class="h-6 w-6" />
                    Cetak
                </button>

                <button
                    @click="submit"
                    class="flex items-center gap-2 px-6 py-2.5 bg-[#039BE5] text-white rounded-xl text-sm font-bold hover:bg-[#0288d1] shadow-md"
                >
                    <Icon name="action/simpan" class="h-6 w-6" />
                    Simpan Penilaian
                </button>
            </div>
        </div>

        <!-- CARD -->
        <div
            class="max-w-7xl mx-auto bg-white rounded-[25px] shadow-sm border border-gray-300 p-8 md:p-12"
        >
            <!-- HEADER ABU -->
            <div
                class="-mx-8 md:-mx-12 -mt-8 md:-mt-12 mb-8 bg-gray-200 px-8 md:px-12 py-6 rounded-t-[25px]"
            >
                <h2 class="font-black text-xl text-black">
                    Daftar Nilai Keterampilan
                </h2>
            </div>

            <!-- TABLE -->
            <div
                class="overflow-x-auto rounded-xl border border-gray-300 overflow-hidden"
            >
                <table class="w-full border-collapse">
                    <thead>
                        <tr
                            class="bg-gray-100 text-[11px] font-black uppercase"
                        >
                            <th
                                rowspan="2"
                                class="border border-gray-300 px-4 py-4 w-16"
                            >
                                No
                            </th>

                            <th
                                rowspan="2"
                                class="border border-gray-300 px-6 py-4 text-left"
                            >
                                Tujuan Pembelajaran / Indikator
                            </th>

                            <th
                                rowspan="2"
                                class="border border-gray-300 px-4 py-4 w-24"
                            >
                                KKM
                            </th>

                            <th
                                colspan="2"
                                class="border border-gray-300 px-4 py-4"
                            >
                                Nilai yang diperoleh
                            </th>
                        </tr>

                        <tr
                            class="bg-gray-50 text-[10px] font-bold text-center"
                        >
                            <th
                                class="bg-gray-100 border border-gray-300 text-red-500"
                            >
                                Belum Kompeten (&lt; 75)
                            </th>
                            <th
                                class="bg-gray-100 border border-gray-300 text-green-600"
                            >
                                Kompeten (75-100)
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="item in items" :key="item.id">
                            <td
                                class="border border-gray-300 text-center font-bold"
                            >
                                {{ item.no }}
                            </td>

                            <td class="border border-gray-300 px-4">
                                <input
                                    v-model="item.indikator"
                                    :disabled="!isEditing"
                                    placeholder="Masukan Indikator Keterampilan"
                                    class="w-full bg-transparent border-none focus:ring-0"
                                />
                            </td>

                            <td
                                class="border border-gray-300 text-center font-bold"
                            >
                                {{ kkm }}
                            </td>

                            <td class="border border-gray-300 p-3">
                                <input
                                    type="number"
                                    v-model="item.nilai_bad"
                                    @input="handleInput(item, 'bad')"
                                    :disabled="
                                        !isEditing || item.nilai_good !== ''
                                    "
                                    placeholder="Nilai"
                                    class="w-full border rounded-lg py-2 text-center"
                                />
                            </td>

                            <td class="border border-gray-300 p-3">
                                <input
                                    type="number"
                                    v-model="item.nilai_good"
                                    @input="handleInput(item, 'good')"
                                    :disabled="
                                        !isEditing || item.nilai_bad !== ''
                                    "
                                    placeholder="Nilai"
                                    class="w-full border rounded-lg py-2 text-center"
                                />
                            </td>
                        </tr>

                        <!-- RATA RATA -->
                        <tr class="bg-gray-50 font-bold">
                            <td
                                colspan="3"
                                class="border border-gray-300 text-center py-4"
                            >
                                Nilai Rata-rata
                            </td>
                            <td
                                colspan="2"
                                class="border border-gray-300 text-center text-blue-600"
                            >
                                {{ rataRata }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER -->
            <div class="flex items-center justify-between mt-8">
                <div class="text-xs text-gray-500">
                    <p class="font-bold mb-1">Catatan :</p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li>
                            Nilai KKM (Kriteria Ketuntasan Minimal) adalah 75
                        </li>
                        <li>
                            Isi nilai pada kolom yang sesuai (Belum Kompeten
                            atau Kompeten)
                        </li>
                    </ul>
                </div>

                <button
                    @click="toggleEdit"
                    class="px-8 py-3 bg-white border border-gray-300 rounded-xl font-bold hover:bg-gray-50 shadow-sm"
                >
                    Edit
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
input:focus {
    outline: none;
    box-shadow: none;
}
</style>
