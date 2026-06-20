<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useCart } from './stores/cart'
import { useAuth } from './stores/auth'

const cart = useCart()
const auth = useAuth()
const router = useRouter()

async function logout() {
  await auth.logout()
  router.push('/login')
}

// Validate a stored token on load; if it's stale, drop to the login screen.
onMounted(async () => {
  if (auth.isAuthenticated) {
    const ok = await auth.fetchMe()
    if (!ok) router.push('/login')
  }
})
</script>

<template>
  <nav v-if="auth.isAuthenticated" class="app-nav">
    <span class="brand">Gilasoft Store</span>
    <RouterLink to="/">Catalog</RouterLink>
    <RouterLink to="/products/new">New product</RouterLink>
    <RouterLink to="/orders">Orders</RouterLink>
    <RouterLink to="/import">Import</RouterLink>
    <RouterLink to="/users">Users</RouterLink>
    <RouterLink to="/cart">
      Cart<span v-if="cart.count" class="cart-badge">{{ cart.count }}</span>
    </RouterLink>
    <span class="muted">{{ auth.user?.name }}</span>
    <button class="ghost" @click="logout">Logout</button>
  </nav>

  <main class="container">
    <RouterView />
  </main>
</template>
