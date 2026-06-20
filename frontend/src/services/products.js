import http from './http'

// Returns the full paginator { data, meta, links }.
export const listProducts = (params = {}) =>
  http.get('/products', { params }).then((r) => r.data)

export const getProduct = (id) =>
  http.get(`/products/${id}`).then((r) => r.data.data)

export const createProduct = (payload) =>
  http.post('/products', payload).then((r) => r.data.data)

export const updateProduct = (id, payload) =>
  http.put(`/products/${id}`, payload).then((r) => r.data.data)

export const deleteProduct = (id) => http.delete(`/products/${id}`)
