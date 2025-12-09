<template>
  <div class="container">
    <div class="card">
      <h1>{{ isEdit ? 'Edit Task' : 'Create New Task' }}</h1>
      
      <!-- errors -->
      <div v-if="error" class="alert alert-error">{{ error }}</div>
      
      <!-- form -->
      <form @submit.prevent="handleSubmit">
        <div class="form-group">
          <label for="title">Title *</label>
          <input
            id="title"
            v-model="form.title"
            type="text"
            required
            placeholder="Enter task title"
          />
          <div v-if="errors && errors.title" class="field-error">{{ formatError(errors.title[0]) }}</div>
        </div>
        
        <div class="form-group">
          <label for="description">Description</label>
          <textarea
            id="description"
            v-model="form.description"
            placeholder="Enter task description"
          ></textarea>
          <div v-if="errors && errors.description" class="field-error">{{ formatError(errors.description[0]) }}</div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="status">Status</label>
            <select id="status" v-model="form.status">
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="completed">Completed</option>
            </select>
            <div v-if="errors && errors.status" class="field-error">{{ formatError(errors.status[0]) }}</div>
          </div>
          
          <div class="form-group">
            <label for="priority">Priority</label>
            <select id="priority" v-model="form.priority">
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
            </select>
            <div v-if="errors && errors.priority" class="field-error">{{ formatError(errors.priority[0]) }}</div>
          </div>
          
          <div class="form-group">
            <label for="due_date">Due Date</label>
            <input
              id="due_date"
              v-model="form.due_date"
              type="date"
            />
            <div v-if="errors && errors.due_date" class="field-error">{{ formatError(errors.due_date[0]) }}</div>
          </div>
        </div>
        
        <!-- actions -->
        <div class="form-actions">
          <router-link to="/tasks" class="btn btn-secondary">Cancel</router-link>
          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? 'Saving...' : (isEdit ? 'Update Task' : 'Create Task') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useTaskStore } from '../stores/tasks'
import toastr from 'toastr'

const route = useRoute()
const router = useRouter()
const taskStore = useTaskStore()

const isEdit = computed(() => !!route.params.id)

const form = ref({
  title: '',
  description: '',
  status: 'pending',
  priority: 'medium',
  due_date: ''
})

const error = ref('')
const errors = ref(null)
const loading = ref(false)

// Format server/client validation messages into a nicer single-line form
const formatError = (msg) => {
  if (!msg) return ''
  const withoutThe = msg.replace(/^The\s+/i, '')
  return withoutThe.charAt(0).toUpperCase() + withoutThe.slice(1)
}

// Client-side validation: ensure title >= 2 characters
const validateForm = () => {
  const newErrors = {}
  const title = (form.value.title || '').toString().trim()
  if (title.length < 2) {
    newErrors.title = ['Title must be at least 2 characters']
  }

  // assign errors or null
  errors.value = Object.keys(newErrors).length ? newErrors : null
  return !errors.value
}

// Clear field errors as the user types
watch(() => form.value.title, (val) => {
  if (!errors.value) return
  const titleOk = (val || '').toString().trim().length >= 2
  if (titleOk && errors.value.title) {
    const cloned = { ...errors.value }
    delete cloned.title
    errors.value = Object.keys(cloned).length ? cloned : null
  }
})
onMounted(async () => {
  // If editing, load existing task data
  if (isEdit.value) {
    const task = taskStore.getTaskById(route.params.id)
    if (task) {
      form.value = {
        title: task.title,
        description: task.description || '',
        status: task.status,
        priority: task.priority,
        due_date: task.due_date || ''
      }
    } else {
      // If task not in store, fetch it
      await taskStore.fetchTasks()

      const fetchedTask = taskStore.getTaskById(route.params.id)
      if (fetchedTask) {
        form.value = {
          title: fetchedTask.title,
          description: fetchedTask.description || '',
          status: fetchedTask.status,
          priority: fetchedTask.priority,
          due_date: fetchedTask.due_date || ''
        }
      }
    }
  }
})

// Submit handler
const handleSubmit = async () => {
  error.value = ''
  errors.value = null
  loading.value = true
  // client-side validation
  const valid = validateForm()
  if (!valid) {
    loading.value = false
    return
  }
  
  const taskData = {
    ...form.value,
    description: form.value.description || null,
    due_date: form.value.due_date || null
  }
  
  // Create or update task
  let result
  if (isEdit.value) {
    result = await taskStore.updateTask(route.params.id, taskData)
  } else {
    result = await taskStore.createTask(taskData)
  }
  
  if (result.success) {
    if (isEdit.value) {
      toastr.success('Task has been updated successfully.')
    } else {
      toastr.success('Task has been created successfully.')
    }
    router.push('/tasks')
  } else {
    error.value = result.message
    errors.value = result.errors
  }
  
  loading.value = false
}
</script>

<style scoped>
.form-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.form-actions {
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
  margin-top: 2rem;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.field-error {
  color: #e53935;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}
</style>

