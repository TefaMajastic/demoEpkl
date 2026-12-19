<script setup>
import { computed } from "vue";

const props = defineProps({
    items: {
        type: Array,
        required: true,
        default: () => [],
    },
    kkm: {
        type: Number,
        default: 75,
    },
    showAverage: {
        type: Boolean,
        default: true,
    },
    statusLabels: {
        type: Object,
        default: () => ({
            competent: "Kompeten",
            notCompetent: "Tidak Kompeten",
        }),
    },
    readonly: {
        type: Boolean,
        default: false,
    },
});

const rataRata = computed(() => {
    const terisi = props.items.filter(
        (i) => i.nilai !== null && i.nilai !== "" && i.nilai !== undefined,
    );
    if (terisi.length === 0) return "-";
    const total = terisi.reduce((sum, i) => sum + Number(i.nilai), 0);
    return (total / terisi.length).toFixed(0);
});

const getStatus = (nilai) => {
    if (nilai === null || nilai === "" || nilai === undefined) return null;
    return nilai >= props.kkm ? "competent" : "notCompetent";
};

const getStatusText = (nilai) => {
    const status = getStatus(nilai);
    if (!status) return null;
    return props.statusLabels[status];
};

const getStatusClass = (nilai) => {
    const status = getStatus(nilai);
    if (!status) return "";
    return status === "competent"
        ? "text-green-700 bg-green-100"
        : "text-red-700 bg-red-100";
};
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse min-w-[800px]">
            <thead>
                <tr class="bg-[#025E88] text-white">
                    <th
                        rowspan="2"
                        class="border-r border-[#044a6b] p-4 text-xs font-bold w-16 text-center align-middle"
                    >
                        NO
                    </th>
                    <th
                        rowspan="2"
                        class="border-r border-[#044a6b] p-4 text-xs font-bold text-center align-middle"
                    >
                        TUJUAN PEMBELAJARAN/INDIKATOR
                    </th>
                    <th
                        rowspan="2"
                        class="border-r border-[#044a6b] p-4 text-xs font-bold w-24 text-center align-middle"
                    >
                        KKM
                    </th>
                    <th
                        colspan="2"
                        class="border-b border-[#044a6b] p-4 text-xs font-bold text-center align-middle"
                    >
                        NILAI YANG DIPEROLEH
                    </th>
                </tr>
                <tr class="bg-[#025E88] text-white">
                    <th
                        class="border-r border-[#044a6b] p-4 text-xs font-bold text-center w-56"
                    >
                        NILAI
                    </th>
                    <th
                        class="p-4 text-xs font-bold text-center w-64 leading-relaxed"
                    >
                        KOMPETEN ATAU<br />TIDAK KOMPETEN<br />(75-100)
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="(row, i) in items" :key="i">
                    <!-- No -->
                    <td
                        class="border-r-2 border-gray-400 p-6 text-center text-lg black"
                    >
                        {{ i + 1 }}
                    </td>

                    <!-- Indikator -->
                    <td
                        class="border-r-2 border-gray-400 p-6 text-sm black leading-relaxed"
                    >
                        {{ row.teks || row.indikator }}
                    </td>

                    <!-- KKM -->
                    <td
                        class="border-r-2 border-gray-400 p-6 text-center text-xl black"
                    >
                        {{ kkm }}
                    </td>

                    <!-- Input / Nilai -->
                    <td class="border-r-2 border-gray-400 p-6 text-center">
                        <span
                            v-if="readonly"
                            class="text-lg font-bold text-gray-700"
                        >
                            {{
                                row.nilai !== null &&
                                row.nilai !== "" &&
                                row.nilai !== undefined
                                    ? row.nilai
                                    : "-"
                            }}
                        </span>
                        <input
                            v-else
                            type="number"
                            v-model="row.nilai"
                            class="w-32 mx-auto border border-gray-300 rounded-lg px-4 py-3 text-center text-lg font-medium focus:ring-2 focus:ring-[#039BE5] focus:border-[#039BE5] outline-none transition"
                            placeholder="..."
                        />
                    </td>

                    <!-- Status Otomatis -->
                    <td class="p-6 text-center">
                        <span
                            v-if="getStatus(row.nilai)"
                            class="text-xl font-bold px-4 py-2 rounded-lg inline-block"
                            :class="getStatusClass(row.nilai)"
                        >
                            {{ getStatusText(row.nilai) }}
                        </span>
                        <span v-else class="text-xl font-bold text-gray-400">
                            Otomatis
                        </span>
                    </td>
                </tr>
            </tbody>

            <!-- Footer with Average (conditional) -->
            <tfoot v-if="showAverage" class="border-t-2 border-gray-400">
                <tr class="bg-white">
                    <td
                        colspan="3"
                        class="border-r-2 border-gray-400 p-6 text-center text-sm font-bold text-gray-900"
                    >
                        Nilai Rata-Rata
                    </td>
                    <td
                        colspan="2"
                        class="p-6 text-center text-2xl font-bold text-gray-900"
                    >
                        {{ rataRata }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>

<style scoped>
/* Menghilangkan panah spinner pada input number */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type="number"] {
    -moz-appearance: textfield;
}
</style>
