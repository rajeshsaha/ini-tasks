import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'

export const useTaskStore = defineStore('tasks', () => {
  const tasks = ref([])
  const meta = ref({})
  const loading = ref(false)
  const error = ref(null)

  // Fetch all tasks
  // Fetch tasks with server-side pagination and optional filters
  const fetchTasks = async (params = {}) => {
    loading.value = true
    error.value = null

    try {
      const response = await api.get('/tasks', { params })
      tasks.value = response.data.data
      meta.value = response.data.meta || {}

      return { success: true }
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to fetch tasks'
      return { success: false, message: error.value }
    } finally {
      loading.value = false
    }
  }

  // Create task
  const createTask = async (taskData) => {
    loading.value = true
    error.value = null

    try {
      const response = await api.post('/tasks', taskData)
      tasks.value.unshift(response.data.data)

      return { success: true, data: response.data.data }
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to create task'
      return {
        success: false,
        message: error.value,
        errors: err.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  // Update task
  const updateTask = async (id, taskData) => {
    loading.value = true
    error.value = null

    try {
      const response = await api.put(`/tasks/${id}`, taskData)
      const index = tasks.value.findIndex(t => t.id === id)
      if (index !== -1) {
        tasks.value[index] = response.data.data
      }

      return { success: true, data: response.data.data }
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to update task'
      return {
        success: false,
        message: error.value,
        errors: err.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  // Delete task
  const deleteTask = async (id) => {
    loading.value = true
    error.value = null
    
    try {
      await api.delete(`/tasks/${id}`)
      tasks.value = tasks.value.filter(t => t.id !== id)
      
      return { success: true }
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to delete task'
      return { success: false, message: error.value }
    } finally {
      loading.value = false
    }
  }

  // Get task by ID
  const getTaskById = (id) => {
    return tasks.value.find(t => t.id === parseInt(id))
  }

  return {
    tasks,
    meta,
    loading,
    error,
    fetchTasks,
    createTask,
    updateTask,
    deleteTask,
    getTaskById
  }
})

