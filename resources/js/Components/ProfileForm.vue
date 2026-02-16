<template>
  <div class="profile-form">
    <h2>Form Profile</h2>

    <form @submit.prevent="submit">
      <div>
        <label>Nama</label>
        <input v-model="form.name" type="text" />
      </div>

      <div>
        <label>Email</label>
        <input v-model="form.email" type="email" />
      </div>

      <div>
        <label>No HP</label>
        <input v-model="form.phone" type="text" />
      </div>

      <button type="submit">Simpan</button>
    </form>

    <p v-if="message">{{ message }}</p>
  </div>
</template>

<script setup>
import { reactive, onMounted, ref } from 'vue'
import axios from 'axios'

const form = reactive({
  name: '',
  email: '',
  phone: ''
})

const message = ref('')

onMounted(async () => {
  const res = await axios.get('/api/profile')
  Object.assign(form, res.data)
})

const submit = async () => {
  const res = await axios.post('/api/profile', form)
  message.value = res.data.message
}
</script>

<style scoped>
.profile-form {
  max-width: 400px;
}
.profile-form div {
  margin-bottom: 10px;
}
</style>
