import { defineStore } from 'pinia'

export const useCart = defineStore('cart', {
  state: () => ({
    // items: { product_id, sku, name, price, quantity, stock }
    items: [],
  }),
  getters: {
    count: (s) => s.items.reduce((n, i) => n + i.quantity, 0),
    total: (s) => s.items.reduce((n, i) => n + i.price * i.quantity, 0),
  },
  actions: {
    add(product) {
      const line = this.items.find((i) => i.product_id === product.id)
      if (line) {
        if (line.quantity < line.stock) line.quantity += 1
      } else {
        this.items.push({
          product_id: product.id,
          sku: product.sku,
          name: product.name,
          price: Number(product.price),
          quantity: 1,
          stock: product.stock,
        })
      }
    },
    setQty(productId, qty) {
      const line = this.items.find((i) => i.product_id === productId)
      if (!line) return
      const q = Math.max(1, Math.min(Number(qty) || 1, line.stock))
      line.quantity = q
    },
    remove(productId) {
      this.items = this.items.filter((i) => i.product_id !== productId)
    },
    clear() {
      this.items = []
    },
  },
})
