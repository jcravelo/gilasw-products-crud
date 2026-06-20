import { createRouter, createWebHistory } from 'vue-router'
import CatalogView from '../views/CatalogView.vue'
import ProductFormView from '../views/ProductFormView.vue'
import CartView from '../views/CartView.vue'
import ImportView from '../views/ImportView.vue'
import OrdersView from '../views/OrdersView.vue'
import OrderDetailView from '../views/OrderDetailView.vue'
import LoginView from '../views/LoginView.vue'
import UsersView from '../views/UsersView.vue'
import UserFormView from '../views/UserFormView.vue'

const routes = [
  { path: '/', name: 'catalog', component: CatalogView },
  { path: '/products/new', name: 'product-create', component: ProductFormView },
  { path: '/products/:id/edit', name: 'product-edit', component: ProductFormView, props: true },
  { path: '/cart', name: 'cart', component: CartView },
  { path: '/orders', name: 'orders', component: OrdersView },
  { path: '/orders/:id', name: 'order-detail', component: OrderDetailView, props: true },
  { path: '/import', name: 'import', component: ImportView },
  { path: '/login', name: 'login', component: LoginView },
  { path: '/users', name: 'users', component: UsersView },
  { path: '/users/new', name: 'user-create', component: UserFormView },
  { path: '/users/:id/edit', name: 'user-edit', component: UserFormView, props: true },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

// The whole app requires login: every route except /login needs a token.
// Unauthenticated users go to /login (remembering the target); already-authenticated
// users skip the login page.
router.beforeEach((to) => {
  const authed = !!localStorage.getItem('token')
  if (to.name !== 'login' && !authed) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.name === 'login' && authed) {
    return { name: 'catalog' }
  }
})

export default router
