import http from './http'

export const getCategories = () =>
  http.get('/categories').then((r) => r.data.data)

export const getStatuses = () =>
  http.get('/statuses').then((r) => r.data.data)
