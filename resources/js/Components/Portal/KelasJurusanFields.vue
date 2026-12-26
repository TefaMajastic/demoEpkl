<script setup>
import { computed, onMounted, ref, watch } from "vue";
import {
    detectJurusanFromKelas,
    formatKelasParts,
    normalizeKelasText,
    parseKelasParts,
} from "@/Utils/inputSanitizers";

const props = defineProps({
    kelas: {
        type: String,
        default: "",
    },
    jurusanId: {
        type: [Number, String, null],
        default: null,
    },
    jurusans: {
        type: Array,
        default: () => [],
    },
    showJurusanSelect: {
        type: Boolean,
        default: true,
    },
    requiredLabel: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(["update:kelas", "update:jurusanId"]);

const tingkatOptions = ["X", "XI", "XII", "XIII"];
const manualMode = ref(false);
const tingkat = ref("XII");
const rombel = ref("1");

const selectedJurusan = computed(() => {
    const byId = props.jurusans.find(
        (j) => Number(j.id_jurusan) === Number(props.jurusanId),
    );
    return byId || detectJurusanFromKelas(props.kelas, props.jurusans) || props.jurusans[0] || null;
});

const detectedJurusan = computed(() =>
    detectJurusanFromKelas(props.kelas, props.jurusans),
);

const isMismatch = computed(
    () =>
        props.showJurusanSelect &&
        selectedJurusan.value &&
        detectedJurusan.value &&
        Number(selectedJurusan.value.id_jurusan) !==
            Number(detectedJurusan.value.id_jurusan),
);

// Sinkronkan part builder ketika parent membuka/mengubah baris edit dari luar
watch(
    () => props.kelas,
    (nextKelas) => {
        const clean = normalizeKelasText(nextKelas);
        if (!clean) return;
        const parts = parseKelasParts(clean, props.jurusans);
        tingkat.value = parts.tingkat;
        rombel.value = parts.rombel;
        if (parts.jurusan && Number(parts.jurusan.id_jurusan) !== Number(props.jurusanId)) {
            emit("update:jurusanId", parts.jurusan.id_jurusan);
        }
    },
    { immediate: true },
);

const syncBuilderToKelas = () => {
    if (manualMode.value) return;
    const kode = selectedJurusan.value?.kode_jurusan || "";
    const composed = formatKelasParts(tingkat.value, kode, rombel.value);
    if (composed !== props.kelas) {
        emit("update:kelas", composed);
    }
};

onMounted(() => {
    if (!props.kelas) {
        syncBuilderToKelas();
    }
});

watch(
    () => props.jurusanId,
    (nextId) => {
        if (manualMode.value || !nextId) return;
        const j = props.jurusans.find((item) => Number(item.id_jurusan) === Number(nextId));
        if (j) {
            const composed = formatKelasParts(tingkat.value, j.kode_jurusan, rombel.value);
            if (composed !== props.kelas) {
                emit("update:kelas", composed);
            }
        }
    },
);

const onSelectJurusan = (event) => {
    const nextId = Number(event.target.value) || null;
    emit("update:jurusanId", nextId);
    const j = props.jurusans.find((item) => Number(item.id_jurusan) === nextId);
    if (j && !manualMode.value) {
        emit("update:kelas", formatKelasParts(tingkat.value, j.kode_jurusan, rombel.value));
    }
};

const onTingkatChange = (event) => {
    tingkat.value = event.target.value;
    syncBuilderToKelas();
};

const onRombelInput = (event) => {
    rombel.value = event.target.value.replace(/[^a-zA-Z0-9]/g, "").slice(0, 4).toUpperCase();
    syncBuilderToKelas();
};

const onManualInput = (event) => {
    const raw = event.target.value;
    emit("update:kelas", raw);
    const matched = detectJurusanFromKelas(raw, props.jurusans);
    if (matched && Number(matched.id_jurusan) !== Number(props.jurusanId)) {
        emit("update:jurusanId", matched.id_jurusan);
    }
};

const toggleMode = () => {
    manualMode.value = !manualMode.value;
    if (!manualMode.value) {
        const clean = normalizeKelasText(props.kelas);
        const parts = parseKelasParts(clean, props.jurusans);
        tingkat.value = parts.tingkat;
        rombel.value = parts.rombel;
        if (parts.jurusan) {
            emit("update:jurusanId", parts.jurusan.id_jurusan);
        }
        syncBuilderToKelas();
    }
};
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-if="showJurusanSelect">
            <label class="block text-[12px] font-semibold text-[#263238] mb-1">
                Jurusan {{ requiredLabel ? "*" : "" }}
            </label>
            <select
                :value="selectedJurusan?.id_jurusan ?? ''"
                @change="onSelectJurusan"
                class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px]"
            >
                <option
                    v-for="j in jurusans"
                    :key="j.id_jurusan"
                    :value="j.id_jurusan"
                >
                    {{ j.kode_jurusan }} — {{ j.nama_jurusan }}
                </option>
            </select>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <label class="block text-[12px] font-semibold text-[#263238]">
                    Kelas {{ requiredLabel ? "*" : "" }}
                </label>
                <button
                    type="button"
                    @click="toggleMode"
                    class="text-[11px] font-semibold text-[#0277BD] hover:underline"
                >
                    {{ manualMode ? "Gunakan Pembuat Kelas Otomatis" : "Ketik Manual" }}
                </button>
            </div>

            <div v-if="!manualMode" class="grid grid-cols-12 gap-2 items-center">
                <select
                    :value="tingkat"
                    @change="onTingkatChange"
                    class="col-span-3 h-10 px-2.5 rounded-[8px] border border-[#CFD8DC] bg-white text-[13px] font-semibold"
                >
                    <option v-for="t in tingkatOptions" :key="t" :value="t">
                        {{ t }}
                    </option>
                </select>

                <div
                    class="col-span-5 h-10 px-3 rounded-[8px] border border-[#E0E7ED] bg-[#F5F8FA] flex items-center justify-between text-[13px] font-bold text-[#0277BD]"
                    title="Otomatis mengikuti Jurusan terpilih"
                >
                    <span>{{ selectedJurusan?.kode_jurusan || "-" }}</span>
                    <span class="text-[10px] font-medium text-[#607D8B]">Otomatis</span>
                </div>

                <input
                    :value="rombel"
                    type="text"
                    placeholder="No (mis. 1)"
                    maxlength="4"
                    @input="onRombelInput"
                    class="col-span-4 h-10 px-3 rounded-[8px] border border-[#CFD8DC] text-[13px]"
                />
            </div>

            <input
                v-else
                :value="kelas"
                type="text"
                placeholder="Contoh: XII RPL 1"
                @input="onManualInput"
                class="w-full h-10 px-3 rounded-[8px] border border-[#CFD8DC] text-[13px]"
            />

            <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span class="text-[#607D8B]">
                    Hasil tersimpan:
                    <strong class="font-mono text-[#263238]">{{ kelas || "-" }}</strong>
                </span>

                <span
                    v-if="detectedJurusan && !isMismatch"
                    class="px-2 py-0.5 rounded bg-[#E1F5FE] text-[#0277BD] font-semibold"
                >
                    Jurusan: {{ detectedJurusan.kode_jurusan }}
                </span>
                <span
                    v-else-if="isMismatch"
                    class="px-2 py-0.5 rounded bg-[#FEF2F2] text-[#B91C1C] font-semibold"
                >
                    Tidak cocok dengan {{ detectedJurusan.kode_jurusan }}
                </span>
            </div>
        </div>
    </div>
</template>
