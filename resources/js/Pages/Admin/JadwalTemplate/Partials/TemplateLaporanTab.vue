<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import GuruIcon from "@/Components/Guru/GuruIcon.vue";
import GuruInfoBanner from "@/Components/Guru/GuruInfoBanner.vue";

defineProps({
    templates: { type: Object, required: true },
    slotLabels: { type: Object, required: true },
});

const uploadingSlot = ref("");
const deletingSlot = ref("");
const errorMsg = ref("");

const slotsOrder = [
    {
        key: "aturan_penulisan",
        helper: "Panduan resmi margin, font, struktur bab, dan tata cara penulisan laporan PKL.",
    },
    {
        key: "template_cover",
        helper: "Contoh halaman sampul (cover) dan lembar pengesahan resmi SMKN 1 Majalengka.",
    },
    {
        key: "isi_laporan",
        helper: "Format template isi laporan PKL dari Bab I hingga Daftar Pustaka.",
    },
];

const handleUpload = (slot, event) => {
    const file = event.target.files?.[0];
    event.target.value = "";
    if (!file) return;

    errorMsg.value = "";
    if (!file.name.toLowerCase().endsWith(".pdf")) {
        errorMsg.value = "File wajib berformat PDF (.pdf).";
        return;
    }

    router.post(
        `/admin/jadwal-template/template/${slot}`,
        { file },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => { uploadingSlot.value = slot; },
            onFinish: () => { uploadingSlot.value = ""; },
            onError: (errors) => {
                errorMsg.value = Object.values(errors)[0] || "Gagal mengunggah template PDF.";
            },
        },
    );
};

const handleDelete = (slot, label) => {
    if (!confirm(`Hapus file PDF '${label}' dari portal siswa?`)) return;
    errorMsg.value = "";
    router.delete(`/admin/jadwal-template/template/${slot}`, {
        preserveScroll: true,
        onStart: () => { deletingSlot.value = slot; },
        onFinish: () => { deletingSlot.value = ""; },
        onError: (errors) => {
            errorMsg.value = Object.values(errors)[0] || "Gagal menghapus template.";
        },
    });
};
</script>

<template>
    <div class="flex flex-col gap-4">
        <GuruInfoBanner>
            <p class="font-semibold">Dokumen PDF langsung tampil di menu Bimbingan Laporan siswa.</p>
            <p class="mt-0.5">
                Cukup unggah file PDF baru pada kartu di bawah untuk mengganti dokumen lama (maksimal 10 MB per file).
            </p>
        </GuruInfoBanner>

        <div v-if="errorMsg" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-2.5 text-[12px] text-[#B91C1C]">
            {{ errorMsg }}
        </div>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div
                v-for="item in slotsOrder"
                :key="item.key"
                class="rounded-[12px] bg-white border border-[#E0E7ED] p-5 flex flex-col justify-between gap-4"
            >
                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#E1F5FE] text-[#0277BD]">
                            <GuruIcon name="file" :size="20" />
                        </span>
                        <span
                            class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                            :class="
                                templates[item.key]
                                    ? 'bg-[#DCFCE7] text-[#166534]'
                                    : 'bg-[#FEF3C7] text-[#92400E]'
                            "
                        >
                            {{ templates[item.key] ? "Tersedia" : "Belum Diunggah" }}
                        </span>
                    </div>

                    <h3 class="text-[15px] font-semibold text-[#263238] mt-1">
                        {{ slotLabels[item.key] || item.key }}
                    </h3>
                    <p class="text-[12px] text-[#607D8B] leading-relaxed">
                        {{ item.helper }}
                    </p>

                    <div
                        v-if="templates[item.key]"
                        class="mt-2 rounded-[8px] bg-[#F8FAFC] border border-[#E0E7ED] px-3 py-2.5 text-[11px]"
                    >
                        <p class="font-semibold text-[#263238] break-all">{{ templates[item.key].file_name }}</p>
                        <p class="text-[#607D8B] mt-0.5">Ukuran: {{ templates[item.key].size_label }}</p>
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-3 border-t border-[#EEF2F5]">
                    <label
                        class="w-full cursor-pointer inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[8px] bg-[#0277BD] hover:bg-[#01579B] text-white text-[12px] font-semibold transition"
                        :class="{ 'opacity-50 pointer-events-none': uploadingSlot === item.key }"
                    >
                        <GuruIcon name="upload" :size="15" />
                        <span>
                            {{
                                uploadingSlot === item.key
                                    ? "Mengunggah..."
                                    : templates[item.key]
                                      ? "Ganti File PDF"
                                      : "Unggah File PDF"
                            }}
                        </span>
                        <input
                            type="file"
                            accept="application/pdf,.pdf"
                            class="hidden"
                            @change="handleUpload(item.key, $event)"
                        />
                    </label>

                    <div v-if="templates[item.key]" class="grid grid-cols-2 gap-2">
                        <a
                            :href="templates[item.key].url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-[8px] border border-[#E0E7ED] text-[#0277BD] hover:bg-[#F5F8FA] text-[12px] font-semibold"
                        >
                            <GuruIcon name="eye" :size="14" />
                            <span>Lihat</span>
                        </a>
                        <button
                            type="button"
                            :disabled="deletingSlot === item.key"
                            @click="handleDelete(item.key, slotLabels[item.key] || item.key)"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-[8px] border border-[#FECACA] text-[#C62828] hover:bg-[#FEF2F2] text-[12px] font-semibold disabled:opacity-50"
                        >
                            <GuruIcon name="x" :size="14" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
