import axios from 'axios'

// Single Axios client; base URL from env. The interceptor normalizes the API's
// { message, errors } error shape for the UI.
const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || '/api/v1',
  headers: { Accept: 'application/json' },
})

http.interceptors.response.use(
  (response) => response,
  (error) => {
    const res = error.response
    return Promise.reject({
      status: res?.status ?? 0,
      message: res?.data?.message || error.message || 'Network error',
      errors: res?.data?.errors || null,
    })
  },
)

export default http
