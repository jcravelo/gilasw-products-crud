import axios from 'axios'

// Single Axios client; base URL from env. Attaches the bearer token (if any)
// and normalizes the API's { message, errors } error shape for the UI.
const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || '/api/v1',
  headers: { Accept: 'application/json' },
})

http.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

http.interceptors.response.use(
  (response) => response,
  (error) => {
    const res = error.response
    // Token rejected/expired: drop local auth so guards send the user to login.
    if (res?.status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    }
    return Promise.reject({
      status: res?.status ?? 0,
      message: res?.data?.message || error.message || 'Network error',
      errors: res?.data?.errors || null,
    })
  },
)

export default http
