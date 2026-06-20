import { createRouter, createWebHistory } from 'vue-router'
import CatalogView from '../views/CatalogView.vue'
import ProductFormView from '../views/ProductFormView.vue'
import CartView from '../views/CartView.vue'
import ImportView from '../views/ImportView.vue'

const routes = [
  { path: '/', name: 'catalog', component: CatalogView },
  { path: '/products/new', name: 'product-create', component: ProductFormView },
  { path: '/products/:id/edit', name: 'product-edit', component: ProductFormView, props: true },
  { path: '/cart', name: 'cart', component: CartView },
  { path: '/import', name: 'import', component: ImportView },
]

export default createRouter({
  history: createWebHistory(),
  routes,
})
