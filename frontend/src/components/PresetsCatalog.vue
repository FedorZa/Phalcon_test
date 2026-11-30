<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '../api.js'
import { formatPrice } from '../utils/format.js'
import PaginationBar from './PaginationBar.vue'

const props = defineProps({
  isManager: {
    type: Boolean,
    default: false,
  },
  editLoadingId: {
    type: Number,
    default: null,
  },
})

const emit = defineEmits(['edit'])

const presets = ref([])
const meta = ref({
  page: 1,
  per_page: 10,
  total: 0,
  total_pages: 1,
})

const status = ref('')
const sort = ref('products_total_price')
const order = ref('desc')

const loading = ref(false)
const error = ref('')
const notice = ref('')
const bookingId = ref(null)
const deleteLoadingId = ref(null)

async function loadPresets() {
  loading.value = true
  error.value = ''

  try {
    const res = await api('/presets', {
      params: {
        page: meta.value.page,
        per_page: meta.value.per_page,
        status: status.value,
        sort: sort.value,
        order: order.value,
      },
    })
    presets.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = err.message || 'Не удалось загрузить каталог пресетов'
  } finally {
    loading.value = false
  }
}

async function deletePreset(preset) {
  if (deleteLoadingId.value !== null || bookingId.value !== null || props.editLoadingId !== null) {
    return
  }

  if (!window.confirm(`Delete preset «${preset.name}»?`)) {
    return
  }

  deleteLoadingId.value = preset.id
  error.value = ''
  notice.value = ''

  try {
    await api(`/presets/${preset.id}`, {
      method: 'DELETE',
    })

    if (presets.value.length === 1 && meta.value.page > 1) {
      meta.value.page -= 1
    }

    await loadPresets()
    notice.value = `Preset «${preset.name}» successfully deleted`
  } catch (err) {
    if (err.status === 409) {
      const message = err.message || 'Cannot delete this preset'
      await loadPresets()
      error.value = message
    } else {
      error.value = err.message || 'Failed to delete preset'
    }
  } finally {
    deleteLoadingId.value = null
  }
}

defineExpose({
  loadPresets,
})

onMounted(() => {
  loadPresets()
})

function onFilterChange() {
  meta.value.page = 1
  loadPresets()
}

function toggleSort(field) {
  if (sort.value === field) {
    order.value = order.value === 'asc' ? 'desc' : 'asc'
  } else {
    sort.value = field
    order.value = 'desc'
  }
  onFilterChange()
}

function onPageChange(newPage) {
  meta.value.page = newPage
  loadPresets()
}

async function bookPreset(preset) {
  if (bookingId.value !== null) {
    return
  }

  bookingId.value = preset.id
  error.value = ''
  notice.value = ''

  try {
    await api(`/presets/${preset.id}/book`, {
      method: 'POST',
    })
    await loadPresets()
    notice.value = `Preset «${preset.name}» successfully booked`
  } catch (err) {
    if (err.status === 409) {
      const message = err.message || 'Preset already booked by another client'
      await loadPresets()
      error.value = message
    } else {
      error.value = err.message || 'Failed to book preset'
    }
  } finally {
    bookingId.value = null
  }
}


</script>

<template>
  <div>
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label for="status-filter"
              class="form-label small text-muted mb-1">Status</label>
            <select id="status-filter" v-model="status" class="form-select"
              :disabled="loading" @change="onFilterChange">
              <option value="">All</option>
              <option value="available">Available</option>
              <option value="booked">Booked</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div v-if="notice" class="alert alert-success" role="alert">
      {{ notice }}
    </div>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <div class="card">
      <div v-if="loading && presets.length === 0" class="card-body text-muted">
        Loading Presets...
      </div>

      <div v-else-if="presets.length === 0" class="card-body text-muted">
        Presets not found.
      </div>

      <div v-else class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="">Name</th>
              <th class="text-end ">Preset Price</th>
              <th class="text-end sortable user-select-none" :class="{
                'asc': sort === 'products_total_price' && order === 'asc',
                'desc': sort === 'products_total_price' && order === 'desc',
              }" role="button" tabindex="0"
                :aria-sort="sort === 'products_total_price' ? (order === 'asc' ? 'ascending' : 'descending') : 'none'"
                @click="toggleSort('products_total_price')">
                Summary products price
              </th>
              <th class="text-end sortable user-select-none" :class="{
                'asc': sort === 'products_count' && order === 'asc',
                'desc': sort === 'products_count' && order === 'desc',
              }" role="button" tabindex="0"
                :aria-sort="sort === 'products_count' ? (order === 'asc' ? 'ascending' : 'descending') : 'none'"
                @click="toggleSort('products_count')">
                Products count
              </th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="preset in presets" :key="preset.id">
              <td>
                <RouterLink
                  :to="{ name: 'client-preset', params: { id: preset.id } }"
                  class=" text-decoration-none">
                  {{ preset.name }}
                </RouterLink>
              </td>
              <td class="text-end text-nowrap">
                {{ formatPrice(preset.price) }}
              </td>
              <td class="text-end text-nowrap">{{
                formatPrice(preset.products_total_price) }}</td>
              <td class="text-end">
                {{ preset.products_count }}
              </td>
              <td>
                <span class="badge"
                  :class="preset.status === 'available' ? 'bg-success' : 'bg-secondary'">
                  {{ preset.status === 'available' ? 'Available' : 'Booked'
                  }}
                </span>
              </td>
              <td class="text-end text-nowrap">
                <RouterLink
                  :to="{ name: 'client-preset', params: { id: preset.id } }"
                  class="btn btn-sm btn-outline-primary me-2">
                  View
                </RouterLink>
                <button v-if="preset.status === 'available' && !props.isManager" type="button"
                  class="btn btn-sm btn-success me-2"
                  :disabled="bookingId !== null || loading || deleteLoadingId !== null"
                  @click="bookPreset(preset)">
                  {{ bookingId === preset.id ? 'Booking...' :
                    'Book' }}
                </button>
                <button v-if="props.isManager" type="button"
                  class="btn btn-sm btn-warning me-2"
                  :disabled="bookingId !== null || loading || editLoadingId !== null || deleteLoadingId !== null"
                  @click="emit('edit', preset)">
                  {{ editLoadingId === preset.id ? 'Loading...' : 'Edit' }}
                </button>
                <button v-if="props.isManager" type="button"
                  class="btn btn-sm btn-danger"
                  :disabled="bookingId !== null || loading || editLoadingId !== null || deleteLoadingId !== null"
                  @click="deletePreset(preset)">
                  {{ deleteLoadingId === preset.id ? 'Deleting...' : 'Delete' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <PaginationBar :page="meta.page" :total-pages="meta.total_pages"
      :total="meta.total" :disabled="loading" @change="onPageChange" />
  </div>
</template>
