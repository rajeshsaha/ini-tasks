<template>
  <div class="container">
    <div class="card modern-card">
        <div class="task-header-section">
          <div class="header-left">
            <h1>My Tasks</h1>
            <p class="subtitle">Manage your tasks — search, sort, and update quickly</p>
          </div>
          <div class="header-actions">
            <router-link to="/tasks/create" class="btn btn-primary modern-create">
              + Create New Task
            </router-link>
          </div>
        </div>

        <!-- loading/error -->
        <div v-if="taskStore.loading" class="loading">Loading tasks...</div>
        <div v-else-if="taskStore.error" class="alert alert-error">
          {{ taskStore.error }}
        </div>

        <div v-else>
          <div class="table-controls">
            <v-row align="center">
              <v-col cols="12" md="7">
                <v-text-field v-model="search" label="Search tasks" clearable dense />
              </v-col>
              <v-col cols="6" md="3">
                <v-select
                  :items="statusOptions"
                  item-title="label"
                  item-value="value"
                  v-model="statusFilter"
                  label="Status"
                  dense
                />
              </v-col>
              <v-col cols="6" md="2">
                <v-select :items="[5,10,20]" v-model="perPage" label="Per page" dense />
              </v-col>
              <!-- removed Sort by control (table columns provide sorting) -->
            </v-row>
          </div>

          <v-data-table
            :headers="headers"
            :items="taskStore.tasks"
            class="elevation-1"
            hide-default-footer
          >
            <!-- use Vuetify's built-in header rendering (remove custom header slot) -->
            <template #item.status="{ item }">
              <v-chip small>{{ formatStatus(item.status) }}</v-chip>
            </template>
            <template #item.description="{ item }">
              <div>{{ truncateWords(item.description, 20) }}</div>
            </template>

            <template #item.priority="{ item }">
              <v-chip small>{{ formatPriority(item.priority) }}</v-chip>
            </template>
            <template #item.due_date="{ item }">
              <span>{{ item.due_date ? formatDate(item.due_date) : '-' }}</span>
            </template>
            <template #item.actions="{ item }">
              <div class="actions-cell">
                <v-btn icon small color="info" @click="viewDetails(item)" title="View">
                  <v-icon>mdi-eye</v-icon>
                </v-btn>
                <v-btn icon small color="primary" :to="`/tasks/${item.id}/edit`" title="Edit">
                  <v-icon>mdi-pencil</v-icon>
                </v-btn>
                <v-btn icon small color="error" @click="confirmDelete(item)" title="Delete">
                  <v-icon>mdi-delete</v-icon>
                </v-btn>
              </div>
            </template>
            <template #top>
              <!-- nothing here, controls are above -->
            </template>
          </v-data-table>

          <!-- Footer: showing info + pagination with icons -->
          <div class="table-footer" style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem">
            <div>
              <small>Showing {{ startItem }} - {{ endItem }} of {{ taskStore.meta?.total ?? 0 }}</small>
            </div>
            <div style="display:flex;align-items:center;gap:8px">
              <v-btn icon :disabled="page===1" @click="prevPage">
                <v-icon>mdi-chevron-left</v-icon>
              </v-btn>
              <v-pagination :model-value="page" @update:model-value="val => page = val" :length="totalPages" color="primary" />
              <v-btn icon :disabled="page===totalPages" @click="nextPage">
                <v-icon>mdi-chevron-right</v-icon>
              </v-btn>
            </div>
          </div>

          <!-- Details dialog -->
          <v-dialog v-model="showDetails" max-width="600">
            <v-card>
              <v-card-title>
                <span class="text-h6">Task Details</span>
              </v-card-title>
              <v-card-text>
                <div v-if="selectedTask">
                  <p><strong>Title:</strong> {{ selectedTask.title }}</p>
                  <p><strong>Description:</strong> {{ selectedTask.description || '-' }}</p>
                  <p><strong>Status:</strong> {{ formatStatus(selectedTask.status) }}</p>
                  <p><strong>Priority:</strong> {{ formatPriority(selectedTask.priority) }}</p>
                  <p><strong>Due:</strong> {{ selectedTask.due_date ? formatDate(selectedTask.due_date) : '-' }}</p>
                </div>
              </v-card-text>
              <v-card-actions>
                <v-spacer />
                <v-btn text @click="showDetails = false">Close</v-btn>
              </v-card-actions>
            </v-card>
          </v-dialog>
        </div>
      </div>
  </div>
</template>

<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { useTaskStore } from '../stores/tasks'
import { useRouter } from 'vue-router'

const taskStore = useTaskStore()
const router = useRouter()

// UI state for search/sort/pagination
const search = ref('')
const statusFilter = ref('')
const sortKey = ref('created_at')
const sortOrder = ref(-1) // 1 = asc, -1 = desc
const page = ref(1)
const perPage = ref(10)

// Fetch tasks on mount (server-side pagination)
const fetchCurrentPage = async () => {
  await taskStore.fetchTasks({
    page: page.value,
    per_page: perPage.value,
    q: search.value,
    status: statusFilter.value || undefined,
    sort_by: sortKey.value,
    sort_dir: sortOrder.value === 1 ? 'asc' : 'desc'
  })
}

onMounted(fetchCurrentPage)

// Reset page when filters change and re-fetch
watch([search, perPage], () => { page.value = 1; fetchCurrentPage() })
watch(statusFilter, () => { page.value = 1; fetchCurrentPage() })
watch(page, () => { fetchCurrentPage() })

// Vuetify 3 table headers (use `title` and `key`)
const headers = [
  { title: 'Title', key: 'title', sortable: true },
  { title: 'Description', key: 'description', sortable: false },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Priority', key: 'priority', sortable: true },
  { title: 'Due Date', key: 'due_date', sortable: true },
  { title: 'Actions', key: 'actions', sortable: false },
]

// Status options for filter
const statusOptions = [
  { label: 'All', value: '' },
  { label: 'Pending', value: 'pending' },
  { label: 'In Progress', value: 'in_progress' },
  { label: 'Completed', value: 'completed' },
]

// Server-side pagination helpers (from store meta)
const totalPages = computed(() => taskStore.meta?.last_page ?? 1)
const startItem = computed(() => {
  const meta = taskStore.meta || {}
  if (!meta.total) return 0
  return ((meta.current_page - 1) * (meta.per_page || perPage.value)) + 1
})
const endItem = computed(() => {
  const meta = taskStore.meta || {}
  return Math.min(meta.total || 0, (meta.current_page || 1) * (meta.per_page || perPage.value))
})

const sortBy = (key) => {
  if (sortKey.value === key) {
    sortOrder.value = -sortOrder.value
  } else {
    sortKey.value = key
    sortOrder.value = 1
  }
}

const goToPage = (p) => { page.value = p }
const prevPage = () => { if (page.value > 1) page.value-- }
const nextPage = () => { if (page.value < totalPages.value) page.value++ }

// Delete task handler
const handleDelete = async (id) => {
  if (confirm('Are you sure you want to delete this task?')) {
    await taskStore.deleteTask(id)
    // refresh current page
    if (taskStore.meta?.total === 0 && page.value > 1) page.value--
    await fetchCurrentPage()
  }
}

// SweetAlert2 based confirmation and helpers
import Swal from 'sweetalert2'
import { ref as ref2 } from 'vue'
const selectedTask = ref2(null)
const showDetails = ref2(false)

const confirmDelete = async (task) => {
  const result = await Swal.fire({
    title: 'Delete task?',
    text: `Are you sure you want to delete "${task.title}"? This action cannot be undone.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#e53935'
  })

  if (result.isConfirmed) {
    await taskStore.deleteTask(task.id)
    Swal.fire('Deleted', 'Task has been deleted.', 'success')
    // if current page becomes empty after deletion, move one page back then refresh
    if ((taskStore.meta?.total || 0) === 0 && page.value > 1) page.value--
    await fetchCurrentPage()
  }
}

const viewDetails = (task) => {
  selectedTask.value = task
  showDetails.value = true
}

// Truncate description for table preview (30-40 words)
const truncateWords = (text = '', limit = 20) => {
  if (!text) return ''
  const words = text.split(/\s+/).filter(Boolean)
  if (words.length <= limit) return text
  return words.slice(0, limit).join(' ') + ' ...'
}

// Helper functions for formatting
const formatStatus = (status) => {
  return (status || '').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())
}

const formatPriority = (priority) => {
  if (!priority) return ''
  return priority.charAt(0).toUpperCase() + priority.slice(1)
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}
</script>

<style scoped>
.task-header-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.task-header-section h1 {
  color: #333;
  margin: 0;
}

.task-date {
  color: #666;
  font-size: 0.875rem;
}
/* table styles */
.task-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
}
.task-table th,
.task-table td {
  padding: 0.75rem 1rem;
  border: 1px solid #e6e6e6;
  text-align: left;
}
.task-table th {
  cursor: pointer;
  background: #fafafa;
}
.table-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}
.table-controls input {
  padding: 0.4rem 0.6rem;
}
.table-controls select {
  margin-left: 0.5rem;
}
.pagination-controls {
  margin-top: 0.75rem;
}
.pagination-controls button {
  margin-right: 0.25rem;
  padding: 0.35rem 0.6rem;
}
.pagination-controls button.active {
  background: #667eea;
  color: #fff;
}
/* color table header icons */
.v-data-table thead .v-icon {
  color: #667eea;
}

/* pagination icon color fallback */
.v-pagination .v-btn {
  color: #667eea;
}

/* Ensure header text is visible on light theme */
.v-data-table thead th {
  color: #333 !important;
}

/* Ensure pagination chevrons/icons are visible */
.v-btn .v-icon, .v-pagination .v-btn .v-icon {
  color: #667eea !important;
}

/* Modern card look */
.modern-card {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(26, 18, 72, 0.12);
}

.task-header-section {
  align-items: center;
  gap: 12px;
}
.header-left h1 {
  margin: 0 0 0.25rem 0;
  font-size: 1.6rem;
  color: #1e1e2f;
}
.subtitle {
  margin: 0;
  color: #6b6b7a;
  font-size: 0.9rem;
}
.header-actions {
  display:flex;align-items:center;
}
.modern-create {
  background: linear-gradient(135deg,#667eea,#764ba2);
  color: #fff !important;
  padding: 10px 14px;
  border-radius: 8px;
  box-shadow: 0 6px 14px rgba(102,126,234,0.18);
}

/* Table row hover */
.v-data-table tbody tr:hover {
  background: rgba(102,126,234,0.04);
}

/* Chips styling */
.v-chip {
  background: #f5f6fb !important;
  color: #333 !important;
  border-radius: 999px;
}

/* Icon buttons circular */
.v-btn.icon {
  width:36px;height:36px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;
}
.v-btn.icon .v-icon {
  color:#fff !important; font-size:18px;
}
.v-btn[color="info"] { background:#29b6f6 !important }
.v-btn[color="primary"] { background:#4f6ef7 !important }
.v-btn[color="error"] { background:#e53935 !important }

/* Footer spacing */
.table-footer small { color: #6b6b7a }

/* Make table text slightly darker for readability */
.v-data-table td, .v-data-table th { color: #2b2b3a }
.actions-cell { display:flex; gap:6px; align-items:center; white-space:nowrap }
.actions-cell .v-btn { width:32px; height:32px; min-width:32px; padding:0 }
.actions-cell .v-icon { font-size:16px !important }
.actions-cell .v-btn .v-icon { color: #fff !important }
.actions-cell .v-btn { box-shadow: none !important; border: none !important }
.v-data-table thead th { font-weight:600 }
.v-data-table tbody td { vertical-align: middle }
</style>

