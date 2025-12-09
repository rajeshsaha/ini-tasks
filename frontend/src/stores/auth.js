import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import Cookies from 'js-cookie'; 
import api from '../services/api'

export const useAuthStore = defineStore('auth', () => {
   const user = ref(null)

  const isAuthenticated = computed(() => !!user.value || !!Cookies.get('XSRF-TOKEN'));

  // Set user
  const setUser = (userData) => {
    user.value = userData
  }

  // Login
  const login = async (credentials) => {
    try {
      const response = await api.post('/login', credentials)
      setUser(response.data.user)

      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Login failed'
      }
    }
  }

  // Register
  const register = async (userData) => {
    try {
      const response = await api.post('/register', userData)

      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Registration failed',
        errors: error.response?.data?.errors
      }
    }
  }

  // Logout
  const logout = async () => {
    try {
      await api.post('/logout')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      Cookies.remove('XSRF-TOKEN');
      api.defaults.headers.common['X-XSRF-TOKEN'] = null;
      setUser(null)
    }
  }

  // Get current user
  const fetchUser = async () => {
    try {
      const response = await api.get('/user')
      setUser(response.data.user)
      
      return { success: true }
    } catch (error) {
      setUser(null)
      return { success: false }
    }
  }

  // Initialize auth state
  const init = async () => {
    const cookieGet = Cookies.get('XSRF-TOKEN');
    if (!!cookieGet && !user.value) {
      await fetchUser()
    }
  }

  return {
    user,
    isAuthenticated,
    login,
    register,
    logout,
    fetchUser,
    init
  }
})
