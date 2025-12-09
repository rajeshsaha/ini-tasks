<template>
  <div class="auth-container">
    <div class="auth-card">
      <h2>Register</h2>
      <div v-if="error" class="alert alert-error">{{ error }}</div>
      <div v-if="errors" class="alert alert-error">
        <ul style="margin: 0; padding-left: 1.5rem;">
          <li v-for="(errorList, field) in errors" :key="field">
            <strong>{{ field }}:</strong> {{ errorList[0] }}
          </li>
        </ul>
      </div>
      
      <!-- form -->
      <form @submit.prevent="handleRegister">
        <div class="form-group">
          <label for="name">Name</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            placeholder="Enter your name"
          />
          <div v-if="errors && errors.name" class="field-error">{{ formatError(errors.name[0]) }}</div>
        </div>
        
        <div class="form-group">
          <label for="email">Email</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            placeholder="Enter your email"
          />
          <div v-if="errors && errors.email" class="field-error">{{ formatError(errors.email[0]) }}</div>
        </div>
        
        <div class="form-group">
          <label for="password">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            required
            placeholder="Enter your password"
            minlength="6"
          />
          <div v-if="errors && errors.password" class="field-error">{{ formatError(errors.password[0]) }}</div>
        </div>
        
        <div class="form-group">
          <label for="password_confirmation">Confirm Password</label>
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            type="password"
            required
            placeholder="Confirm your password"
            minlength="6"
          />
          <div v-if="errors && errors.password_confirmation" class="field-error">{{ formatError(errors.password_confirmation[0]) }}</div>
        </div>
        
        <button type="submit" class="btn btn-primary" :disabled="loading">
          {{ loading ? 'Registering...' : 'Register' }}
        </button>
      </form>
      
      <!-- submit -->
      <p class="auth-link">
        Already have an account?
        <router-link to="/login">Login here</router-link>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: ''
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

// Clear field errors as the user types
watch(() => form.value.name, (val) => {
  if (!errors.value) return
  if (errors.value.name) {
    const cloned = { ...errors.value }
    delete cloned.name
    errors.value = Object.keys(cloned).length ? cloned : null
  }
})

watch(() => form.value.email, (val) => {
  if (!errors.value) return
  if (errors.value.email) {
    const cloned = { ...errors.value }
    delete cloned.email
    errors.value = Object.keys(cloned).length ? cloned : null
  }
})

watch(() => form.value.password, (val) => {
  if (!errors.value) return
  if (errors.value.password) {
    const cloned = { ...errors.value }
    delete cloned.password
    errors.value = Object.keys(cloned).length ? cloned : null
  }
})

watch(() => form.value.password_confirmation, (val) => {
  if (!errors.value) return
  if (errors.value.password_confirmation) {
    const cloned = { ...errors.value }
    delete cloned.password_confirmation
    errors.value = Object.keys(cloned).length ? cloned : null
  }
})

// register handler
const handleRegister = async () => {
  error.value = ''
  errors.value = null
  loading.value = true
  
  const result = await authStore.register(form.value)
  
  if (result.success) {
    router.push('/login')
  } else {
    error.value = result.message
    errors.value = result.errors
  }
  
  loading.value = false
}
</script>

<style scoped>
.auth-container {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
}

.auth-card {
  background: white;
  border-radius: 12px;
  padding: 3rem;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 400px;
}

.auth-card h2 {
  text-align: center;
  margin-bottom: 2rem;
  color: #667eea;
  font-size: 2rem;
}

.auth-link {
  text-align: center;
  margin-top: 1.5rem;
  color: #666;
}

.auth-link a {
  color: #667eea;
  text-decoration: none;
  font-weight: 500;
}

.auth-link a:hover {
  text-decoration: underline;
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

