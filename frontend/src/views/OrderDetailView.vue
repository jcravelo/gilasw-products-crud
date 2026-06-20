<script setup>
import { ref, onMounted } from 'vue'
import { getOrder } from '../services/orders'

const props = defineProps({ id: { type: [String, Number], required: true } })

const order = ref(null)
const loading = ref(false)
const error = ref('')

onMounted(async () => {
  loading.value = true
  try {
    order.value = await getOrder(props.id)
  } catch (e) {
    error.value = e.status === 404 ? 'Order not found.' : e.message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <RouterLink to="/orders" class="muted">← Back to orders</RouterLink>

  <div v-if="error" class="notice error" style="margin-top:1rem;">{{ error }}</div>
  <div v-else-if="loading" class="muted" style="margin-top:1rem;">Loading…</div>

  <div v-else-if="order">
    <h1 class="page-title" style="margin-top:0.75rem;">Order #{{ order.id }}</h1>

    <div class="card" style="margin-bottom:1rem;">
      <div><strong>Reference:</strong> {{ order.reference }}</div>
      <div><strong>Status:</strong> {{ order.status }}</div>
      <div><strong>Total:</strong> {{ order.total }}</div>
      <div class="muted">Placed {{ new Date(order.created_at).toLocaleString() }}</div>
    </div>

    <h2 style="font-size:1.05rem;margin-bottom:0.5rem;">Items sold</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Product</th><th>SKU</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Line total</th></tr>
        </thead>
        <tbody>
          <tr v-for="(it, i) in order.items" :key="i">
            <td>{{ it.name }}</td>
            <td>{{ it.sku }}</td>
            <td class="right">{{ it.quantity }}</td>
            <td class="right">{{ it.unit_price }}</td>
            <td class="right">{{ it.line_total }}</td>
          </tr>
        </tbody>
        <tfoot>
          <tr><td colspan="4" class="right"><strong>Total</strong></td><td class="right"><strong>{{ order.total }}</strong></td></tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>
