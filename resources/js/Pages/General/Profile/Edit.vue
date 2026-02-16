<script setup>
import { useForm, usePage } from '@inertiajs/vue3'

const user = usePage().props.user

const form = useForm({
  name: user.name,
  email: user.email,
  nis: user.nis,
  kelas: user.kelas,
})

const submit = () => {
  form.patch(route('profile.update'))
}
</script>

<template>
  <div style="max-width: 500px; margin: 40px auto;">
    <h1>Edit Profile</h1>

    <form @submit.prevent="submit">
      <div>
        <label>Nama</label>
        <input v-model="form.name" />
        <div v-if="form.errors.name">{{ form.errors.name }}</div>
      </div>

      <div>
        <label>Email</label>
        <input v-model="form.email" />
        <div v-if="form.errors.email">{{ form.errors.email }}</div>
      </div>

      <div>
        <label>NIS</label>
        <input v-model="form.nis" />
      </div>

      <div>
        <label>Kelas</label>
        <input v-model="form.kelas" />
      </div>

      <button :disabled="form.processing">
        Simpan
      </button>
    </form>
  </div>
</template>
