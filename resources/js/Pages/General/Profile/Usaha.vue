<template>
  <div class="w-full min-h-screen bg-gray-50 px-8 py-6">
    <div class="bg-white rounded-lg shadow border w-full">

      <!-- Header -->
      <div class="bg-sky-500 text-white px-6 py-4 rounded-t-lg">
        <h2 class="font-semibold text-base">
          Form Pengisian Profil Usaha / Industri
        </h2>
        <p class="text-sm opacity-90">
          Masukkan Data Pengisian Profil perusahaan Anda
        </p>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="px-6 py-6  space-y-5 w-full ">

        <div>
          <label class="label py-2 ">Nama Industri</label>
          <input v-model="form.nama_industri" class="input" placeholder="Masukkan Nama Industri" />
        </div>

        <div>
          <label class="label py-2 ">Bidang Usaha</label>
          <input v-model="form.bidang_usaha" class="input" placeholder="Masukkan Bidang Usaha" />
        </div>

        <div>
          <label class="label py-2">Alamat</label>
          <input v-model="form.alamat" class="input" placeholder="Masukkan Alamat" />
        </div>

        <div>
          <label class="label py-2">Kode Pos</label>
          <input v-model="form.kode_pos" class="input" placeholder="Masukkan Kode Pos" />
        </div>

        <div>
          <label class="label py-2">No. Telp</label>
          <input v-model="form.no_telp" class="input" placeholder="Masukkan No. Telp" />
        </div>

        <div>
          <label class="label py-2">Waktu PKL</label>
          <input v-model="form.waktu_pkl" class="input" placeholder="Masukkan Waktu PKL" />
        </div>

        <div>
          <label class="label py-2">Nama Pemimpin</label>
          <input v-model="form.nama_pemimpin" class="input" placeholder="Masukkan Nama Pemimpin" />
        </div>

        <div>
          <label class="label py-2">Nama Pembimbing 1</label>
          <input v-model="form.pembimbing_1" class="input" placeholder="Masukkan Nama Pembimbing 1" />
        </div>

        <div>
          <label class="label py-2">Nama Pembimbing 2</label>
          <input v-model="form.pembimbing_2" class="input" placeholder="Masukkan Nama Pembimbing 2" />
        </div>

        <div>
          <label class="label py-2">Email</label>
          <input v-model="form.email" type="email" class="input" placeholder="Masukkan Email" />
        </div>

        <div>
          <label class="label py-2">Website</label>
          <input v-model="form.website" class="input" placeholder="Masukkan Website" />
        </div>

        <!-- Button -->
        <div class="flex justify-end gap-3 pt-6">
          <button
            type="reset"
            class="px-6 py-2 rounded-md bg-red-500 text-white text-sm hover:bg-red-600"
          >
            Batal
          </button>

          <button
            type="submit"
            class="px-6 py-2 rounded-md bg-sky-500 text-white text-sm hover:bg-sky-600"
          >
            Simpan
          </button>
        </div>

      </form>
    </div>
  </div>
</template>

<style scoped>
.label {
  @apply block text-sm font-medium text-gray-700 mb-1;
}

.input {
  @apply w-full px-4 py-2 border rounded-md text-sm
  focus:outline-none focus:ring-1 focus:ring-sky-500;
}
</style>

<script setup>
import { reactive } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'

defineOptions({ layout: AppLayout })

const form = reactive({
  nama_industri: '',
  bidang_usaha: '',
  alamat: '',
  kode_pos: '',
  no_telp: '',
  waktu_pkl: '',
  nama_pemimpin: '',
  pembimbing_1: '',
  pembimbing_2: '',
  email: '',
  website: ''
})

const submit = () => {
  console.log('Data Form:', form)
  // nanti tinggal ganti ke Inertia.post(...)
}
</script>
