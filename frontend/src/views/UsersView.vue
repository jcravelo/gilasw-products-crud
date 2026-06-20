<script setup>
import { ref, watch, onMounted } from 'vue'
import { listUsers, deleteUser } from '../services/users'

const page = ref(1)
const paginator = ref(null)
const loading = ref(false)
const error = ref('')

function fetchUsers() {
  loading.value = true
  error.value = ''
  return listUsers({ page: page.value })
    .then((res) => { paginator.value = res })
    .catch((e) => { error.value = e.message })
    .finally(() => { loading.value = false })
}

async function onDelete(u) {
  if (!window.confirm(`Delete user "${u.name}" (${u.email})?`)) return
  try {
    await deleteUser(u.id)
    await fetchUsers()
  } catch (e) {
    error.value = e.message
  }
}

function goto(p) {
  if (p < 1 || (paginator.value && p > paginator.value.meta.last_page)) return
  page.value = p
}

onMounted(fetchUsers)
watch(page, fetchUsers)
</script>

<template>
  <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1rem;">
    <h1 class="page-title" style="margin:0;">Users</h1>
    <RouterLink to="/users/new"><button>New user</button></RouterLink>
  </div>

  <div v-if="error" class="notice error">{{ error }}</div>
  <div v-if="loading" class="muted">Loading…</div>

  <div v-else-if="paginator" class="table-wrap">
    <table>
      <thead>
        <tr><th>Name</th><th>Email</th><th>Created</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <tr v-for="u in paginator.data" :key="u.id">
          <td>{{ u.name }}</td>
          <td>{{ u.email }}</td>
          <td class="muted">{{ new Date(u.created_at).toLocaleDateString() }}</td>
          <td>
            <div class="row-actions">
              <RouterLink :to="`/users/${u.id}/edit`"><button class="secondary">Edit</button></RouterLink>
              <button class="danger" @click="onDelete(u)">Delete</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div v-if="paginator && paginator.meta.last_page > 1" class="pagination">
    <button class="secondary" :disabled="page <= 1" @click="goto(page - 1)">Prev</button>
    <span class="muted">Page {{ paginator.meta.current_page }} of {{ paginator.meta.last_page }}</span>
    <button class="secondary" :disabled="page >= paginator.meta.last_page" @click="goto(page + 1)">Next</button>
  </div>
</template>
