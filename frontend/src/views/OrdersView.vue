<script setup>
import { ref, watch, onMounted } from 'vue'
import { listOrders } from '../services/orders'

const page = ref(1)
const paginator = ref(null)
const loading = ref(false)
const error = ref('')

function fetchOrders() {
  loading.value = true
  error.value = ''
  return listOrders({ page: page.value, per_page: 15 })
    .then((res) => { paginator.value = res })
    .catch((e) => { error.value = e.message })
    .finally(() => { loading.value = false })
}

function goto(p) {
  if (p < 1 || (paginator.value && p > paginator.value.meta.last_page)) return
  page.value = p
}

onMounted(fetchOrders)
watch(page, fetchOrders)
</script>

<template>
  <h1 class="page-title">Orders</h1>

  <div v-if="error" class="notice error">{{ error }}</div>
  <div v-if="loading" class="muted">Loading…</div>

  <div v-else-if="paginator && paginator.data.length === 0" class="card muted">
    No orders yet. Buy something from the <RouterLink to="/">catalog</RouterLink>.
  </div>

  <div v-else-if="paginator" class="table-wrap">
    <table>
      <thead>
        <tr><th>Order</th><th>Reference</th><th>Status</th><th class="right">Items</th><th class="right">Total</th><th>Placed</th></tr>
      </thead>
      <tbody>
        <tr v-for="o in paginator.data" :key="o.id">
          <td><RouterLink :to="`/orders/${o.id}`">#{{ o.id }}</RouterLink></td>
          <td>{{ o.reference }}</td>
          <td><span class="badge enable">{{ o.status }}</span></td>
          <td class="right">{{ o.items_count }}</td>
          <td class="right">{{ o.total }}</td>
          <td class="muted">{{ new Date(o.created_at).toLocaleString() }}</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div v-if="paginator && paginator.meta.last_page > 1" class="pagination">
    <button class="secondary" :disabled="page <= 1" @click="goto(page - 1)">Prev</button>
    <span class="muted">Page {{ paginator.meta.current_page }} of {{ paginator.meta.last_page }} ({{ paginator.meta.total }} orders)</span>
    <button class="secondary" :disabled="page >= paginator.meta.last_page" @click="goto(page + 1)">Next</button>
  </div>
</template>
