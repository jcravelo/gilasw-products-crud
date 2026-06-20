import http from './http'

export const listOrders = (params = {}) =>
  http.get('/orders', { params }).then((r) => r.data)

export const getOrder = (id) =>
  http.get(`/orders/${id}`).then((r) => r.data.data)
