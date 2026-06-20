import http from './http'

// items: [{ product_id, quantity }]. Returns the order confirmation.
export const checkout = (items) =>
  http.post('/checkout', { items }).then((r) => r.data.data)
