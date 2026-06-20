<script setup>
import { ref, watch, onMounted } from 'vue'
import { listProducts, deleteProduct } from '../services/products'
import { getCategories } from '../services/reference'
import { useCart } from '../stores/cart'

const cart = useCart()

const q = ref('')
const categoryId = ref('')
const showAll = ref(false)
const page = ref(1)
const perPage = 15

const paginator = ref(null)
const categories = ref([])
const loading = ref(false)
const error = ref('')
let debounce

function fetchProducts() {
  loading.value = true
  error.value = ''
  const params = { page: page.value, per_page: perPage, sort: 'name', dir: 'asc' }
  if (q.value.trim()) params.q = q.value.trim()
  if (categoryId.value) params.category_id = categoryId.value
  if (showAll.value) params.all = true

  return listProducts(params)
    .then((res) => { paginator.value = res })
    .catch((e) => { error.value = e.message })
    .finally(() => { loading.value = false })
}

function statusClass(label) {
  return label === 'for check' ? 'for-check' : label
}

function canBuy(p) {
  return p.status?.label === 'enable' && Number(p.price) > 0 && p.stock > 0
}

function addToCart(p) {
  cart.add(p)
}

async function onDelete(p) {
  if (!window.confirm(`Delete "${p.name}" (${p.sku})? It will be soft-deleted.`)) return
  try {
    await deleteProduct(p.id)
    await fetchProducts()
  } catch (e) {
    error.value = e.message
  }
}

function goto(p) {
  if (p < 1 || (paginator.value && p > paginator.value.meta.last_page)) return
  page.value = p
}

onMounted(async () => {
  try { categories.value = await getCategories() } catch (_) { /* selectors optional */ }
  fetchProducts()
})

// Reset to page 1 when filters change; debounce the free-text search.
watch([categoryId, showAll], () => { page.value = 1; fetchProducts() })
watch(q, () => {
  clearTimeout(debounce)
  debounce = setTimeout(() => { page.value = 1; fetchProducts() }, 300)
})
watch(page, fetchProducts)
</script>

<template>
  <h1 class="page-title">Catalog</h1>

  <div class="toolbar">
    <div class="field" style="flex: 1 1 240px;">
      <label for="q">Search (name, SKU, category)</label>
      <input id="q" v-model="q" type="search" placeholder="e.g. shoes, WM-042, Footwear" />
    </div>
    <div class="field">
      <label for="cat">Category</label>
      <select id="cat" v-model="categoryId">
        <option value="">All</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>
    <div class="field">
      <label for="all">View</label>
      <label style="display:flex;align-items:center;gap:0.4rem;font-weight:500;">
        <input id="all" v-model="showAll" type="checkbox" style="width:auto;" />
        Show all statuses (admin)
      </label>
    </div>
  </div>

  <div v-if="error" class="notice error">{{ error }}</div>

  <div v-if="loading" class="muted">Loading…</div>

  <div v-else-if="paginator && paginator.data.length === 0" class="card muted">
    No products match your search.
  </div>

  <div v-else-if="paginator" class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Name</th><th>SKU</th><th>Category</th><th>Status</th>
          <th class="right">Price</th><th class="right">Stock</th><th>Weight</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="p in paginator.data" :key="p.id">
          <td>{{ p.name }}</td>
          <td>{{ p.sku }}</td>
          <td>{{ p.category?.name }}</td>
          <td><span class="badge" :class="statusClass(p.status?.label)">{{ p.status?.label }}</span></td>
          <td class="right">{{ p.price }}</td>
          <td class="right">{{ p.stock }}</td>
          <td>{{ p.weight_kg ?? '—' }}</td>
          <td>
            <div class="row-actions">
              <button class="ghost" :disabled="!canBuy(p)" @click="addToCart(p)">Add</button>
              <RouterLink :to="`/products/${p.id}/edit`"><button class="secondary">Edit</button></RouterLink>
              <button class="danger" @click="onDelete(p)">Delete</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div v-if="paginator && paginator.meta.last_page > 1" class="pagination">
    <button class="secondary" :disabled="page <= 1" @click="goto(page - 1)">Prev</button>
    <span class="muted">Page {{ paginator.meta.current_page }} of {{ paginator.meta.last_page }} ({{ paginator.meta.total }} items)</span>
    <button class="secondary" :disabled="page >= paginator.meta.last_page" @click="goto(page + 1)">Next</button>
  </div>
</template>
