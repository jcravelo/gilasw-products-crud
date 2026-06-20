<script setup>
import { useCart } from './stores/cart'

const cart = useCart()
</script>

<template>
  <nav class="app-nav">
    <span class="brand">Gilasoft Store</span>
    <RouterLink to="/">Catalog</RouterLink>
    <RouterLink to="/products/new">New product</RouterLink>
    <RouterLink to="/orders">Orders</RouterLink>
    <RouterLink to="/import">Import</RouterLink>
    <RouterLink to="/cart">
      Cart<span v-if="cart.count" class="cart-badge">{{ cart.count }}</span>
    </RouterLink>
  </nav>

  <main class="container">
    <RouterView />
  </main>
</template>
