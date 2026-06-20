<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const router = useRouter()
const route = useRoute()

const email = ref('demo@email.com')
const password = ref('demo')
const error = ref('')
const submitting = ref(false)

async function submit() {
  submitting.value = true
  error.value = ''
  try {
    await auth.login(email.value, password.value)
    router.push(route.query.redirect || '/users')
  } catch (e) {
    error.value = e.status === 422 ? 'Invalid email or password.' : e.message
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <h1 class="page-title">Sign in</h1>

  <form class="card" style="max-width:420px;" @submit.prevent="submit">
    <p class="muted" style="margin-bottom:1rem;">
      Demo account is pre-filled: <strong>demo@email.com</strong> / <strong>demo</strong>.
    </p>

    <div v-if="error" class="notice error">{{ error }}</div>

    <div class="field" style="margin-bottom:0.75rem;">
      <label>Email</label>
      <input v-model="email" type="email" autocomplete="username" />
    </div>
    <div class="field" style="margin-bottom:1rem;">
      <label>Password</label>
      <input v-model="password" type="password" autocomplete="current-password" />
    </div>

    <button type="submit" :disabled="submitting">
      {{ submitting ? 'Signing in…' : 'Sign in' }}
    </button>
  </form>
</template>
