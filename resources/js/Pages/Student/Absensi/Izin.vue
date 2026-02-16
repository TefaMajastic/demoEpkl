<template>
  <div class="min-h-screen bg-gray-100 flex justify-center p-6 print:bg-white">
    <div class="w-full max-w-4xl bg-white rounded-xl shadow-lg print:shadow-none">

      <!-- HEADER -->
      <div class="bg-sky-500 text-white text-center py-6 print:bg-white print:text-black print:border-b">
        <h1 class="text-xl font-bold uppercase">Surat Izin Orang Tua</h1>
        <p class="text-sm">Praktik Kerja Lapangan (PKL)</p>
      </div>

      <!-- FORM SURAT -->
      <form
        @submit.prevent="submit"
        class="p-8 space-y-4 text-sm leading-relaxed"
      >
        <p>
          Yang bertanda tangan di bawah ini, saya selaku orang tua / wali dari peserta
          Praktik Kerja Lapangan (PKL), dengan identitas sebagai berikut:
        </p>

        <!-- DATA ORANG TUA -->
        <div class="grid grid-cols-1 gap-3">
          <div>
            <label class="label">Nama Lengkap</label>
            <input v-model="form.nama" type="text" class="input" />
          </div>

          <div>
            <label class="label">Alamat</label>
            <textarea v-model="form.alamat" class="input" rows="2"></textarea>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="label">Kode Pos</label>
              <input v-model="form.kodePos" type="text" class="input" />
            </div>
            <div>
              <label class="label">No. HP</label>
              <input v-model="form.noHp" type="text" class="input" />
            </div>
          </div>
        </div>

        <p>
          Dengan ini menyatakan <b>memberikan izin</b> kepada anak saya untuk melaksanakan
          Praktik Kerja Lapangan (PKL) pada:
        </p>

        <!-- DATA PERUSAHAAN -->
        <div class="grid grid-cols-1 gap-3">
          <div>
            <label class="label">Nama Perusahaan / Instansi</label>
            <input v-model="form.perusahaan" type="text" class="input" />
          </div>

          <div>
            <label class="label">Alamat Perusahaan</label>
            <textarea v-model="form.alamatPerusahaan" class="input" rows="2"></textarea>
          </div>

          <div>
            <label class="label">No. Telepon Perusahaan</label>
            <input v-model="form.telpPerusahaan" type="text" class="input" />
          </div>

          <div>
            <label class="label">Waktu Pelaksanaan PKL</label>
            <div class="grid grid-cols-2 gap-4">
              <input v-model="form.mulai" type="date" class="input" />
              <input v-model="form.selesai" type="date" class="input" />
            </div>
          </div>
        </div>

        <p>
          Demikian surat izin ini saya buat dengan sebenar-benarnya untuk dapat digunakan
          sebagaimana mestinya.
        </p>

        <!-- TANDA TANGAN -->
        <div class="flex justify-end mt-12">
          <div class="text-center">
            <p>Hormat saya,</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">
              {{ form.nama || 'Nama Orang Tua / Wali' }}
            </p>
          </div>
        </div>

        <!-- TOMBOL -->
        <div class="flex gap-4 pt-6 print:hidden">
          <button
            type="button"
            @click="printPage"
            class="w-full border border-sky-500 text-sky-500 hover:bg-sky-50 font-semibold py-3 rounded-lg"
          >
            Cetak Surat
          </button>

          <button
            type="submit"
            class="w-full bg-sky-500 hover:bg-sky-600 text-white font-semibold py-3 rounded-lg"
          >
            Simpan Surat
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'

defineOptions({ layout: AppLayout })

const form = ref({
  nama: '',
  alamat: '',
  kodePos: '',
  noHp: '',
  perusahaan: '',
  alamatPerusahaan: '',
  telpPerusahaan: '',
  mulai: '',
  selesai: '',
})

const submit = () => {
  console.log('DATA SURAT IZIN:', form.value)
  alert('Surat izin berhasil disimpan (sementara)')
}

const printPage = () => {
  window.print()
}
</script>

<style>
.input {
  width: 100%;
  padding: 0.5rem 0.75rem;
  border: 1px solid #d1d5db;
  border-radius: 0.5rem;
}

.label {
  display: block;
  font-weight: 600;
  margin-bottom: 0.25rem;
  color: #374151;
}

/* MODE CETAK */
@media print {
  body {
    background: white !important;
  }
}
</style>
