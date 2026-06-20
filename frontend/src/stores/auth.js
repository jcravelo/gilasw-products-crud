import { defineStore } from 'pinia'
import http from '../services/http'

// Auth state; the token is persisted to localStorage and attached to requests
// by the Axios interceptor.
export const useAuth = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('token') || null,
    user: JSON.parse(localStorage.getItem('user') || 'null'),
  }),
  getters: {
    isAuthenticated: (s) => !!s.token,
  },
  actions: {
    async login(email, password) {
      const { data } = await http.post('/login', { email, password })
      this.token = data.token
      this.user = data.user
      localStorage.setItem('token', data.token)
      localStorage.setItem('user', JSON.stringify(data.user))
    },
    // Validate the stored token on app load; clear if the server rejects it.
    async fetchMe() {
      if (!this.token) return false
      try {
        const { data } = await http.get('/me')
        this.user = data.data
        localStorage.setItem('user', JSON.stringify(data.data))
        return true
      } catch (_) {
        this.clear()
        return false
      }
    },
    async logout() {
      try {
        await http.post('/logout')
      } catch (_) {
        // ignore — clear locally regardless
      }
      this.clear()
    },
    clear() {
      this.token = null
      this.user = null
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    },
  },
})
