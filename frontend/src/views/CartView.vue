<script setup>
import { ref } from 'vue'
import { useCart } from '../stores/cart'
import { checkout } from '../services/checkout'

const cart = useCart()
const order = ref(null)
const error = ref('')
const submitting = ref(false)

async function placeOrder() {
  submitting.value = true
  error.value = ''
  order.value = null
  try {
    const items = cart.items.map((i) => ({ product_id: i.product_id, quantity: i.quantity }))
    order.value = await checkout(items)
    cart.clear()
  } catch (e) {
    error.value = e.message
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <h1 class="page-title">Cart</h1>

  <div v-if="order" class="notice success">
    Payment accepted (fake). Order <strong>#{{ order.id }}</strong> —
    reference <strong>{{ order.reference }}</strong>, total <strong>{{ order.total }}</strong>.
    <RouterLink :to="`/orders/${order.id}`">View order</RouterLink>
  </div>
  <div v-if="error" class="notice error">{{ error }}</div>

  <div v-if="order" class="table-wrap" style="margin-bottom:1rem;">
    <table>
      <thead><tr><th>Product</th><th>SKU</th><th class="right">Qty</th><th class="right">Unit</th><th class="right">Line</th></tr></thead>
      <tbody>
        <tr v-for="it in order.items" :key="it.product_id">
          <td>{{ it.name }}</td><td>{{ it.sku }}</td>
          <td class="right">{{ it.quantity }}</td><td class="right">{{ it.unit_price }}</td><td class="right">{{ it.line_total }}</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div v-if="cart.items.length === 0 && !order" class="card muted">
    Your cart is empty. Add sellable products from the
    <RouterLink to="/">catalog</RouterLink>.
  </div>

  <div v-else-if="cart.items.length" class="table-wrap">
    <table>
      <thead>
        <tr><th>Product</th><th>SKU</th><th class="right">Price</th><th>Qty</th><th class="right">Subtotal</th><th></th></tr>
      </thead>
      <tbody>
        <tr v-for="i in cart.items" :key="i.product_id">
          <td>{{ i.name }}</td>
          <td>{{ i.sku }}</td>
          <td class="right">{{ i.price.toFixed(2) }}</td>
          <td>
            <input type="number" min="1" :max="i.stock" :value="i.quantity"
                   style="width:5rem;" @input="cart.setQty(i.product_id, $event.target.value)" />
          </td>
          <td class="right">{{ (i.price * i.quantity).toFixed(2) }}</td>
          <td><button class="ghost" @click="cart.remove(i.product_id)">Remove</button></td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" class="right"><strong>Total</strong></td>
          <td class="right"><strong>{{ cart.total.toFixed(2) }}</strong></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <div v-if="cart.items.length" style="margin-top:1rem;">
    <button :disabled="submitting" @click="placeOrder">
      {{ submitting ? 'Processing…' : 'Checkout (fake payment)' }}
    </button>
  </div>
</template>
