<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { getUser, createUser, updateUser } from '../services/users'

const props = defineProps({ id: { type: [String, Number], default: null } })
const router = useRouter()
const isEdit = computed(() => props.id != null)

const form = reactive({ name: '', email: '', password: '' })
const errors = ref({})
const formError = ref('')
const submitting = ref(false)

function fieldError(name) {
  return errors.value[name]?.[0]
}

async function submit() {
  submitting.value = true
  errors.value = {}
  formError.value = ''
  const payload = { name: form.name, email: form.email }
  // Password optional on edit; only send when provided.
  if (form.password) payload.password = form.password

  try {
    if (isEdit.value) await updateUser(props.id, payload)
    else await createUser({ ...payload, password: form.password })
    router.push('/users')
  } catch (e) {
    if (e.status === 422 && e.errors) errors.value = e.errors
    else formError.value = e.message
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  if (isEdit.value) {
    try {
      const u = await getUser(props.id)
      form.name = u.name
      form.email = u.email
    } catch (e) {
      formError.value = e.message
    }
  }
})
</script>

<template>
  <h1 class="page-title">{{ isEdit ? 'Edit user' : 'New user' }}</h1>

  <div v-if="formError" class="notice error">{{ formError }}</div>

  <form class="card" style="max-width:480px;" @submit.prevent="submit">
    <div class="field" style="margin-bottom:0.75rem;">
      <label>Name</label>
      <input v-model="form.name" type="text" />
      <span v-if="fieldError('name')" class="field-error">{{ fieldError('name') }}</span>
    </div>
    <div class="field" style="margin-bottom:0.75rem;">
      <label>Email</label>
      <input v-model="form.email" type="email" />
      <span v-if="fieldError('email')" class="field-error">{{ fieldError('email') }}</span>
    </div>
    <div class="field" style="margin-bottom:1rem;">
      <label>Password {{ isEdit ? '(leave blank to keep)' : '' }}</label>
      <input v-model="form.password" type="password" autocomplete="new-password" />
      <span v-if="fieldError('password')" class="field-error">{{ fieldError('password') }}</span>
    </div>

    <div style="display:flex;gap:0.5rem;">
      <button type="submit" :disabled="submitting">{{ isEdit ? 'Save changes' : 'Create user' }}</button>
      <RouterLink to="/users"><button type="button" class="secondary">Cancel</button></RouterLink>
    </div>
  </form>
</template>
