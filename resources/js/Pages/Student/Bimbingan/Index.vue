<script setup>
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    templates: Object,
    activeFile: Object,
});

const page = usePage();
const showUploadModal = ref(false);
const fileInput = ref(null);
const selectedFile = ref(null);
const form = useForm({ laporan: null });

const flashSuccess = computed(() => page.props.flash?.success);
const aturanTemplate = computed(() => props.templates?.aturan_penulisan ?? null);
const coverTemplate = computed(() => props.templates?.template_cover ?? null);
const isiTemplate = computed(() => props.templates?.isi_laporan ?? null);

const openUpload = () => {
    showUploadModal.value = true;
};

const closeUpload = () => {
    if (form.processing) return;
    showUploadModal.value = false;
    selectedFile.value = null;
    form.reset();
    if (fileInput.value) fileInput.value.value = "";
};

const chooseFile = (event) => {
    selectedFile.value = event.target.files?.[0] ?? null;
    form.laporan = selectedFile.value;
};

const uploadLaporan = () => {
    if (!form.laporan) return;

    form.post(route("bimbingan.laporan.upload"), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            selectedFile.value = null;
            showUploadModal.value = false;
            form.reset();
            if (fileInput.value) fileInput.value.value = "";
        },
    });
};
</script>

<template>
    <Head title="Bimbingan Laporan" />

    <div class="max-w-7xl mx-auto px-4 md:px-0 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
            <div>
                <h1 class="text-[28px] leading-tight font-bold text-slate-900">Bimbingan Laporan</h1>
                <p class="text-slate-400 mt-2">Unggah laporan PKL aktif dan unduh template yang tersedia.</p>
            </div>
            <button type="button" @click="openUpload"
                class="h-[54px] px-6 rounded-xl bg-[#039BE5] text-white font-bold flex items-center justify-center gap-2 shadow-md hover:bg-[#0288d1] transition-colors">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 3v12m0-12 4 4m-4-4L8 7M5 13v6h14v-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Upload File
            </button>
        </div>

        <div v-if="flashSuccess" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ flashSuccess }}
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">
            <section class="rounded-xl border border-slate-300 bg-white overflow-hidden min-h-[178px]">
                <header class="h-[67px] border-b border-slate-200 px-6 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-md bg-[#039BE5] flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M7 3h7l4 4v14H7V3Z"/><path d="M14 3v5h5M10 12h5M10 16h5"/>
                        </svg>
                    </span>
                    <h2 class="font-bold text-slate-800">Aturan Penulisan</h2>
                </header>
                <div class="px-6 py-5">
                    <p class="text-slate-500 text-[15px] leading-6">
                        Pastikan laporan Anda mengikuti standar<br class="hidden sm:block" /> aturan penulisan yang telah disediakan
                    </p>
                    <a v-if="aturanTemplate?.url" :href="aturanTemplate.url" target="_blank" rel="noopener"
                        class="mt-4 h-11 w-full sm:w-[390px] border border-slate-300 rounded-lg px-4 flex items-center justify-between text-slate-800 font-bold hover:bg-slate-50">
                        <span class="truncate pr-3">{{ aturanTemplate.file_name }}</span>
                        <svg class="w-5 h-5 shrink-0 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                    <div v-else class="mt-4 h-11 border border-dashed border-slate-300 rounded-lg px-4 flex items-center text-slate-400 text-sm">
                        Template aturan belum tersedia
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-300 bg-white overflow-hidden min-h-[178px]">
                <header class="h-[67px] border-b border-slate-200 px-6 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-md bg-[#039BE5] flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M7 3h7l4 4v14H7V3Z"/><path d="M14 3v5h5M10 12h5M10 16h5"/>
                        </svg>
                    </span>
                    <h2 class="font-bold text-slate-800">Template Laporan</h2>
                </header>
                <div class="p-5 space-y-3">
                    <a v-if="coverTemplate?.url" :href="coverTemplate.url" target="_blank" rel="noopener"
                        class="h-[58px] border border-slate-300 rounded-lg px-4 flex items-center gap-3 hover:bg-slate-50">
                        <span class="w-10 h-10 rounded-md bg-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h7l4 4v14H7V3Z"/><path d="M14 3v5h5"/></svg>
                        </span>
                        <span class="min-w-0 flex-1"><b class="block text-sm text-slate-800 truncate">Template Cover</b><small class="text-slate-500">Dokumen PDF · {{ coverTemplate.size_label }}</small></span>
                        <svg class="w-5 h-5 shrink-0 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a v-if="isiTemplate?.url" :href="isiTemplate.url" target="_blank" rel="noopener"
                        class="h-[58px] border border-slate-300 rounded-lg px-4 flex items-center gap-3 hover:bg-slate-50">
                        <span class="w-10 h-10 rounded-md bg-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h7l4 4v14H7V3Z"/><path d="M14 3v5h5"/></svg>
                        </span>
                        <span class="min-w-0 flex-1"><b class="block text-sm text-slate-800 truncate">Isi Laporan PKL</b><small class="text-slate-500">Dokumen PDF · {{ isiTemplate.size_label }}</small></span>
                        <svg class="w-5 h-5 shrink-0 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <p v-if="!coverTemplate && !isiTemplate" class="text-sm text-slate-400 px-1 py-5">Template laporan belum tersedia.</p>
                </div>
            </section>
        </div>

        <div v-if="props.activeFile" class="rounded-xl border border-slate-300 bg-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <span class="w-12 h-12 rounded-lg bg-sky-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-[#039BE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h8M8 11h8M8 15h5"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="font-bold text-slate-800 break-all">{{ props.activeFile.file_name }}</p>
                    <p class="text-sm text-slate-500 mt-1">{{ props.activeFile.size_label }} · Diunggah {{ props.activeFile.uploaded_at }}</p>
                </div>
            </div>
            <a v-if="props.activeFile.url" :href="props.activeFile.url" target="_blank" rel="noopener"
                class="h-11 px-5 rounded-lg border border-slate-300 text-[#039BE5] font-bold flex items-center justify-center gap-2 hover:bg-slate-50 shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Unduh PDF
            </a>
        </div>
        <div v-else class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-slate-400">
            Belum ada file laporan yang diunggah.
        </div>
    </div>

    <div v-if="showUploadModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 px-4" @click.self="closeUpload">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between mb-5">
                <div><h2 class="text-xl font-bold text-slate-900">Upload Laporan PDF</h2><p class="text-sm text-slate-500 mt-1">Unggah satu file PDF aktif.</p></div>
                <button type="button" class="text-slate-400 text-2xl leading-none" @click="closeUpload">×</button>
            </div>
            <input ref="fileInput" type="file" accept="application/pdf,.pdf" @change="chooseFile"
                class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:bg-sky-100 file:text-sky-700 file:font-bold" />
            <p v-if="selectedFile" class="mt-3 text-sm text-slate-600 truncate">{{ selectedFile.name }}</p>
            <p v-if="form.errors.laporan" class="mt-3 text-sm text-red-600">{{ form.errors.laporan }}</p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 font-bold" @click="closeUpload">Batal</button>
                <button type="button" :disabled="form.processing || !form.laporan" @click="uploadLaporan"
                    class="px-5 py-2.5 rounded-lg bg-[#039BE5] text-white font-bold disabled:opacity-50">
                    {{ form.processing ? "Mengunggah..." : "Upload" }}
                </button>
            </div>
        </div>
    </div>
</template>
