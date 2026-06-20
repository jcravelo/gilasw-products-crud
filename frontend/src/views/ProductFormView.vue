<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { getProduct, createProduct, updateProduct } from '../services/products'
import { getCategories, getStatuses } from '../services/reference'

const props = defineProps({ id: { type: [String, Number], default: null } })
const router = useRouter()
const isEdit = computed(() => props.id != null)

const form = reactive({
  name: '', sku: '', description: '',
  category_id: '', status_id: 0,
  price: '', stock: '', weight_kg: '',
})
const categories = ref([])
const statuses = ref([])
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
  const payload = {
    name: form.name,
    sku: form.sku,
    description: form.description || null,
    category_id: form.category_id,
    status_id: form.status_id,
    price: form.price,
    stock: form.stock,
    weight_kg: form.weight_kg === '' ? null : form.weight_kg,
  }
  try {
    if (isEdit.value) await updateProduct(props.id, payload)
    else await createProduct(payload)
    router.push('/')
  } catch (e) {
    if (e.status === 422 && e.errors) errors.value = e.errors
    else formError.value = e.message
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  try {
    ;[categories.value, statuses.value] = await Promise.all([getCategories(), getStatuses()])
  } catch (_) { /* selectors optional */ }

  if (isEdit.value) {
    try {
      const p = await getProduct(props.id)
      Object.assign(form, {
        name: p.name, sku: p.sku, description: p.description ?? '',
        category_id: p.category.id, status_id: p.status.id,
        price: p.price, stock: p.stock, weight_kg: p.weight_kg ?? '',
      })
    } catch (e) {
      formError.value = e.message
    }
  }
})
</script>

<template>
  <h1 class="page-title">{{ isEdit ? 'Edit product' : 'New product' }}</h1>

  <div v-if="formError" class="notice error">{{ formError }}</div>

  <form class="card" @submit.prevent="submit">
    <div class="form-grid">
      <div class="field">
        <label>Name</label>
        <input v-model="form.name" type="text" />
        <span v-if="fieldError('name')" class="field-error">{{ fieldError('name') }}</span>
      </div>
      <div class="field">
        <label>SKU</label>
        <input v-model="form.sku" type="text" />
        <span v-if="fieldError('sku')" class="field-error">{{ fieldError('sku') }}</span>
      </div>
      <div class="field full">
        <label>Description</label>
        <textarea v-model="form.description" rows="2"></textarea>
        <span v-if="fieldError('description')" class="field-error">{{ fieldError('description') }}</span>
      </div>
      <div class="field">
        <label>Category</label>
        <select v-model="form.category_id">
          <option value="" disabled>Select…</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <span v-if="fieldError('category_id')" class="field-error">{{ fieldError('category_id') }}</span>
      </div>
      <div class="field">
        <label>Status</label>
        <select v-model="form.status_id">
          <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.label }}</option>
        </select>
        <span v-if="fieldError('status_id')" class="field-error">{{ fieldError('status_id') }}</span>
      </div>
      <div class="field">
        <label>Price</label>
        <input v-model="form.price" type="number" step="0.01" min="0" />
        <span v-if="fieldError('price')" class="field-error">{{ fieldError('price') }}</span>
      </div>
      <div class="field">
        <label>Stock</label>
        <input v-model="form.stock" type="number" min="0" />
        <span v-if="fieldError('stock')" class="field-error">{{ fieldError('stock') }}</span>
      </div>
      <div class="field">
        <label>Weight (kg, optional)</label>
        <input v-model="form.weight_kg" type="number" step="0.01" min="0" />
        <span v-if="fieldError('weight_kg')" class="field-error">{{ fieldError('weight_kg') }}</span>
      </div>
    </div>

    <div style="margin-top:1rem;display:flex;gap:0.5rem;">
      <button type="submit" :disabled="submitting">{{ isEdit ? 'Save changes' : 'Create product' }}</button>
      <RouterLink to="/"><button type="button" class="secondary">Cancel</button></RouterLink>
    </div>
  </form>
</template>
